<?php

namespace App\Providers;

use App\Domain\Finance\StatisticsCalculator;
use App\Repositories\TransactionRepository;
use App\Repositories\TransactionStore;
use App\Services\FinanceCalculator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TransactionStore::class, TransactionRepository::class);
        $this->app->bind(StatisticsCalculator::class, FinanceCalculator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
