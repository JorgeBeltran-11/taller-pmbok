<?php

namespace Tests\Feature;

use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\APC;
use Tests\TestCase;

class PrometheusApcuStorageTest extends TestCase
{
    public function test_registered_metrics_are_visible_through_separate_apcu_registry_instances(): void
    {
        if (! function_exists('apcu_enabled') || ! apcu_enabled()) {
            $this->markTestSkipped('APCu must be enabled for this storage test.');
        }

        $prefix = 'pmbok_test_'.bin2hex(random_bytes(8));
        $writer = new CollectorRegistry(new APC($prefix), false);
        $writer->getOrRegisterCounter(
            '',
            'http_server_requests_total',
            'HTTP requests.',
            ['route', 'method', 'status_code']
        )->inc(['estado', 'GET', '200']);

        try {
            $reader = new CollectorRegistry(new APC($prefix), false);
            $output = (new RenderTextFormat)->render($reader->getMetricFamilySamples());

            $this->assertStringContainsString(
                'http_server_requests_total{route="estado",method="GET",status_code="200"} 1',
                $output
            );
        } finally {
            $writer->wipeStorage();
        }
    }
}
