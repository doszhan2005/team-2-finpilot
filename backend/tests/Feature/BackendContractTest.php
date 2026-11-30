<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackendContractTest extends TestCase
{
    use RefreshDatabase;

    private function authenticate(?User $user = null): User
    {
        app('auth')->forgetGuards();
        $user ??= User::factory()->create(['password' => 'test-password-2026']);
        $this->withToken($user->createToken('test')->plainTextToken);

        return $user;
    }

    public function test_profile_changes_only_the_authenticated_user_and_protects_email(): void
    {
        $user = $this->authenticate();
        $other = User::factory()->create();
        $this->getJson('/api/v1/profile')->assertOk()->assertJsonPath('user.id', $user->id);
        $this->putJson('/api/v1/profile', ['name' => 'Updated', 'role_id' => 1])
            ->assertOk()->assertJsonPath('user.name', 'Updated')->assertJsonPath('role', 'user');
        $this->putJson('/api/v1/profile', ['email' => $other->email])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->putJson('/api/v1/profile', ['email' => 'new@example.com'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->putJson('/api/v1/profile', ['email' => 'new@example.com', 'current_password' => 'test-password-2026'])
            ->assertOk()->assertJsonPath('user.email', 'new@example.com')->assertJsonMissingPath('user.password');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'new@example.com', 'role_id' => 2]);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'PUT api/v1/profile']);
    }

    public function test_only_admin_can_change_another_users_role(): void
    {
        $user = $this->authenticate();
        $other = User::factory()->create();
        $this->putJson('/api/v1/admin/users/'.$other->id.'/role', ['role' => 'admin'])->assertForbidden();
        $user->forceFill(['role_id' => 1])->save();
        $this->authenticate($user);
        $this->putJson('/api/v1/admin/users/'.$user->id.'/role', ['role' => 'user'])->assertConflict();
        $this->putJson('/api/v1/admin/users/'.$other->id.'/role', ['role' => 'admin'])
            ->assertOk()->assertJsonPath('role', 'admin');
    }

    public function test_budget_can_span_multiple_owned_expense_categories(): void
    {
        $user = $this->authenticate();
        $first = Category::create(['user_id' => $user->id, 'type' => 'expense', 'name' => 'Food']);
        $second = Category::create(['user_id' => $user->id, 'type' => 'expense', 'name' => 'Travel']);
        $foreign = Category::create(['user_id' => User::factory()->create()->id, 'type' => 'expense', 'name' => 'Foreign']);
        foreach ([$first, $second] as $category) {
            $this->postJson('/api/v1/transactions', [
                'category_id' => $category->id, 'type' => 'expense', 'amount' => '40.00', 'transaction_date' => '2026-11-30',
            ])->assertCreated();
        }
        $data = ['month' => '2026-11', 'amount' => '100.00', 'category_ids' => [$first->id, $second->id]];
        $id = $this->postJson('/api/v1/budgets', $data)->assertCreated()
            ->assertJsonPath('spent', '80.00')->assertJsonPath('warning', true)->json('id');
        $this->postJson('/api/v1/budgets', [...$data, 'category_ids' => [$second->id, $first->id]])
            ->assertOk()->assertJsonPath('id', $id);
        $this->postJson('/api/v1/budgets', [...$data, 'category_ids' => [$foreign->id]])->assertUnprocessable();
        $this->assertDatabaseCount('budget_categories', 2);
        $this->getJson('/api/v1/transactions?category_id='.$first->id)->assertOk()->assertJsonPath('total', 1);
    }

    public function test_api_errors_have_a_consistent_format(): void
    {
        $this->postJson('/api/v1/login', ['email' => 'wrong'])->assertUnprocessable()
            ->assertJsonPath('status', 422)->assertJsonValidationErrors('email');
        $this->call('POST', '/api/v1/login', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '{bad')
            ->assertStatus(400)->assertJsonPath('status', 400)->assertJsonStructure(['message', 'errors']);
        $this->getJson('/api/v1/accounts')->assertUnauthorized()->assertJsonPath('status', 401);
    }
}
