<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_report_is_owner_scoped_and_exportable(): void
    {
        $user = User::factory()->create();
        $this->withToken($user->createToken('test')->plainTextToken);
        $category = Category::create(['user_id' => $user->id, 'type' => 'expense', 'name' => '=1+1']);
        $this->postJson('/api/v1/transactions', [
            'category_id' => $category->id, 'amount' => '12.34', 'type' => 'expense', 'transaction_date' => '2026-11-30',
        ])->assertCreated();

        $this->getJson('/api/v1/reports/monthly?month=2026-11')->assertOk()
            ->assertJsonPath('expense', '12.34')->assertJsonPath('categories.0.name', '=1+1');
        $response = $this->get('/api/v1/reports/monthly.csv?month=2026-11')->assertOk()
            ->assertDownload('finpilot-2026-11-KZT.csv');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('12.34', $csv);
        $this->assertStringContainsString("'=1+1", $csv);
        $this->getJson('/api/v1/reports/monthly?month=invalid')->assertUnprocessable();
    }
}
