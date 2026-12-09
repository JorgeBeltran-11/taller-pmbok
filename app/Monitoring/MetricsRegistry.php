<?php

namespace App\Monitoring;

use Prometheus\CollectorRegistry;
use Prometheus\Counter;
use Prometheus\Gauge;
use Prometheus\Histogram;
use Prometheus\RenderTextFormat;

class MetricsRegistry
{
    private const DURATION_BUCKETS = [
        0.005,
        0.01,
        0.025,
        0.05,
        0.1,
        0.25,
        0.5,
        1,
        2.5,
        5,
        10,
        30,
        60,
    ];

    private Counter $requests;

    private Counter $errors;

    private Histogram $duration;

    private Gauge $memory;

    private Gauge $memoryCollectionSuccess;

    private Gauge $requestsInFlight;

    private Gauge $concurrentRequestsMax;

    public function __construct(private readonly CollectorRegistry $registry)
    {
        $labels = ['route', 'method', 'status_code'];

        $this->requests = $registry->getOrRegisterCounter(
            '',
            'http_server_requests_total',
            'Total HTTP requests handled by the application.',
            $labels
        );
        $this->errors = $registry->getOrRegisterCounter(
            '',
            'http_server_errors_total',
            'Total HTTP 5xx responses; candidate error classification.',
            $labels
        );
        $this->duration = $registry->getOrRegisterHistogram(
            '',
            'http_server_request_duration_seconds',
            'HTTP request duration in seconds.',
            $labels,
            self::DURATION_BUCKETS
        );
        $this->memory = $registry->getOrRegisterGauge(
            '',
            'app_container_memory_bytes',
            'Current memory usage of the application container in bytes.'
        );
        $this->memoryCollectionSuccess = $registry->getOrRegisterGauge(
            '',
            'app_container_memory_collection_success',
            'Whether the current cgroup memory collection succeeded.'
        );
        $this->requestsInFlight = $registry->getOrRegisterGauge(
            '',
            'http_server_requests_in_flight',
            'HTTP requests currently being handled by the application instance.'
        );
        $this->concurrentRequestsMax = $registry->getOrRegisterGauge(
            '',
            'http_server_concurrent_requests_max',
            'Maximum concurrent HTTP requests observed by the application instance.'
        );
    }

    public function recordRequest(
        string $route,
        string $method,
        int $statusCode,
        float $durationSeconds
    ): void {
        $labels = [
            $this->normalizeRoute($route),
            $this->normalizeMethod($method),
            (string) min(599, max(100, $statusCode)),
        ];

        $this->requests->inc($labels);
        $this->errors->incBy($statusCode >= 500 ? 1 : 0, $labels);

        $this->duration->observe(max(0.0, $durationSeconds), $labels);
    }

    public function render(
        ?int $memoryBytes,
        int $requestsInFlight = 0,
        int $concurrentRequestsMax = 0
    ): string {
        $memoryAvailable = $memoryBytes !== null;
        $this->memoryCollectionSuccess->set($memoryAvailable ? 1 : 0);
        $this->requestsInFlight->set(max(0, $requestsInFlight));
        $this->concurrentRequestsMax->set(max(0, $concurrentRequestsMax));

        if ($memoryAvailable) {
            $this->memory->set($memoryBytes);
        }

        $body = (new RenderTextFormat)->render($this->registry->getMetricFamilySamples());

        if ($memoryAvailable) {
            return $body;
        }

        $lines = explode("\n", $body);
        $lines = array_filter(
            $lines,
            static fn (string $line): bool => ! str_starts_with($line, 'app_container_memory_bytes ')
        );

        return implode("\n", $lines);
    }

    private function normalizeRoute(string $route): string
    {
        if (
            $route === ''
            || strlen($route) > 128
            || preg_match('/\A[A-Za-z0-9_{}\/.:-]+\z/', $route) !== 1
        ) {
            return 'unmatched';
        }

        return $route;
    }

    private function normalizeMethod(string $method): string
    {
        $method = strtoupper($method);

        return in_array($method, ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], true)
            ? $method
            : 'OTHER';
    }
}
