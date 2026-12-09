<?php

namespace Tests\Support\Monitoring;

use RuntimeException;

class FpmConcurrencyProbe
{
    private const PARTICIPANTS = 5;

    private const PROBE_TIMEOUT_NS = 25_000_000_000;

    private const REQUEST_TIMEOUT_SECONDS = 35;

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
    public function run(): array
    {
        if (! function_exists('curl_multi_init')) {
            throw new RuntimeException('The cURL multi extension is required for FPM integration tests.');
        }

        $baseUrl = rtrim((string) (getenv('OBSERVABILITY_FPM_BASE_URL') ?: 'http://nginx'), '/');
        $prometheusUrl = rtrim((string) (getenv('OBSERVABILITY_PROMETHEUS_URL') ?: 'http://prometheus:9090'), '/');
        $runId = bin2hex(random_bytes(16));
        $basePath = $baseUrl.'/__testing/observability/concurrency/'.$runId;
        $releaseUrl = $basePath.'/release';
        $gaugeQuery = 'max(http_server_requests_in_flight{job="laravel"})';
        $maximumQuery = 'max(http_server_concurrent_requests_max{job="laravel"})';
        $counterQuery = 'sum(http_server_requests_total{job="laravel",route="observability.test.probe.join",method="GET",status_code="200"})';
        $counterBefore = $this->queryValue($prometheusUrl, $counterQuery) ?? 0.0;

        $multi = curl_multi_init();
        $handles = [];
        $running = 0;
        $released = false;

        try {
            for ($index = 0; $index < self::PARTICIPANTS; $index++) {
                $handle = curl_init($basePath.'/join');

                if ($handle === false) {
                    throw new RuntimeException('Unable to create an FPM probe request.');
                }

                curl_setopt_array($handle, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_TIMEOUT => self::REQUEST_TIMEOUT_SECONDS,
                    CURLOPT_HTTPHEADER => ['Accept: application/json'],
                ]);

                if (curl_multi_add_handle($multi, $handle) !== CURLM_OK) {
                    curl_close($handle);

                    throw new RuntimeException('Unable to queue an FPM probe request.');
                }

                $handles[] = $handle;
            }

            $peakInFlight = $this->waitForPeak($multi, $running, $prometheusUrl, $gaugeQuery);
            $release = $this->request($releaseUrl);
            $released = true;
            $this->drain($multi, $running);

            $responses = $this->readJoinResponses($handles);
            $counterAfter = $this->waitForAtLeast(
                $prometheusUrl,
                $counterQuery,
                $counterBefore + self::PARTICIPANTS
            );
            $maximumConcurrent = $this->waitForAtLeast($prometheusUrl, $maximumQuery, self::PARTICIPANTS);
            $finalInFlight = $this->waitForValue($prometheusUrl, $gaugeQuery, 0.0);

            return [
                'arrivals' => array_column($responses, 'arrival'),
                'worker_pids' => array_column($responses, 'worker_pid'),
                'release_pid' => $release['worker_pid'],
                'peak_in_flight' => $peakInFlight,
                'maximum_concurrent' => $maximumConcurrent,
                'final_in_flight' => $finalInFlight,
                'request_counter_delta' => $counterAfter - $counterBefore,
            ];
        } finally {
            try {
                if (! $released) {
                    $this->request($releaseUrl);
                }
            } finally {
                try {
                    $this->drain($multi, $running);
                } finally {
                    foreach ($handles as $handle) {
                        curl_multi_remove_handle($multi, $handle);
                        curl_close($handle);
                    }

                    curl_multi_close($multi);
                }
            }
        }
    }

    private function waitForPeak(
        \CurlMultiHandle $multi,
        int &$running,
        string $prometheusUrl,
        string $gaugeQuery
    ): float {
        $deadline = hrtime(true) + self::PROBE_TIMEOUT_NS;
        $nextPoll = 0;

        while (hrtime(true) < $deadline) {
            $this->drive($multi, $running);

            if ($running === 0) {
                throw new RuntimeException('FPM probe requests completed before reaching the concurrency barrier.');
            }

            $now = hrtime(true);

            if ($now >= $nextPoll) {
                $gauge = $this->queryValue($prometheusUrl, $gaugeQuery);

                if ($gauge !== null && $gauge >= self::PARTICIPANTS) {
                    return $gauge;
                }

                $nextPoll = $now + 250_000_000;
            }

            $this->waitForIo($multi, $running);
        }

        throw new RuntimeException('Prometheus did not observe five active FPM requests before the probe timeout.');
    }

    /**
     * @param  list<\CurlHandle>  $handles
     * @return list<array{arrival: int, worker_pid: int}>
     */
    private function readJoinResponses(array $handles): array
    {
        $responses = [];

        foreach ($handles as $handle) {
            $body = curl_multi_getcontent($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);

            if (! is_string($body) || $status !== 200) {
                throw new RuntimeException(sprintf('An FPM probe request returned HTTP %d.', $status));
            }

            $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

            if (
                ! is_array($payload)
                || ! isset($payload['arrival'], $payload['worker_pid'])
                || ! is_int($payload['arrival'])
                || ! is_int($payload['worker_pid'])
            ) {
                throw new RuntimeException('An FPM probe request returned an invalid response.');
            }

            $responses[] = [
                'arrival' => $payload['arrival'],
                'worker_pid' => $payload['worker_pid'],
            ];
        }

        return $responses;
    }

    /**
     * @return array{worker_pid: int}
     */
    private function request(string $url): array
    {
        $handle = curl_init($url);

        if ($handle === false) {
            throw new RuntimeException('Unable to create the FPM probe release request.');
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);

        try {
            $body = curl_exec($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);

            if (! is_string($body) || $status !== 200) {
                throw new RuntimeException(sprintf('The FPM probe release returned HTTP %d.', $status));
            }

            $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($payload) || ! isset($payload['worker_pid']) || ! is_int($payload['worker_pid'])) {
                throw new RuntimeException('The FPM probe release returned an invalid response.');
            }

            return ['worker_pid' => $payload['worker_pid']];
        } finally {
            curl_close($handle);
        }
    }

    private function queryValue(string $prometheusUrl, string $query): ?float
    {
        $handle = curl_init(
            $prometheusUrl.'/api/v1/query?query='.rawurlencode($query)
        );

        if ($handle === false) {
            throw new RuntimeException('Unable to create a Prometheus query.');
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 3,
        ]);

        try {
            $body = curl_exec($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);

            if (! is_string($body) || $status !== 200) {
                throw new RuntimeException(sprintf('Prometheus query returned HTTP %d.', $status));
            }

            $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } finally {
            curl_close($handle);
        }

        if (! is_array($payload) || ($payload['status'] ?? null) !== 'success') {
            throw new RuntimeException('Prometheus returned an unsuccessful query response.');
        }

        $results = $payload['data']['result'] ?? [];

        if (! is_array($results) || $results === []) {
            return null;
        }

        $value = $results[0]['value'][1] ?? null;

        return is_numeric($value) ? (float) $value : null;
    }

    private function waitForAtLeast(string $prometheusUrl, string $query, float $minimum): float
    {
        $deadline = hrtime(true) + self::PROBE_TIMEOUT_NS;

        while (hrtime(true) < $deadline) {
            $value = $this->queryValue($prometheusUrl, $query);

            if ($value !== null && $value >= $minimum) {
                return $value;
            }

            usleep(100_000);
        }

        throw new RuntimeException('Prometheus did not observe the expected request counter increment.');
    }

    private function waitForValue(string $prometheusUrl, string $query, float $expected): float
    {
        $deadline = hrtime(true) + self::PROBE_TIMEOUT_NS;

        while (hrtime(true) < $deadline) {
            $value = $this->queryValue($prometheusUrl, $query);

            if ($value === $expected) {
                return $value;
            }

            usleep(100_000);
        }

        throw new RuntimeException('Prometheus did not observe the expected final in-flight gauge value.');
    }

    private function drive(\CurlMultiHandle $multi, int &$running): void
    {
        do {
            $status = curl_multi_exec($multi, $running);
        } while ($status === CURLM_CALL_MULTI_PERFORM);

        if ($status !== CURLM_OK) {
            throw new RuntimeException('The cURL multi handle failed while driving FPM requests.');
        }
    }

    private function drain(\CurlMultiHandle $multi, int &$running): void
    {
        $deadline = hrtime(true) + self::PROBE_TIMEOUT_NS + 10_000_000_000;

        do {
            $this->drive($multi, $running);

            if ($running === 0) {
                return;
            }

            $this->waitForIo($multi, $running);
        } while (hrtime(true) < $deadline);

        throw new RuntimeException('FPM probe requests remained active after releasing the barrier.');
    }

    private function waitForIo(\CurlMultiHandle $multi, int $running): void
    {
        if ($running > 0 && curl_multi_select($multi, 0.05) === -1) {
            usleep(10_000);
        }
    }
}
