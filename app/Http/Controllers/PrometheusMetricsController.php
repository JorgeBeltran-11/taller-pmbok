<?php

namespace App\Http\Controllers;

use App\Monitoring\ConcurrencyTracker;
use App\Monitoring\ContainerMemoryCollector;
use App\Monitoring\MetricsRegistry;
use Illuminate\Http\Response;
use Prometheus\Exception\StorageException;

class PrometheusMetricsController extends Controller
{
    public function __invoke(
        ContainerMemoryCollector $memoryCollector,
        ConcurrencyTracker $concurrency,
        MetricsRegistry $metrics
    ): Response {
        try {
            $memoryBytes = $memoryCollector->collect();
            $concurrencySnapshot = $concurrency->snapshot();
            $body = $metrics->render(
                $memoryBytes,
                $concurrencySnapshot['in_flight'],
                $concurrencySnapshot['maximum']
            );
        } catch (StorageException $exception) {
            report($exception);

            abort(503, 'Metrics storage is unavailable.');
        }

        return response($body, 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
        ]);
    }
}
