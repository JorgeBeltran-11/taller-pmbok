<?php

namespace Tests\Unit\Monitoring;

use App\Monitoring\MetricsRegistry;
use Prometheus\CollectorRegistry;
use Prometheus\Storage\InMemory;
use Tests\TestCase;

class MetricsRegistryTest extends TestCase
{
    public function test_renders_prometheus_counters_histogram_and_memory(): void
    {
        $metrics = new MetricsRegistry(new CollectorRegistry(new InMemory, false));
        $metrics->recordRequest('estado', 'GET', 200, 0.125);

        $output = $metrics->render(1024);

        $this->assertStringContainsString(
            '# TYPE http_server_requests_total counter',
            $output
        );
        $this->assertStringContainsString(
            'http_server_requests_total{route="estado",method="GET",status_code="200"} 1',
            $output
        );
        $this->assertStringContainsString(
            '# TYPE http_server_request_duration_seconds histogram',
            $output
        );
        $this->assertStringContainsString(
            'http_server_request_duration_seconds_count{route="estado",method="GET",status_code="200"} 1',
            $output
        );
        $this->assertStringContainsString(
            'http_server_errors_total{route="estado",method="GET",status_code="200"} 0',
            $output
        );
        $this->assertStringContainsString('app_container_memory_bytes 1024', $output);
        $this->assertStringContainsString('app_container_memory_collection_success 1', $output);
    }

    public function test_counts_http_errors_and_omits_stale_memory_when_read_fails(): void
    {
        $metrics = new MetricsRegistry(new CollectorRegistry(new InMemory, false));
        $metrics->recordRequest('estado', 'GET', 503, 0.25);
        $metrics->render(2048);

        $output = $metrics->render(null);

        $this->assertStringContainsString(
            'http_server_errors_total{route="estado",method="GET",status_code="503"} 1',
            $output
        );
        $this->assertStringNotContainsString('app_container_memory_bytes 2048', $output);
        $this->assertStringContainsString('app_container_memory_collection_success 0', $output);
    }

    public function test_zero_memory_is_reported_as_a_successful_measurement(): void
    {
        $metrics = new MetricsRegistry(new CollectorRegistry(new InMemory, false));

        $output = $metrics->render(0);

        $this->assertStringContainsString('app_container_memory_bytes 0', $output);
        $this->assertStringContainsString('app_container_memory_collection_success 1', $output);
    }

    public function test_does_not_expose_sensitive_or_unbounded_label_values(): void
    {
        $metrics = new MetricsRegistry(new CollectorRegistry(new InMemory, false));
        $metrics->recordRequest('orders.show', 'GET', 200, 0.01);

        $output = $metrics->render(null);

        $this->assertStringContainsString('route="orders.show"', $output);
        $this->assertStringNotContainsString('query', $output);
        $this->assertStringNotContainsString('user_id', $output);
    }
}
