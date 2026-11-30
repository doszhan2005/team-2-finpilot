<?php

namespace App\Domain\Finance;

final class FinancialReportBuilder
{
    private array $report = [];

    public function period(string $period, string $date, string $currency): self
    {
        $this->report = ['period' => $period, 'date' => $date, 'currency' => $currency];

        return $this;
    }

    public function totals(array $totals): self
    {
        foreach ($totals as $key => $value) {
            $this->report[$key] = Money::decimal($value);
        }

        return $this;
    }

    public function categories(array $categories): self
    {
        $this->report['categories'] = $categories;

        return $this;
    }

    public function build(): array
    {
        return $this->report;
    }
}
