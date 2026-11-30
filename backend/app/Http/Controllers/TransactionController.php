<?php

namespace App\Http\Controllers;

use App\Domain\Finance\TransactionUndo;
use App\Models\Category;
use App\Models\Transaction;
use App\Repositories\TransactionRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function __construct(
        private TransactionRepository $repository,
        private TransactionUndo $undo
    ) {}

    public function index(Request $request): JsonResponse
    {
        if (! $request->is('api/v1/*') && ! $request->hasAny(['page', 'per_page', 'type', 'from', 'to', 'search', 'category_id', 'account_id'])) {
            return response()->json($this->repository->all($request->user()->id));
        }

        $data = $request->validate([
            'per_page' => 'sometimes|integer|min:1|max:100',
            'page' => 'sometimes|integer|min:1',
            'type' => 'sometimes|in:income,expense',
            'category_id' => 'sometimes|integer|min:1',
            'account_id' => 'sometimes|integer|min:1',
            'from' => 'sometimes|date_format:Y-m-d',
            'to' => 'sometimes|date_format:Y-m-d',
            'search' => 'sometimes|string|max:100',
        ]);
        $query = Transaction::where('user_id', $request->user()->id);
        foreach (['type' => ['type', '='], 'from' => ['transaction_date', '>='], 'to' => ['transaction_date', '<='], 'category_id' => ['category_id', '='], 'account_id' => ['account_id', '=']] as $key => [$column, $operator]) {
            if (isset($data[$key])) {
                $query->where($column, $operator, $data[$key]);
            }
        }
        if (isset($data['search'])) {
            $query->where('description', 'like', '%'.$data['search'].'%');
        }

        return response()->json($query->latest('id')->paginate($data['per_page'] ?? 20));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedData($request);

        return response()->json(
            $this->repository->create(
                $request->user()->id,
                $data
            ),
            201
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json(
            $this->repository->find(
                $request->user()->id,
                $id
            )
        );
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $this->validatedData($request);

        return response()->json(
            $this->repository->update(
                $request->user()->id,
                $id,
                $data
            )
        );
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->undo->delete($request->user()->id, $id);

        return response()->json(null, 204);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        return response()->json($this->undo->restore($request->user()->id, $id), 201);
    }

    public function categories(Request $request): JsonResponse
    {
        return response()->json(
            Category::where('user_id', $request->user()->id)->get()
        );
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'category_id' => 'required|integer',
            'account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('user_id', $request->user()->id)],
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:0.01|max:9999999999.99|decimal:0,2',
            'description' => 'nullable|string|max:1000',
            'transaction_date' => 'required|date_format:Y-m-d',
        ]);

        $validCategory = Category::where('id', $data['category_id'])
            ->where('user_id', $request->user()->id)
            ->where('type', $data['type'])
            ->exists();

        if (! $validCategory) {
            throw ValidationException::withMessages([
                'category_id' => 'Invalid category.',
            ]);
        }

        return $data;
    }
}
