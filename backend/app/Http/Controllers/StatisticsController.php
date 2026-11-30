<?php

namespace App\Http\Controllers;

use App\Domain\Finance\DailyStatistics;
use App\Domain\Finance\FinancialReportBuilder;
use App\Domain\Finance\Money;
use App\Domain\Finance\MonthlyStatistics;
use App\Domain\Finance\TransactionQuery;
use App\Domain\Finance\YearlyStatistics;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\FinanceCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatisticsController extends Controller
{
    public function __construct(private TransactionQuery $query, private FinanceCalculator $calculator) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'period' => 'sometimes|in:daily,monthly,yearly',
            'date' => 'sometimes|date_format:Y-m-d',
            'currency' => 'sometimes|in:KZT,USD,EUR,RUB',
        ]);
        $period = $data['period'] ?? 'monthly';
        $date = $data['date'] ?? now()->toDateString();
        $currency = $data['currency'] ?? 'KZT';
        $rows = $this->rows($request->user()->id, $currency, $period, $date);
        $strategy = match ($period) {
            'daily' => new DailyStatistics,
            'yearly' => new YearlyStatistics,
            default => new MonthlyStatistics,
        };
        $totals = $strategy->calculate($this->calculator, $rows, $date);

        return response()->json((new FinancialReportBuilder)
            ->period($period, $date, $currency)
            ->totals($totals)
            ->categories($this->categories($request->user()->id, $rows))
            ->build());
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
