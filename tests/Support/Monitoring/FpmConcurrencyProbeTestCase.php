<?php

namespace Tests\Support\Monitoring;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

abstract class FpmConcurrencyProbeTestCase extends TestCase
{
    /**
     * @return array{
     *     arrivals: list<int>,
     *     worker_pids: list<int>,
     *     release_pid: int,
     *     peak_in_flight: float,
     *     maximum_concurrent: float,
     *     final_in_flight: float,
     *     request_counter_delta: float
     * }
     */
    protected function runFpmConcurrencyProbe(): array
    {
        if (getenv('OBSERVABILITY_FPM_INTEGRATION') !== '1') {
            $this->markTestSkipped('Set OBSERVABILITY_FPM_INTEGRATION=1 with the monitoring Compose profile running.');
        }

        $this->assertSame('testing', app()->environment());
        $this->assertTrue(Route::has('observability.test.probe.join'));
        $this->assertTrue(Route::has('observability.test.probe.release'));

        return (new FpmConcurrencyProbe)->run();
    }
}
