<?php

namespace App\Domain\Finance;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;

final class TransactionQuery
{
    public function forCurrency(int $userId, string $currency): Builder
    {
        return Transaction::query()->where('user_id', $userId)
            ->where(function (Builder $query) use ($currency): void {
                $query->whereHas('account', fn (Builder $account) => $account->where('currency', $currency));

                if ($currency === 'KZT') {
                    $query->orWhereNull('account_id');
                }
            });
    }

}
