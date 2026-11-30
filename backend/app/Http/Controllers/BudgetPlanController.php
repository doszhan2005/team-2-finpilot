<?php

namespace App\Http\Controllers;

use App\Domain\Finance\EqualEnvelopes;
use App\Domain\Finance\FiftyThirtyTwenty;
use App\Domain\Finance\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BudgetPlanController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'income' => 'required|numeric|min:0.01|max:9999999999.99|decimal:0,2',
            'strategy' => 'required|in:50-30-20,equal',
        ]);
        $strategy = $data['strategy'] === 'equal' ? new EqualEnvelopes : new FiftyThirtyTwenty;

        return response()->json([
            'strategy' => $data['strategy'],
            'allocation' => array_map([Money::class, 'decimal'], $strategy->allocate(Money::minor((string) $data['income']))),
        ]);
    }
}
