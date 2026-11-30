<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class ApiRequestContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $started = microtime(true);
        $body = $request->getContent();
        if ($request->isJson() && trim($body) !== '' && ! json_validate($body)) {
            Log::warning('api.invalid_json', ['method' => $request->method()]);
            abort(400, 'Malformed JSON request.');
        }

        $response = $next($request);
        $status = $response->getStatusCode();
        $route = $request->route()?->uri() ?? 'unknown';
        Log::log($status >= 500 ? 'error' : ($status >= 400 ? 'warning' : 'info'), 'api.request', [
            'method' => $request->method(),
            'route' => $route,
            'status' => $status,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
        ]);
        $this->recordActivity($request, $status, $route);

        return $response;
    }

    private function recordActivity(Request $request, int $status, string $route): void
    {
        if ($status >= 400 || ! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true) || ! $request->user()) {
            return;
        }
        try {
            DB::table('activity_logs')->insert([
                'user_id' => $request->user()->id,
                'action' => $request->method().' '.$route,
                'created_at' => now(),
            ]);
        } catch (QueryException) {
            Log::warning('api.activity_log_unavailable');
        }
    }
}
