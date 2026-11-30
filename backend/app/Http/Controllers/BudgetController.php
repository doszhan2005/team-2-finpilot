<?php

namespace App\Http\Controllers;

use App\Domain\Finance\BudgetMemento;
use App\Domain\Finance\Money;
use App\Domain\Finance\TransactionQuery;
use App\Models\Budget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BudgetController extends Controller
{
    public function __construct(private TransactionQuery $transactions, private BudgetMemento $memento) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['month' => 'sometimes|date_format:Y-m']);
        $month = ($data['month'] ?? now()->format('Y-m')).'-01';
        $budgets = Budget::where('user_id', $request->user()->id)->where('month', $month)->get();

        return response()->json($budgets->map(fn (Budget $budget) => $this->status($budget)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'month' => 'required|date_format:Y-m',
            'amount' => 'required|numeric|min:0.01|max:9999999999.99|decimal:0,2',
            'currency' => ['sometimes', Rule::in(['KZT', 'USD', 'EUR', 'RUB'])],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('user_id', $request->user()->id)->where('type', 'expense')],
        ]);
        $budget = DB::transaction(function () use ($request, $data): Budget {
            $request->user()->newQuery()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $budget = Budget::firstOrNew([
                'user_id' => $request->user()->id,
                'month' => $data['month'].'-01',
                'currency' => $data['currency'] ?? 'KZT',
                'scope' => (string) ($data['category_id'] ?? 'all'),
            ]);
            $budget->category_id = $data['category_id'] ?? null;
            $this->memento->change($budget, (string) $data['amount']);

            return $budget->refresh();
        });

        return response()->json($this->status($budget), $budget->wasRecentlyCreated ? 201 : 200);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $budget = DB::transaction(function () use ($request, $id): Budget {
            $budget = Budget::where('user_id', $request->user()->id)->lockForUpdate()->findOrFail($id);
            $this->memento->restore($budget);

            return $budget->refresh();
        });

        return response()->json($this->status($budget));
    }

    private function status(Budget $budget): array
    {
        $query = $this->transactions->forCurrency($budget->user_id, $budget->currency)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$budget->month, date('Y-m-t', strtotime($budget->month))]);
        if ($budget->category_id !== null) {
            $query->where('category_id', $budget->category_id);
        }
        $spent = Money::minor((string) $query->sum('amount'));
        $limit = Money::minor($budget->amount);

        return [...$budget->toArray(), 'spent' => Money::decimal($spent),
            'remaining' => Money::decimal($limit - $spent), 'used_percent' => round($spent / $limit * 100, 2),
            'warning' => $spent * 5 >= $limit * 4];
    }
}
