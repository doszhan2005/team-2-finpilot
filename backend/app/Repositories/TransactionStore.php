<?php

namespace App\Repositories;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;

interface TransactionStore
{
    /** Return the owner's transactions, newest first. */
    public function all(int $userId): Collection;

    /** Find a transaction belonging to the specified owner. */
    public function find(int $userId, int $id): Transaction;

    /** Persist a transaction for the specified owner. */
    public function create(int $userId, array $data): Transaction;

    /** Update an owned transaction. */
    public function update(int $userId, int $id, array $data): Transaction;

    /** Delete an owned transaction. */
    public function delete(int $userId, int $id): void;
}
