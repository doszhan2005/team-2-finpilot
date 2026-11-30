<?php

namespace App\Domain\Finance;

final class MonthlyStatistics implements StatisticsStrategy
{
    public function calculate(StatisticsCalculator $calculator, array $transactions, string $date): array
    {
        return $calculator->monthlyStatistics($transactions, $date);
    }
}
