<?php

namespace App\Domain\Finance;

interface CsvAdapter
{
    public function delimiter(): string;

    public function header(): array;

    public function normalize(array $row): array;
}
