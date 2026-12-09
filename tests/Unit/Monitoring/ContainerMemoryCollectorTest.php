<?php

namespace Tests\Unit\Monitoring;

use App\Monitoring\ContainerMemoryCollector;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ContainerMemoryCollectorTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/pmbok-cgroup-'.bin2hex(random_bytes(8));
        mkdir($this->root, 0700, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_reads_cgroup_v2_memory_current(): void
    {
        $memoryFile = $this->writeFixture(
            '0::/worker',
            'cgroup2',
            'cgroup rw',
            'memory.current',
            '123456'
        );

        $collector = new ContainerMemoryCollector(
            $this->root.'/proc-cgroup',
            $this->root.'/mountinfo'
        );

        $this->assertSame(123456, $collector->collect());
        $this->assertFileExists($memoryFile);
    }

    public function test_reads_cgroup_v1_memory_usage(): void
    {
        $this->writeFixture(
            '5:cpu,memory:/worker',
            'cgroup',
            'rw,memory',
            'memory.usage_in_bytes',
            '654321'
        );

        $collector = new ContainerMemoryCollector(
            $this->root.'/proc-cgroup',
            $this->root.'/mountinfo'
        );

        $this->assertSame(654321, $collector->collect());
    }

    public function test_zero_bytes_is_a_valid_cgroup_memory_value(): void
    {
        $this->writeFixture(
            '0::/worker',
            'cgroup2',
            'rw',
            'memory.current',
            '0'
        );

        $collector = new ContainerMemoryCollector(
            $this->root.'/proc-cgroup',
            $this->root.'/mountinfo'
        );

        $this->assertSame(0, $collector->collect());
    }

    public function test_returns_null_and_logs_when_cgroup_memory_is_unavailable(): void
    {
        $memoryFile = $this->writeFixture(
            '0::/worker',
            'cgroup2',
            'rw',
            'memory.current',
            '123'
        );
        unlink($memoryFile);
        Log::shouldReceive('warning')->once();

        $collector = new ContainerMemoryCollector(
            $this->root.'/proc-cgroup',
            $this->root.'/mountinfo'
        );

        $this->assertNull($collector->collect());
    }

    public function test_returns_null_and_logs_when_cgroup_metadata_is_missing(): void
    {
        Log::shouldReceive('warning')->once();

        $collector = new ContainerMemoryCollector(
            $this->root.'/missing-proc-cgroup',
            $this->root.'/missing-mountinfo'
        );

        $this->assertNull($collector->collect());
    }

    public function test_returns_null_and_logs_when_cgroup_memory_is_unreadable(): void
    {
        $memoryFile = $this->writeFixture(
            '0::/worker',
            'cgroup2',
            'rw',
            'memory.current',
            '123'
        );
        $this->assertTrue(chmod($memoryFile, 0000));

        if (is_readable($memoryFile)) {
            $this->markTestSkipped('Run this test as an unprivileged user to verify denied reads.');
        }

        Log::shouldReceive('warning')->once();

        $collector = new ContainerMemoryCollector(
            $this->root.'/proc-cgroup',
            $this->root.'/mountinfo'
        );

        $this->assertNull($collector->collect());
    }

    public function test_rejects_non_numeric_cgroup_memory_contents(): void
    {
        $this->writeFixture(
            '0::/worker',
            'cgroup2',
            'rw',
            'memory.current',
            'not-a-number'
        );
        Log::shouldReceive('warning')->once();

        $collector = new ContainerMemoryCollector(
            $this->root.'/proc-cgroup',
            $this->root.'/mountinfo'
        );

        $this->assertNull($collector->collect());
    }

    private function writeFixture(
        string $membership,
        string $filesystem,
        string $superOptions,
        string $filename,
        string $content
    ): string {
        $mountPoint = $this->root.'/cgroup';
        $memberDirectory = $mountPoint.'/worker';
        mkdir($memberDirectory, 0700, true);
        file_put_contents($this->root.'/proc-cgroup', $membership);
        file_put_contents(
            $this->root.'/mountinfo',
            sprintf(
                "31 23 0:28 / %s rw,nosuid,nodev,noexec,relatime - %s cgroup %s\n",
                $mountPoint,
                $filesystem,
                $superOptions
            )
        );

        $memoryFile = $memberDirectory.'/'.$filename;
        file_put_contents($memoryFile, $content);

        return $memoryFile;
    }
}
