<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Group;
use Tests\Support\Monitoring\FpmConcurrencyProbeTestCase;

#[Group('observability-integration')]
class ConcurrencyProbeTest extends FpmConcurrencyProbeTestCase
{
    public function test_in_flight_gauge_reaches_five_and_returns_to_zero(): void
    {
        $result = $this->runFpmConcurrencyProbe();

        $this->assertGreaterThanOrEqual(5, $result['peak_in_flight']);
        $this->assertGreaterThanOrEqual(5, $result['maximum_concurrent']);
        $this->assertSame(0.0, $result['final_in_flight']);
        $this->assertCount(5, $result['worker_pids']);
    }
}
