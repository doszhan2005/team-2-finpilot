<?php

namespace App\Domain\Finance;

interface StatisticsStrategy
{
    public function calculate(StatisticsCalculator $calculator, array $transactions, string $date): array;
}
