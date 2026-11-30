<?php

namespace App\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class ApiErrorResponse
{
    public function normalize(Response $response): Response
    {
        $status = $response->getStatusCode();
        if (! request()->is('api/*') || $status < 400) {
            return $response;
        }
        $data = json_decode((string) $response->getContent(), true);
        $message = $status >= 500
            ? ($status === 503 ? 'Service unavailable.' : 'Server error.')
            : ($data['message'] ?? Response::$statusTexts[$status] ?? 'Request failed.');
        $payload = ['status' => $status, 'message' => $message,
            'errors' => (object) ($status === 422 ? ($data['errors'] ?? []) : [])];

        if ($response instanceof JsonResponse) {
            $response->setData($payload);

            return $response;
        }
        $headers = $response->headers->all();
        unset($headers['content-type'], $headers['content-length']);

        return response()->json($payload, $status, $headers);
    }
}
