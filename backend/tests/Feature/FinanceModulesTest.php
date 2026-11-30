<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FinanceModulesTest extends TestCase
{
    use RefreshDatabase;

    private function loginUser(): User
    {
        app('auth')->forgetGuards();
        $user = User::factory()->create();
        $this->withToken($user->createToken('test')->plainTextToken);

        return $user;
    }

    private function expense(User $user): Category
    {
        return Category::create(['user_id' => $user->id, 'name' => 'Food', 'type' => 'expense']);
    }

    public function test_account_balance_and_owner_validation(): void
    {
        $user = $this->loginUser();
        $category = $this->expense($user);
        $account = $this->postJson('/api/v1/accounts', [
            'name' => 'Card', 'type' => 'card', 'currency' => 'KZT', 'opening_balance' => '1000.00',
        ])->assertCreated()->json('id');
        $this->postJson('/api/v1/transactions', [
            'category_id' => $category->id, 'account_id' => $account, 'type' => 'expense',
            'amount' => '123.45', 'transaction_date' => '2026-11-30',
        ])->assertCreated();
        $this->getJson('/api/v1/accounts')->assertOk()->assertJsonPath('0.balance', '876.55');
        $this->deleteJson('/api/v1/accounts/'.$account)->assertConflict();
        $other = $this->loginUser();
        $foreignCategory = $this->expense($other);
        $this->postJson('/api/v1/transactions', [
            'category_id' => $foreignCategory->id, 'account_id' => $account, 'type' => 'expense',
            'amount' => '1.00', 'transaction_date' => '2026-11-30',
        ])->assertUnprocessable()->assertJsonValidationErrors('account_id');
        $this->getJson('/api/v1/accounts')->assertOk()->assertJsonCount(0);
    }

    public function test_budget_warning_and_restore(): void
    {
        $user = $this->loginUser();
        $category = $this->expense($user);
        $this->postJson('/api/v1/transactions', [
            'category_id' => $category->id, 'type' => 'expense', 'amount' => '80.00',
            'transaction_date' => '2026-11-30',
        ])->assertCreated();
        $payload = ['month' => '2026-11', 'amount' => '100.00'];
        $id = $this->postJson('/api/v1/budgets', $payload)
            ->assertCreated()->assertJsonPath('warning', true)->assertJsonPath('remaining', '20.00')->json('id');
        $this->postJson('/api/v1/budgets', [...$payload, 'amount' => '200.00'])
            ->assertOk()->assertJsonPath('warning', false);
        $this->postJson('/api/v1/budgets/'.$id.'/restore')->assertOk()->assertJsonPath('amount', '100.00');
        $this->postJson('/api/v1/budgets/'.$id.'/restore')->assertConflict();
        $this->assertDatabaseCount('budgets', 1);
    }

    public function test_statistics_and_versioned_pagination(): void
    {
        $user = $this->loginUser();
        $category = $this->expense($user);
        foreach (['2026-11-30', '2026-10-01'] as $date) {
            $this->postJson('/api/transactions', [
                'category_id' => $category->id, 'type' => 'expense', 'amount' => '10.25', 'transaction_date' => $date,
            ])->assertCreated();
        }
        $this->getJson('/api/v1/statistics?period=monthly&date=2026-11-30')
            ->assertOk()->assertJsonPath('expense', '10.25')->assertJsonPath('balance', '-10.25')
            ->assertJsonPath('categories.0.name', 'Food');
        $this->getJson('/api/v1/transactions?per_page=1')->assertOk()->assertJsonPath('total', 2)
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/transactions')->assertOk()->assertJsonCount(2);
    }

    public function test_two_csv_formats_and_atomic_validation(): void
    {
        $this->loginUser();
        $this->postJson('/api/v1/transactions/import', [
            'format' => 'standard', 'csv' => "date,type,amount,category,description\n2026-11-30,income,100,Salary,Pay",
        ])->assertCreated()->assertJsonPath('imported', 1);
        $this->postJson('/api/v1/transactions/import', [
            'format' => 'signed', 'csv' => "date;signed_amount;category;description\n2026-11-30;-25,50;Food;Lunch",
        ])->assertCreated()->assertJsonPath('imported', 1);
        $this->postJson('/api/v1/transactions/import', [
            'format' => 'standard', 'csv' => "date,type,amount,category,description\n2026-11-30,income,100,Salary,Pay\ninvalid,expense,0,Food,Bad",
        ])->assertUnprocessable();
        $this->assertDatabaseCount('transactions', 2);
    }

    public function test_exchange_rates_are_normalized_and_cached(): void
    {
        $this->loginUser();
        Http::fake(['open.er-api.com/*' => Http::response([
            'result' => 'success', 'rates' => ['KZT' => 1, 'USD' => 0.002, 'EUR' => 0.0018, 'RUB' => 0.15],
        ])]);
        $this->getJson('/api/v1/exchange-rates')->assertOk()->assertJsonPath('rates.KZT', 1);
        $this->getJson('/api/v1/exchange-rates')->assertOk();
        Http::assertSentCount(1);
    }

    public function test_exchange_rate_failure_returns_service_unavailable(): void
    {
        $this->loginUser();
        Http::fake(['open.er-api.com/*' => Http::response([], 503)]);
        $this->getJson('/api/v1/exchange-rates')->assertServiceUnavailable();
    }

    public function test_tag_ownership_and_many_to_many_relationship(): void
    {
        $user = $this->loginUser();
        $category = $this->expense($user);
        $id = $this->postJson('/api/v1/transactions', [
            'category_id' => $category->id, 'type' => 'expense', 'amount' => '1.00', 'transaction_date' => '2026-11-30',
        ])->assertCreated()->json('id');
        $tag = $this->postJson('/api/v1/tags', ['name' => 'Daily'])->assertCreated()->json('id');
        $this->putJson('/api/v1/transactions/'.$id.'/tags', ['tag_ids' => [$tag]])
            ->assertOk()->assertJsonPath('tags.0.id', $tag);
        $this->assertDatabaseHas('transaction_tag', ['transaction_id' => $id, 'tag_id' => $tag]);
        $this->loginUser();
        $this->putJson('/api/v1/transactions/'.$id.'/tags', ['tag_ids' => []])->assertNotFound();
    }

    public function test_transaction_undo_is_single_use_and_owner_only(): void
    {
        $user = $this->loginUser();
        $category = $this->expense($user);
        $id = $this->postJson('/api/v1/transactions', [
            'category_id' => $category->id, 'type' => 'expense', 'amount' => '25.50',
            'transaction_date' => '2026-11-30',
        ])->assertCreated()->json('id');
        $this->deleteJson('/api/v1/transactions/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('transactions', ['id' => $id]);
        $this->loginUser();
        $this->postJson('/api/v1/transactions/'.$id.'/restore')->assertNotFound();
        app('auth')->forgetGuards();
        $this->withToken($user->createToken('restore')->plainTextToken);
        $this->postJson('/api/v1/transactions/'.$id.'/restore')->assertCreated()->assertJsonPath('amount', '25.50');
        $this->postJson('/api/v1/transactions/'.$id.'/restore')->assertNotFound();
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_budget_strategies_preserve_total(): void
    {
        $this->loginUser();
        $this->postJson('/api/v1/budgets/plan', ['income' => '100.00', 'strategy' => '50-30-20'])
            ->assertOk()->assertJsonPath('allocation.needs', '50.00')->assertJsonPath('allocation.savings', '20.00');
        $this->postJson('/api/v1/budgets/plan', ['income' => '100.00', 'strategy' => 'equal'])
            ->assertOk()->assertJsonPath('allocation.needs', '33.33')->assertJsonPath('allocation.savings', '33.34');
    }
}
