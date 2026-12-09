<?php

namespace Tests\Feature;

use App\Monitoring\ConcurrencyTracker;
use App\Monitoring\ContainerMemoryCollector;
use App\Monitoring\MetricsRegistry;
use App\Services\HealthService;
use Prometheus\CollectorRegistry;
use Prometheus\Exception\StorageException;
use Prometheus\Storage\InMemory;
use Tests\TestCase;

class PrometheusMetricsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(
            CollectorRegistry::class,
            new CollectorRegistry(new InMemory, false)
        );
        $this->app->instance(
            ConcurrencyTracker::class,
            new class extends ConcurrencyTracker
            {
                private int $inFlight = 0;

                private int $maximum = 0;

                public function __construct() {}

                public function enter(): void
                {
                    $this->inFlight++;
                    $this->maximum = max($this->maximum, $this->inFlight);
                }

                public function leave(): void
                {
                    $this->inFlight--;
                }

                public function snapshot(): array
                {
                    return [
                        'in_flight' => $this->inFlight,
                        'maximum' => $this->maximum,
                    ];
                }
            }
        );
        $this->app->instance(
            ContainerMemoryCollector::class,
            new class extends ContainerMemoryCollector
            {
                public function __construct() {}

                public function collect(): ?int
                {
                    return 4096;
                }
            }
        );
        $this->app->instance(HealthService::class, $this->healthService(true));
    }

    public function test_metrics_endpoint_returns_prometheus_text_without_sensitive_values(): void
    {
        $response = $this->get('/metrics?token=should-not-leak');

        $response->assertOk()
            ->assertHeader(
                'Content-Type',
                'text/plain; version=0.0.4; charset=utf-8'
            );
        $response->assertSee('# HELP app_container_memory_bytes', false);
        $response->assertSee('app_container_memory_bytes 4096', false);
        $response->assertDontSee('should-not-leak');
    }

    public function test_http_requests_are_counted_with_route_labels_and_duration(): void
    {
        $this->get('/estado?private=value')->assertOk();

        $response = $this->get('/metrics');

        $response->assertOk();
        $this->assertStringContainsString(
            'http_server_requests_total{route="estado",method="GET",status_code="200"} 1',
            $response->getContent()
        );
        $this->assertStringContainsString(
            'http_server_request_duration_seconds_count{route="estado",method="GET",status_code="200"} 1',
            $response->getContent()
        );
        $this->assertStringNotContainsString('private=value', $response->getContent());
    }

    public function test_metrics_requests_are_not_included_in_their_own_counters(): void
    {
        $this->get('/metrics')->assertOk();
        $response = $this->get('/metrics');

        $response->assertOk();
        $this->assertStringNotContainsString('route="metrics"', $response->getContent());
        $this->assertStringNotContainsString('http_server_requests_total{', $response->getContent());
    }

    public function test_in_flight_gauge_returns_to_zero_and_records_request_peak(): void
    {
        $this->get('/estado')->assertOk();

        $response = $this->get('/metrics');

        $response->assertOk()
            ->assertSee('http_server_requests_in_flight 0', false)
            ->assertSee('http_server_concurrent_requests_max 1', false);
    }

    public function test_http_error_responses_increment_the_error_counter(): void
    {
        $this->app->instance(HealthService::class, $this->healthService(false));

        $this->get('/estado')->assertStatus(503);

        $response = $this->get('/metrics');

        $response->assertOk();
        $this->assertStringContainsString(
            'http_server_errors_total{route="estado",method="GET",status_code="503"} 1',
            $response->getContent()
        );
    }

    public function test_missing_cgroup_memory_does_not_fail_the_metrics_response(): void
    {
        $this->app->instance(
            ContainerMemoryCollector::class,
            new class extends ContainerMemoryCollector
            {
                public function __construct() {}

                public function collect(): ?int
                {
                    return null;
                }
            }
        );

        $response = $this->get('/metrics');

        $response->assertOk();
        $this->assertStringContainsString(
            'app_container_memory_collection_success 0',
            $response->getContent()
        );
        $this->assertStringNotContainsString(
            'app_container_memory_bytes 4096',
            $response->getContent()
        );
    }

    public function test_metrics_storage_failure_returns_an_explicit_unavailable_response(): void
    {
        $metrics = \Mockery::mock(MetricsRegistry::class);
        $metrics->shouldReceive('render')
            ->once()
            ->andThrow(new StorageException('private storage detail'));
        $this->app->instance(MetricsRegistry::class, $metrics);

        $this->get('/metrics')
            ->assertServiceUnavailable()
            ->assertDontSee('private storage detail');
    }

    private function healthService(bool $mongodbAvailable): HealthService
    {
        return new class($mongodbAvailable) extends HealthService
        {
            public function __construct(private readonly bool $mongodbAvailable) {}

            protected function comprobarMongo(): bool
            {
                return $this->mongodbAvailable;
            }
        };
    }
}
