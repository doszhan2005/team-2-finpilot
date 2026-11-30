<?php

namespace App\Domain\Finance;

interface BudgetAllocationStrategy
{
    public function allocate(int $income): array;
}
