<?php

namespace App\Http\Middleware;

use App\Monitoring\ConcurrencyTracker;
use App\Monitoring\MetricsRegistry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CollectPrometheusMetrics
{
    public function __construct(
        private readonly MetricsRegistry $metrics,
        private readonly ConcurrencyTracker $concurrency
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('metrics')) {
            return $next($request);
        }

        $startedAt = hrtime(true);
        $this->concurrency->enter();

        try {
            try {
                $response = $next($request);
            } catch (Throwable $exception) {
                $statusCode = $exception instanceof HttpExceptionInterface
                    ? $exception->getStatusCode()
                    : 500;
                $this->record($request, $statusCode, $startedAt);

                throw $exception;
            }

            $this->record($request, $response->getStatusCode(), $startedAt);

            return $response;
        } finally {
            $this->concurrency->leave();
        }
    }

    private function record(Request $request, int $statusCode, int $startedAt): void
    {
        $route = $request->route();
        $routeLabel = $route instanceof RoutingRoute
            ? (string) ($route->getName() ?: $route->uri())
            : 'unmatched';
        $method = strtoupper($request->method());

        if (! in_array($method, ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], true)) {
            $method = 'OTHER';
        }

        $durationSeconds = (hrtime(true) - $startedAt) / 1_000_000_000;

        $this->metrics->recordRequest(
            $routeLabel,
            $method,
            $statusCode,
            max(0.0, $durationSeconds)
        );
    }
}
