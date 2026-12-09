<?php

use App\Http\Controllers\EstadoController;
use App\Http\Controllers\PrometheusMetricsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/estado');
Route::get('/estado', EstadoController::class)->name('estado');
Route::get('/metrics', PrometheusMetricsController::class)->name('metrics');

if (app()->environment('testing')) {
    $probePrefix = (string) config('observability.apcu_prefix').':fpm-probe:';

    Route::get('/__testing/observability/concurrency/{runId}/join', function (string $runId) use ($probePrefix) {
        if (! function_exists('apcu_enabled') || ! apcu_enabled()) {
            return response()->json(['message' => 'APCu is unavailable.'], 503);
        }

        $key = $probePrefix.$runId;
        $arrivalsKey = $key.':arrivals';
        $releaseKey = $key.':released';

        apcu_add($arrivalsKey, 0, 60);
        $arrival = apcu_inc($arrivalsKey, 1, $success);

        if (! $success || ! is_int($arrival)) {
            return response()->json(['message' => 'Unable to increment the probe counter.'], 503);
        }

        $deadline = hrtime(true) + 25_000_000_000;

        do {
            $released = apcu_fetch($releaseKey, $found);

            if ($found && $released === true) {
                return response()->json([
                    'arrival' => $arrival,
                    'worker_pid' => getmypid(),
                ]);
            }

            if (hrtime(true) >= $deadline) {
                return response()->json(['message' => 'Probe barrier timed out.'], 503);
            }

            usleep(10_000);
        } while (true);
    })->where('runId', '[a-f0-9]{32}')
        ->name('observability.test.probe.join');

    Route::get('/__testing/observability/concurrency/{runId}/release', function (string $runId) use ($probePrefix) {
        if (! function_exists('apcu_enabled') || ! apcu_enabled()) {
            return response()->json(['message' => 'APCu is unavailable.'], 503);
        }

        if (! apcu_store($probePrefix.$runId.':released', true, 60)) {
            return response()->json(['message' => 'Unable to release the probe barrier.'], 503);
        }

        return response()->json(['worker_pid' => getmypid()]);
    })->where('runId', '[a-f0-9]{32}')
        ->name('observability.test.probe.release');
}
