<?php

namespace App\Domain\Finance;

final class SignedCsvAdapter implements CsvAdapter
{
    public function delimiter(): string
    {
        return ';';
    }

    public function header(): array
    {
        return ['date', 'signed_amount', 'category', 'description'];
    }

    public function normalize(array $row): array
    {
        $amount = str_replace(',', '.', $row[1]);

        return ['transaction_date' => $row[0], 'type' => str_starts_with($amount, '-') ? 'expense' : 'income',
            'amount' => preg_replace('/^[+-]/', '', $amount), 'category' => $row[2], 'description' => $row[3]];
    }
}
