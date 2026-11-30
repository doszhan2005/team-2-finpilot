<?php

namespace App\Domain\Finance;

use App\Models\Account;
use App\Models\Category;
use App\Models\Tag;
use App\Models\Transaction;
use App\Models\TransactionMemento;
use App\Repositories\TransactionRepository;
use Illuminate\Support\Facades\DB;

final class TransactionUndo
{
    public function __construct(private TransactionRepository $repository) {}

    public function delete(int $userId, int $id): void
    {
        DB::transaction(function () use ($userId, $id): void {
            $transaction = Transaction::where('user_id', $userId)->lockForUpdate()->findOrFail($id);
            TransactionMemento::where('user_id', $userId)->where('expires_at', '<=', now())->delete();
            $snapshot = $transaction->only(['category_id', 'account_id', 'type', 'amount', 'description', 'transaction_date']);
            $snapshot['tag_ids'] = $transaction->tags()->pluck('tags.id')->all();
            TransactionMemento::create([
                'user_id' => $userId,
                'original_id' => $id,
                'snapshot' => $snapshot,
                'expires_at' => now()->addMinutes(10),
            ]);
            $this->repository->delete($userId, $id);
        });
    }

    public function restore(int $userId, int $id): Transaction
    {
        return DB::transaction(function () use ($userId, $id): Transaction {
            $memento = TransactionMemento::where('user_id', $userId)->where('original_id', $id)
                ->where('expires_at', '>', now())->lockForUpdate()->firstOrFail();
            $snapshot = $memento->snapshot;
            $this->validateReferences($userId, $snapshot);
            $tags = Tag::where('user_id', $userId)->whereIn('id', $snapshot['tag_ids'])->pluck('id');
            unset($snapshot['tag_ids']);
            $transaction = $this->repository->create($userId, $snapshot);
            $transaction->tags()->sync($tags);
            $memento->delete();

            return $transaction;
        });
    }

    private function validateReferences(int $userId, array $snapshot): void
    {
        $categoryExists = Category::where('user_id', $userId)->where('type', $snapshot['type'])
            ->whereKey($snapshot['category_id'])->exists();
        $accountExists = $snapshot['account_id'] === null || Account::where('user_id', $userId)
            ->whereKey($snapshot['account_id'])->exists();
        abort_unless($categoryExists && $accountExists, 409, 'Original account or category no longer exists.');
    }
}
