<?php

namespace App\Domain\Finance;

use App\Services\FinanceCalculator;

final class MonthlyStatistics implements StatisticsStrategy
{
    public function calculate(FinanceCalculator $calculator, array $transactions, string $date): array
    {
        return $calculator->monthlyStatistics($transactions, $date);
    }
}
