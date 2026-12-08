#!/usr/bin/env python3
"""Consulta Prometheus tras la prueba de carga y genera el resumen para el comentario del PR.

Uso: resumen_prometheus.py URL_PROMETHEUS CARGA_JSON DIRECTORIO_SALIDA
Escribe monitoreo.json, panel-grafana.svg y, si existe GITHUB_OUTPUT, las variables del resumen.
"""
import json
import os
import sys
import urllib.parse
import urllib.request

PROM = sys.argv[1].rstrip("/")
CARGA = json.load(open(sys.argv[2], encoding="utf-8"))
SALIDA = sys.argv[3]
os.makedirs(SALIDA, exist_ok=True)

VENTANA = "3m"


def consulta(expresion):
    url = PROM + "/api/v1/query?" + urllib.parse.urlencode({"query": expresion})
    try:
        with urllib.request.urlopen(url, timeout=20) as r:
            resultado = json.load(r)["data"]["result"]
        return float(resultado[0]["value"][1]) if resultado else None
    except Exception:
        return None


def rango(expresion, inicio, fin):
    url = PROM + "/api/v1/query_range?" + urllib.parse.urlencode({"query": expresion, "start": inicio, "end": fin, "step": 2})
    try:
        with urllib.request.urlopen(url, timeout=20) as r:
            resultado = json.load(r)["data"]["result"]
        return [(float(t), float(v)) for t, v in resultado[0]["values"] if v != "NaN"] if resultado else []
    except Exception:
        return []


def valido(x):
    return x is not None and x == x


p95 = consulta(f"histogram_quantile(0.95, sum by (le) (increase(pmbok_http_request_duration_seconds_bucket[{VENTANA}])))")
total = consulta(f"sum(increase(pmbok_http_requests_total[{VENTANA}]))")
errores = consulta(f"sum(increase(pmbok_http_errors_total[{VENTANA}]))")
memoria = consulta(f"max_over_time(pmbok_memory_peak_bytes[{VENTANA}])")
alertas = consulta('count(ALERTS{alertstate="firing"})') or 0

origen = "Prometheus"
p95_ms = round(p95 * 1000, 1) if valido(p95) else None
if p95_ms is None:
    p95_ms = CARGA.get("latencia_p95_ms")
    origen = "cliente de carga (Prometheus sin datos de latencia)"
total_peticiones = total if valido(total) and total > 0 else CARGA["total"]
total_errores = errores if valido(errores) else CARGA["errores_5xx"]
tasa_errores = round(100 * total_errores / total_peticiones, 2) if total_peticiones else 0.0
rps = round(total_peticiones / max(CARGA["duracion_s"], 1), 2)
memoria_mb = round(memoria / 1024 / 1024, 1) if valido(memoria) else None

resumen = {
    "origen_latencia": origen,
    "latencia_p95_ms": p95_ms,
    "peticiones": int(total_peticiones),
    "errores_5xx": int(total_errores),
    "tasa_errores_pct": tasa_errores,
    "peticiones_por_segundo": rps,
    "memoria_pico_mb": memoria_mb,
    "alertas_activas": int(alertas),
    "duracion_s": CARGA["duracion_s"],
    "hilos": CARGA["hilos"],
    "estados_http": CARGA["estados"],
}
with open(os.path.join(SALIDA, "monitoreo.json"), "w", encoding="utf-8") as f:
    json.dump(resumen, f, indent=2, ensure_ascii=False)


def grafica(titulo, serie, x, y, ancho, alto, unidad):
    partes = [f'<rect x="{x}" y="{y}" width="{ancho}" height="{alto}" fill="#ffffff" stroke="#cbd5e1"/>',
              f'<text x="{x + 10}" y="{y + 20}" font-size="13" font-weight="bold" fill="#0f172a">{titulo}</text>']
    if len(serie) >= 2:
        t0, t1 = serie[0][0], serie[-1][0]
        vmax = max(v for _, v in serie) or 1.0
        puntos = " ".join(
            f"{x + 10 + (t - t0) / max(t1 - t0, 1) * (ancho - 20):.1f},{y + alto - 15 - v / vmax * (alto - 55):.1f}" for t, v in serie
        )
        partes.append(f'<polyline fill="none" stroke="#1d4ed8" stroke-width="2" points="{puntos}"/>')
        partes.append(f'<text x="{x + ancho - 10}" y="{y + 20}" font-size="11" text-anchor="end" fill="#475569">máx. {vmax:.2f} {unidad}</text>')
    else:
        partes.append(f'<text x="{x + 10}" y="{y + alto / 2}" font-size="12" fill="#475569">Sin datos</text>')
    return "\n".join(partes)


inicio, fin = CARGA["inicio"] - 4, CARGA["fin"] + 6
rps_serie = rango("sum(rate(pmbok_http_requests_total[6s]))", inicio, fin)
p95_serie = rango("histogram_quantile(0.95, sum by (le) (rate(pmbok_http_request_duration_seconds_bucket[10s]))) * 1000", inicio, fin)
tarjetas = [
    ("Latencia p95", f"{p95_ms} ms" if p95_ms is not None else "N/D"),
    ("Errores 5xx", f"{tasa_errores} %"),
    ("Peticiones/s", f"{rps}"),
    ("Memoria pico", f"{memoria_mb} MB" if memoria_mb is not None else "N/D"),
]
svg = ['<svg xmlns="http://www.w3.org/2000/svg" width="900" height="420" font-family="system-ui,Segoe UI,sans-serif">',
       '<rect width="900" height="420" fill="#f1f5f9"/>',
       '<text x="20" y="28" font-size="16" font-weight="bold" fill="#1e3a8a">Panel de monitoreo del PR (prueba de carga)</text>']
for i, (nombre, valor) in enumerate(tarjetas):
    x = 20 + i * 218
    svg.append(f'<rect x="{x}" y="45" width="205" height="70" fill="#ffffff" stroke="#cbd5e1"/>')
    svg.append(f'<text x="{x + 12}" y="68" font-size="12" fill="#475569">{nombre}</text>')
    svg.append(f'<text x="{x + 12}" y="100" font-size="24" font-weight="bold" fill="#1e3a8a">{valor}</text>')
svg.append(grafica("Peticiones por segundo", rps_serie, 20, 130, 430, 270, "req/s"))
svg.append(grafica("Latencia p95", p95_serie, 470, 130, 410, 270, "ms"))
svg.append("</svg>")
with open(os.path.join(SALIDA, "panel-grafana.svg"), "w", encoding="utf-8") as f:
    f.write("\n".join(svg))

salida = os.environ.get("GITHUB_OUTPUT")
if salida:
    with open(salida, "a", encoding="utf-8") as f:
        f.write(f"p95_ms={p95_ms if p95_ms is not None else 'N/D'}\n")
        f.write(f"tasa_errores={tasa_errores}\n")
        f.write(f"rps={rps}\n")
        f.write(f"memoria_mb={memoria_mb if memoria_mb is not None else 'N/D'}\n")
        f.write(f"peticiones={int(total_peticiones)}\n")
        f.write(f"alertas={int(alertas)}\n")

print(json.dumps(resumen, indent=2, ensure_ascii=False))
