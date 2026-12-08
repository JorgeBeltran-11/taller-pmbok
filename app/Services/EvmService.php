<?php

namespace App\Services;

/**
 * Gestión del valor ganado (EVM) con los indicadores básicos de PMBOK.
 */
class EvmService
{
    /**
     * @return array{pv: float, ev: float, ac: float, cpi: float|null, spi: float|null, eac: float|null, vc: float, vp: float, semaforo_costo: string, semaforo_plazo: string}
     */
    public function calcular(float $presupuesto, float $avancePlanificado, float $avanceReal, float $costoReal): array
    {
        $pv = $presupuesto * $avancePlanificado / 100;
        $ev = $presupuesto * $avanceReal / 100;

        $cpi = $costoReal > 0 ? $ev / $costoReal : null;
        $spi = $pv > 0 ? $ev / $pv : null;
        $eac = $cpi !== null && $cpi > 0 ? $presupuesto / $cpi : null;

        return [
            'pv' => round($pv, 2),
            'ev' => round($ev, 2),
            'ac' => round($costoReal, 2),
            'cpi' => $cpi === null ? null : round($cpi, 2),
            'spi' => $spi === null ? null : round($spi, 2),
            'eac' => $eac === null ? null : round($eac, 2),
            'vc' => round($ev - $costoReal, 2),
            'vp' => round($ev - $pv, 2),
            'semaforo_costo' => $this->semaforo($cpi),
            'semaforo_plazo' => $this->semaforo($spi),
        ];
    }

    /** Índice ≥ 1 verde, ≥ 0,9 ámbar, menor rojo; sin datos devuelve «sin-datos». */
    public function semaforo(?float $indice): string
    {
        return match (true) {
            $indice === null => 'sin-datos',
            $indice >= 1 => 'verde',
            $indice >= 0.9 => 'ambar',
            default => 'rojo',
        };
    }
}
