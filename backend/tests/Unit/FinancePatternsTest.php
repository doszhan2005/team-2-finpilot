<?php

namespace Tests\Unit;

use App\Domain\Finance\DailyStatistics;
use App\Domain\Finance\EqualEnvelopes;
use App\Domain\Finance\FiftyThirtyTwenty;
use App\Domain\Finance\FinancialReportBuilder;
use App\Domain\Finance\Money;
use App\Domain\Finance\MonthlyStatistics;
use App\Domain\Finance\SignedCsvAdapter;
use App\Domain\Finance\StandardCsvAdapter;
use App\Domain\Finance\YearlyStatistics;
use App\Services\FinanceCalculator;
use PHPUnit\Framework\TestCase;

class FinancePatternsTest extends TestCase
{
    public function test_money_round_trip_in_minor_units(): void
    {
        foreach (['0.00', '1.01', '-2.75', '9999999999.99'] as $amount) {
            $this->assertSame($amount, Money::decimal(Money::minor($amount)));
        }
    }

    public function test_strategies_keep_every_minor_unit(): void
    {
        foreach ([new EqualEnvelopes, new FiftyThirtyTwenty] as $strategy) {
            $this->assertSame(101, array_sum($strategy->allocate(101)));
        }
    }

    public function test_statistics_strategies_select_the_period(): void
    {
        $rows = [
            ['type' => 'income', 'amount' => 100, 'date' => '2026-11-30'],
            ['type' => 'income', 'amount' => 200, 'date' => '2026-11-29'],
            ['type' => 'income', 'amount' => 300, 'date' => '2026-10-01'],
        ];
        $calculator = new FinanceCalculator;
        $this->assertSame(100, (new DailyStatistics)->calculate($calculator, $rows, '2026-11-30')['income']);
        $this->assertSame(300, (new MonthlyStatistics)->calculate($calculator, $rows, '2026-11-30')['income']);
        $this->assertSame(600, (new YearlyStatistics)->calculate($calculator, $rows, '2026-11-30')['income']);
    }

    public function test_builder_produces_decimal_strings_and_optional_categories(): void
    {
        $report = (new FinancialReportBuilder)->period('monthly', '2026-11-30', 'KZT')
            ->totals(['income' => 101, 'expense' => 201, 'balance' => -100])->build();
        $this->assertSame('-1.00', $report['balance']);
        $this->assertArrayNotHasKey('categories', $report);
    }

    public function test_csv_adapters_normalize_two_formats(): void
    {
        $standard = new StandardCsvAdapter;
        $signed = new SignedCsvAdapter;
        $this->assertSame(
            $standard->normalize(['2026-11-30', 'expense', '2.50', 'Food', 'Lunch']),
            $signed->normalize(['2026-11-30', '-2,50', 'Food', 'Lunch'])
        );
    }
}
