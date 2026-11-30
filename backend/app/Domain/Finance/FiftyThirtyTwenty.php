<?php

namespace App\Domain\Finance;

final class FiftyThirtyTwenty implements BudgetAllocationStrategy
{
    public function allocate(int $income): array
    {
        $needs = intdiv($income * 50, 100);
        $wants = intdiv($income * 30, 100);

        return ['needs' => $needs, 'wants' => $wants, 'savings' => $income - $needs - $wants];
    }
}
