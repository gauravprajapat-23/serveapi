<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class CacheResponse
{
    public function handle(Request $request, Closure $next, int $minutes = 5): Response
    {
        if ($request->method() !== 'GET') {
            return $next($request);
        }

        $key = $this->getCacheKey($request);

        $cached = Cache::get($key);
        if ($cached) {
            return response()->json($cached['data'])
                ->withHeaders($cached['headers'] ?? [])
                ->setStatusCode($cached['status'] ?? 200);
        }

        /** @var Response $response */
        $response = $next($request);

        if ($response->getStatusCode() === 200) {
            $data = json_decode($response->getContent(), true);

            Cache::put($key, [
                'data' => $data,
                'status' => $response->getStatusCode(),
                'headers' => [
                    'Content-Type' => $response->headers->get('Content-Type'),
                ],
            ], now()->addMinutes($minutes));
        }

        return $response;
    }

    protected function getCacheKey(Request $request): string
    {
        $userId = $request->user()?->id ?? 'guest';

        return 'api_response:' . md5($request->url() . '?' . $request->getQueryString() . ':' . $userId);
    }
}
