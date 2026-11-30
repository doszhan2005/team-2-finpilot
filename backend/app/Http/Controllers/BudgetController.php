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
            'category_ids' => 'sometimes|array|min:1|max:30|prohibits:category_id',
            'category_ids.*' => ['integer', 'distinct', Rule::exists('categories', 'id')->where('user_id', $request->user()->id)->where('type', 'expense')],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('user_id', $request->user()->id)->where('type', 'expense')],
        ]);
        $ids = $data['category_ids'] ?? (isset($data['category_id']) ? [$data['category_id']] : []);
        $ids = array_map('intval', $ids);
        sort($ids, SORT_NUMERIC);
        $scope = $this->scope($ids);
        $budget = DB::transaction(function () use ($request, $data, $ids, $scope): Budget {
            $request->user()->newQuery()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $budget = Budget::firstOrNew([
                'user_id' => $request->user()->id,
                'month' => $data['month'].'-01',
                'currency' => $data['currency'] ?? 'KZT',
                'scope' => $scope,
            ]);
            $budget->category_id = count($ids) === 1 ? $ids[0] : null;
            $this->memento->change($budget, (string) $data['amount']);
            $budget->categories()->sync($ids);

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

    private function scope(array $ids): string
    {
        return match (count($ids)) {
            0 => 'all',
            1 => (string) $ids[0],
            default => 'set:'.substr(hash('sha256', implode(',', $ids)), 0, 28),
        };
    }

    private function status(Budget $budget): array
    {
        $query = $this->transactions->forCurrency($budget->user_id, $budget->currency)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$budget->month, date('Y-m-t', strtotime($budget->month))]);
        $ids = $budget->categories()->pluck('categories.id')->all();
        if ($ids !== []) {
            $query->whereIn('category_id', $ids);
        }
        $spent = Money::minor((string) $query->sum('amount'));
        $limit = Money::minor($budget->amount);

        return [...$budget->toArray(), 'category_ids' => $ids, 'spent' => Money::decimal($spent),
            'remaining' => Money::decimal($limit - $spent), 'used_percent' => round($spent / $limit * 100, 2),
            'warning' => $spent * 5 >= $limit * 4];
    }
}
