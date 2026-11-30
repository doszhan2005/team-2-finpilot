<?php

namespace App\Domain\Finance;

final class EqualEnvelopes implements BudgetAllocationStrategy
{
    public function allocate(int $income): array
    {
        $share = intdiv($income, 3);

        return ['needs' => $share, 'wants' => $share, 'savings' => $income - $share * 2];
    }
}
