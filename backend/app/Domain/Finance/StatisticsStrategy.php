<?php

namespace App\Domain\Finance;

use App\Services\FinanceCalculator;

interface StatisticsStrategy
{
    public function calculate(FinanceCalculator $calculator, array $transactions, string $date): array;
}
