<?php

namespace App\Http\Controllers;

use App\Domain\Finance\Money;
use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $accounts = Account::where('user_id', $request->user()->id)->orderBy('id')->get();

        return response()->json($accounts->map(fn (Account $account) => $this->withBalance($account)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'type' => ['required', Rule::in(['cash', 'card', 'deposit'])],
            'currency' => ['required', Rule::in(['KZT', 'USD', 'EUR', 'RUB'])],
            'opening_balance' => 'nullable|numeric|min:-9999999999.99|max:9999999999.99|decimal:0,2',
        ]);
        $account = Account::create([...$data, 'opening_balance' => $data['opening_balance'] ?? 0, 'user_id' => $request->user()->id]);

        return response()->json($this->withBalance($account->refresh()), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $account = $this->owned($request, $id);
        $account->update($request->validate(['name' => 'required|string|max:100']));

        return response()->json($this->withBalance($account));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $account = $this->owned($request, $id);
        abort_if($account->transactions()->exists(), 409, 'Account contains transactions.');
        $account->delete();

        return response()->json(null, 204);
    }

    private function owned(Request $request, int $id): Account
    {
        return Account::where('user_id', $request->user()->id)->findOrFail($id);
    }

    private function withBalance(Account $account): array
    {
        $income = Money::minor((string) $account->transactions()->where('type', 'income')->sum('amount'));
        $expense = Money::minor((string) $account->transactions()->where('type', 'expense')->sum('amount'));

        return [...$account->toArray(), 'balance' => Money::decimal(Money::minor($account->opening_balance) + $income - $expense)];
    }
}
