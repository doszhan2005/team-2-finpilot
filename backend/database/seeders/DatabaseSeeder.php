<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $user = User::firstOrCreate(['email' => 'test@example.com'], [
            'name' => 'Test User',
            'password' => 'local-demo-only-2026',
        ]);
        $admin = User::firstOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Local Admin',
            'password' => 'local-admin-only-2026',
        ]);
        $admin->forceFill(['role_id' => 1])->save();
        foreach (['income' => 'Жалақы', 'expense' => 'Азық-түлік'] as $type => $name) {
            Category::firstOrCreate(['user_id' => $user->id, 'type' => $type, 'name' => $name]);
        }
        Account::firstOrCreate(['user_id' => $user->id, 'name' => 'Қолма-қол'], [
            'currency' => 'KZT',
            'type' => 'cash',
            'opening_balance' => '0.00',
        ]);
    }
}
