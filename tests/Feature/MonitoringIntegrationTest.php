<?php

namespace Tests\Feature;

use Tests\Support\Monitoring\FpmConcurrencyProbeTestCase;

class MonitoringIntegrationTest extends FpmConcurrencyProbeTestCase
{
    public function test_testing_probe_synchronizes_five_distinct_fpm_workers(): void
    {
        $result = $this->runFpmConcurrencyProbe();

        $this->assertCount(5, $result['arrivals']);
        $this->assertCount(5, array_unique($result['worker_pids']));
        $this->assertNotContains($result['release_pid'], $result['worker_pids']);
    }
}
