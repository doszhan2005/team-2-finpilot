<?php

namespace App\Domain\Finance;

use App\Services\FinanceCalculator;

final class DailyStatistics implements StatisticsStrategy
{
    public function calculate(FinanceCalculator $calculator, array $transactions, string $date): array
    {
        return $calculator->dailyStatistics($transactions, $date);
    }
}
