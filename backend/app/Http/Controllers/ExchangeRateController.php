<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ExchangeRateController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate(['base' => 'sometimes|in:KZT,USD,EUR,RUB']);
        $base = $data['base'] ?? 'KZT';
        $result = Cache::remember('fx:'.$base, 3600, function () use ($base): ?array {
            try {
                $response = Http::acceptJson()->connectTimeout(3)->timeout(8)
                    ->get('https://open.er-api.com/v6/latest/'.$base);
            } catch (ConnectionException) {
                return null;
            }
            if (! $response->successful() || $response->json('result') !== 'success') {
                return null;
            }

            return $this->normalize($base, $response->json());
        });

        abort_if($result === null, 503, 'Exchange rate provider unavailable.');

        return response()->json($result);
    }

    private function normalize(string $base, array $data): ?array
    {
        $rates = [];
        foreach (['KZT', 'USD', 'EUR', 'RUB'] as $currency) {
            $rate = $data['rates'][$currency] ?? null;
            if (! is_numeric($rate) || $rate <= 0) {
                return null;
            }
            $rates[$currency] = $rate;
        }

        return ['base' => $base, 'rates' => $rates, 'updated_at' => $data['time_last_update_utc'] ?? null,
            'source' => 'https://www.exchangerate-api.com'];
    }
}
