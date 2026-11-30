<?php

namespace App\Domain\Finance;

interface StatisticsCalculator
{
    /** Calculate totals for the selected calendar day. */
    public function dailyStatistics(array $transactions, string $date): array;

    /** Calculate totals for the selected calendar month. */
    public function monthlyStatistics(array $transactions, string $date): array;

    /** Calculate totals for the selected calendar year. */
    public function yearlyStatistics(array $transactions, string $date): array;
}
