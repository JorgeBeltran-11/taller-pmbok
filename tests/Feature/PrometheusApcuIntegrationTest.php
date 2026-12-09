<?php

namespace Tests\Feature;

use Tests\Support\Monitoring\FpmConcurrencyProbeTestCase;

class PrometheusApcuIntegrationTest extends FpmConcurrencyProbeTestCase
{
    public function test_apcu_counter_is_shared_across_all_six_fpm_workers_and_scraped_once(): void
    {
        $result = $this->runFpmConcurrencyProbe();
        $arrivals = $result['arrivals'];
        sort($arrivals);

        $workerPids = array_unique([
            ...$result['worker_pids'],
            $result['release_pid'],
        ]);

        $this->assertSame([1, 2, 3, 4, 5], $arrivals);
        $this->assertCount(6, $workerPids);
        $this->assertSame(5.0, $result['request_counter_delta']);
    }
}
