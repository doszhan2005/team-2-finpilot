<?php

namespace App\Http\Controllers;

use App\Domain\Finance\CsvAdapter;
use App\Domain\Finance\SignedCsvAdapter;
use App\Domain\Finance\StandardCsvAdapter;
use App\Models\Category;
use App\Repositories\TransactionRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CsvImportController extends Controller
{
    public function __construct(private TransactionRepository $repository) {}

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'format' => 'required|in:standard,signed',
            'csv' => 'required|string|max:200000',
            'account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('user_id', $request->user()->id)],
        ]);
        $adapter = $data['format'] === 'standard' ? new StandardCsvAdapter : new SignedCsvAdapter;
        $rows = $this->parse($adapter, $data['csv']);
        $userId = $request->user()->id;
        DB::transaction(function () use ($rows, $userId, $data): void {
            foreach ($rows as $row) {
                $category = Category::firstOrCreate(['user_id' => $userId, 'type' => $row['type'], 'name' => $row['category']]);
                unset($row['category']);
                $this->repository->create($userId, [...$row, 'category_id' => $category->id, 'account_id' => $data['account_id'] ?? null]);
            }
        });

        return response()->json(['imported' => count($rows)], 201);
    }

    private function parse(CsvAdapter $adapter, string $csv): array
    {
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, preg_replace('/^\xEF\xBB\xBF/', '', $csv));
        rewind($stream);
        try {
            $header = fgetcsv($stream, separator: $adapter->delimiter(), escape: '');
            if ($header !== $adapter->header()) {
                throw ValidationException::withMessages(['csv' => 'Invalid header.']);
            }
            $rows = [];
            while (($row = fgetcsv($stream, separator: $adapter->delimiter(), escape: '')) !== false) {
                if ($row === [null]) {
                    continue;
                }
                if (count($row) !== count($header) || count($rows) >= 500) {
                    throw ValidationException::withMessages(['csv' => 'Invalid row or more than 500 rows.']);
                }
                $rows[] = $this->validateRow($adapter->normalize($row));
            }
        } finally {
            fclose($stream);
        }

        return $rows;
    }

    private function validateRow(array $row): array
    {
        return Validator::make($row, [
            'transaction_date' => 'required|date_format:Y-m-d',
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:0.01|max:9999999999.99|decimal:0,2',
            'category' => 'required|string|max:100',
            'description' => 'nullable|string|max:1000',
        ])->validate();
    }
}
