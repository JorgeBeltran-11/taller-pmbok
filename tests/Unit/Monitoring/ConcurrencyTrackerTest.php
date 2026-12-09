<?php

namespace Tests\Unit\Monitoring;

use App\Monitoring\ConcurrencyTracker;
use Tests\TestCase;

class ConcurrencyTrackerTest extends TestCase
{
    public function test_separate_instances_share_and_release_concurrency_state(): void
    {
        if (! function_exists('apcu_enabled') || ! apcu_enabled()) {
            $this->markTestSkipped('APCu must be enabled for this shared-state test.');
        }

        $prefix = 'pmbok_concurrency_'.bin2hex(random_bytes(8));
        $firstWorker = new ConcurrencyTracker($prefix);
        $secondWorker = new ConcurrencyTracker($prefix);
        $scraper = new ConcurrencyTracker($prefix);

        try {
            $firstWorker->enter();
            $secondWorker->enter();

            $this->assertSame(
                ['in_flight' => 2, 'maximum' => 2],
                $scraper->snapshot()
            );

            $secondWorker->leave();
            $firstWorker->leave();

            $this->assertSame(
                ['in_flight' => 0, 'maximum' => 2],
                $scraper->snapshot()
            );
        } finally {
            apcu_delete([
                $prefix.':concurrency:in_flight',
                $prefix.':concurrency:concurrent_max',
            ]);
        }
    }
}
