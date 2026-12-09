<?php

namespace App\Monitoring;

use Prometheus\Exception\StorageException;
use Throwable;

class ConcurrencyTracker
{
    private const MAX_CAS_ATTEMPTS = 100;

    public function __construct(private readonly string $prefix) {}

    public function enter(): void
    {
        $inFlight = $this->increment($this->key('in_flight'));

        try {
            $this->updateMaximum($inFlight);
        } catch (Throwable $exception) {
            $this->decrement($this->key('in_flight'));

            throw $exception;
        }
    }

    public function leave(): void
    {
        $this->decrement($this->key('in_flight'));
    }

    /**
     * @return array{in_flight: int, maximum: int}
     */
    public function snapshot(): array
    {
        return [
            'in_flight' => $this->readOrInitialize($this->key('in_flight')),
            'maximum' => $this->readOrInitialize($this->key('concurrent_max')),
        ];
    }

    private function increment(string $key): int
    {
        apcu_add($key, 0, 0);
        $success = false;
        $value = apcu_inc($key, 1, $success);

        if (! $success || ! is_int($value)) {
            throw new StorageException('Unable to increment the shared APCu concurrency counter.');
        }

        return $value;
    }

    private function decrement(string $key): void
    {
        $success = false;
        $value = apcu_dec($key, 1, $success);

        if (! $success || ! is_int($value) || $value < 0) {
            throw new StorageException('Unable to decrement the shared APCu concurrency counter.');
        }
    }

    private function updateMaximum(int $value): void
    {
        $key = $this->key('concurrent_max');
        apcu_add($key, 0, 0);

        for ($attempt = 0; $attempt < self::MAX_CAS_ATTEMPTS; $attempt++) {
            $maximum = $this->readOrInitialize($key);

            if ($value <= $maximum) {
                return;
            }

            if (apcu_cas($key, $maximum, $value)) {
                return;
            }
        }

        throw new StorageException('Unable to update the shared APCu concurrency maximum.');
    }

    private function readOrInitialize(string $key): int
    {
        $value = apcu_fetch($key, $success);

        if ($success && is_int($value)) {
            return $value;
        }

        apcu_add($key, 0, 0);
        $value = apcu_fetch($key, $success);

        if (! $success || ! is_int($value)) {
            throw new StorageException('Unable to read the shared APCu concurrency counter.');
        }

        return $value;
    }

    private function key(string $name): string
    {
        return $this->prefix.':concurrency:'.$name;
    }
}
