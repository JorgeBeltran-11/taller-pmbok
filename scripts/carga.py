#!/usr/bin/env python3
"""Prueba de carga corta para el pipeline: inicia sesión y recorre las páginas del sitio.

Uso: carga.py URL_BASE SEGUNDOS HILOS ARCHIVO_JSON
Solo usa la biblioteca estándar. Siempre termina con código 0; los resultados quedan en el JSON.
"""
import http.cookiejar
import json
import re
import statistics
import sys
import threading
import time
import urllib.error
import urllib.parse
import urllib.request

BASE = sys.argv[1].rstrip("/")
DURACION = int(sys.argv[2])
HILOS = int(sys.argv[3])
SALIDA = sys.argv[4]

CORREO = "superadmin@pmbok.test"
CLAVE = "Pmbok2026!"
RUTAS = ["/panel", "/proyectos", "/cmi", "/estado", "/solicitudes", "/auditoria", "/cmi/exportar"]

candado = threading.Lock()
latencias = []
estados = {}
fallos_de_sesion = 0


def abrir(opener, ruta, datos=None):
    inicio = time.perf_counter()
    codigo = 0
    try:
        solicitud = urllib.request.Request(BASE + ruta, data=datos)
        with opener.open(solicitud, timeout=20) as respuesta:
            respuesta.read()
            codigo = respuesta.status
    except urllib.error.HTTPError as error:
        codigo = error.code
    except Exception:
        codigo = 599
    return codigo, time.perf_counter() - inicio


def iniciar_sesion(opener):
    try:
        with opener.open(BASE + "/ingresar", timeout=20) as respuesta:
            html = respuesta.read().decode("utf-8", "replace")
        token = re.search(r'name="_token"\s+value="([^"]+)"', html)
        if not token:
            return False
        cuerpo = urllib.parse.urlencode({"_token": token.group(1), "email": CORREO, "password": CLAVE}).encode()
        with opener.open(urllib.request.Request(BASE + "/ingresar", data=cuerpo), timeout=20) as respuesta:
            return "/ingresar" not in respuesta.geturl()
    except Exception:
        return False


def trabajar(limite):
    global fallos_de_sesion
    opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    autenticado = iniciar_sesion(opener)
    if not autenticado:
        with candado:
            fallos_de_sesion += 1
    rutas = RUTAS if autenticado else ["/estado", "/ingresar"]
    i = 0
    while time.time() < limite:
        codigo, duracion = abrir(opener, rutas[i % len(rutas)])
        i += 1
        with candado:
            latencias.append(duracion)
            estados[codigo] = estados.get(codigo, 0) + 1


def main():
    inicio = time.time()
    limite = inicio + DURACION
    hilos = [threading.Thread(target=trabajar, args=(limite,)) for _ in range(HILOS)]
    for h in hilos:
        h.start()
    for h in hilos:
        h.join()
    transcurrido = max(time.time() - inicio, 0.001)

    total = len(latencias)
    errores = sum(n for codigo, n in estados.items() if codigo >= 500)
    ordenadas = sorted(latencias)
    p95 = ordenadas[int(0.95 * (len(ordenadas) - 1))] if ordenadas else None
    resultado = {
        "inicio": inicio,
        "fin": time.time(),
        "duracion_s": round(transcurrido, 1),
        "hilos": HILOS,
        "total": total,
        "errores_5xx": errores,
        "estados": {str(k): v for k, v in sorted(estados.items())},
        "rps": round(total / transcurrido, 2),
        "latencia_media_ms": round(statistics.mean(latencias) * 1000, 1) if latencias else None,
        "latencia_p95_ms": round(p95 * 1000, 1) if p95 is not None else None,
        "sesiones_fallidas": fallos_de_sesion,
    }
    with open(SALIDA, "w", encoding="utf-8") as archivo:
        json.dump(resultado, archivo, indent=2)
    print(json.dumps(resultado, indent=2))


main()
