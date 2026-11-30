<?php

namespace App\Domain\Finance;

final class DailyStatistics implements StatisticsStrategy
{
    public function calculate(StatisticsCalculator $calculator, array $transactions, string $date): array
    {
        return $calculator->dailyStatistics($transactions, $date);
    }
}
