<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;

class IdempotencyGuard
{
    const TTL_MINUTES = 60 * 24; // 24 jam

    /**
     * Jalankan $callback hanya sekali per Idempotency-Key per user.
     * Request ulang dengan key yang sama akan mengembalikan response tersimpan,
     * bukan menjalankan ulang $callback. PRD §11 & §16.
     */
    public function handle(HttpRequest $request, callable $callback): JsonResponse
    {
        $key = $request->header('Idempotency-Key');

        if (! $key) {
            return $callback();
        }

        $cacheKey = 'idempotency:'.$request->user()->id.':'.$key;
        $cached = Cache::get($cacheKey);

        if ($cached) {
            return response()->json($cached['body'], $cached['status']);
        }

        $response = $callback();

        Cache::put($cacheKey, [
            'body' => json_decode($response->getContent(), true),
            'status' => $response->getStatusCode(),
        ], now()->addMinutes(self::TTL_MINUTES));

        return $response;
    }
}