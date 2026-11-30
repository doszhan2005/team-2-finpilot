<?php

namespace App\Domain\Finance;

final class YearlyStatistics implements StatisticsStrategy
{
    public function calculate(StatisticsCalculator $calculator, array $transactions, string $date): array
    {
        return $calculator->yearlyStatistics($transactions, $date);
    }
}
