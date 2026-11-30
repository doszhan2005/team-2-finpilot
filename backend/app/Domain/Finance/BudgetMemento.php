<?php

namespace App\Domain\Finance;

use App\Models\Budget;

final class BudgetMemento
{
    public function change(Budget $budget, string $amount): void
    {
        if ($budget->exists && Money::minor($budget->amount) !== Money::minor($amount)) {
            $budget->previous_amount = $budget->amount;
        }

        $budget->amount = $amount;
        $budget->save();
    }

    public function restore(Budget $budget): void
    {
        abort_if($budget->previous_amount === null, 409, 'No previous budget.');
        $amount = $budget->previous_amount;
        $budget->previous_amount = null;
        $budget->amount = $amount;
        $budget->save();
    }
}
