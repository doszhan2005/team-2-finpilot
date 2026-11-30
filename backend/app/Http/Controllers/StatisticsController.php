<?php

namespace App\Http\Controllers;

use App\Domain\Finance\DailyStatistics;
use App\Domain\Finance\FinancialReportBuilder;
use App\Domain\Finance\Money;
use App\Domain\Finance\MonthlyReportCsv;
use App\Domain\Finance\MonthlyStatistics;
use App\Domain\Finance\StatisticsCalculator;
use App\Domain\Finance\TransactionQuery;
use App\Domain\Finance\YearlyStatistics;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatisticsController extends Controller
{
    public function __construct(
        private TransactionQuery $query,
        private StatisticsCalculator $calculator,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'period' => 'sometimes|in:daily,monthly,yearly',
            'date' => 'sometimes|date_format:Y-m-d',
            'currency' => 'sometimes|in:KZT,USD,EUR,RUB',
        ]);

        return response()->json($this->report($request->user()->id, $data['period'] ?? 'monthly', $data['date'] ?? now()->toDateString(), $data['currency'] ?? 'KZT'));
    }

    /**
     * Return data for a monthly report; the mobile client can render its PDF.
     */
    public function monthly(Request $request): JsonResponse
    {
        return response()->json($this->monthlyReport($request));
    }

    /**
     * Download an Excel-compatible UTF-8 CSV report.
     */
    public function export(Request $request, MonthlyReportCsv $csv): StreamedResponse
    {
        $report = $this->monthlyReport($request);
        $filename = 'finpilot-'.substr($report['date'], 0, 7).'-'.$report['currency'].'.csv';

        return response()->streamDownload(
            function () use ($report, $csv): void {
                $stream = fopen('php://output', 'w');
                $csv->write($stream, $report);
                fclose($stream);
            },
            $filename,
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    private function monthlyReport(Request $request): array
    {
        $data = $request->validate([
            'month' => 'sometimes|date_format:Y-m',
            'currency' => 'sometimes|in:KZT,USD,EUR,RUB',
        ]);

        return $this->report($request->user()->id, 'monthly', ($data['month'] ?? now()->format('Y-m')).'-01', $data['currency'] ?? 'KZT');
    }

    private function report(int $userId, string $period, string $date, string $currency): array
    {
        $rows = $this->rows($userId, $currency, $period, $date);
        $strategy = match ($period) {
            'daily' => new DailyStatistics,
            'yearly' => new YearlyStatistics,
            default => new MonthlyStatistics,
        };
        $totals = $strategy->calculate($this->calculator, $rows, $date);

        return (new FinancialReportBuilder)
            ->period($period, $date, $currency)
            ->totals($totals)
            ->categories($this->categories($userId, $rows))
            ->build();
    }

    private function rows(int $userId, string $currency, string $period, string $date): array
    {
        $prefix = match ($period) {
            'daily' => $date,
            'yearly' => substr($date, 0, 4),
            default => substr($date, 0, 7),
        };
        $query = $this->query->forCurrency($userId, $currency)
            ->where('transaction_date', 'like', $prefix.'%');

        return $query->get()->map(fn (Transaction $row) => [
            'category_id' => $row->category_id,
            'type' => $row->type,
            'amount' => Money::minor($row->amount),
            'date' => $row->transaction_date,
        ])->all();
    }

    private function categories(int $userId, array $rows): array
    {
        $names = Category::where('user_id', $userId)->pluck('name', 'id');
        $amounts = [];
        foreach ($rows as $row) {
            if ($row['type'] === 'expense') {
                $id = $row['category_id'];
                $amounts[$id] = ($amounts[$id] ?? 0) + $row['amount'];
            }
        }
        $result = [];
        foreach ($amounts as $id => $amount) {
            $result[] = ['category_id' => $id, 'name' => $names[$id], 'amount' => Money::decimal($amount)];
        }

        return $result;
    }
}
