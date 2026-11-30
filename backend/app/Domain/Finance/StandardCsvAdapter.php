<?php

namespace App\Domain\Finance;

final class StandardCsvAdapter implements CsvAdapter
{
    public function delimiter(): string
    {
        return ',';
    }

    public function header(): array
    {
        return ['date', 'type', 'amount', 'category', 'description'];
    }

    public function normalize(array $row): array
    {
        return ['transaction_date' => $row[0], 'type' => $row[1], 'amount' => $row[2], 'category' => $row[3], 'description' => $row[4]];
    }
}
