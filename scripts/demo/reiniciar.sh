#!/usr/bin/env bash
# Reinicia los datos de demostracion del entorno gestordep-front (orden del 04/12/2026; ver scripts/demo/LEEME.md):
#   1. detiene el worker y el scheduler;
#   2. reconstruye la base con `make fresh` (BORRA todos los datos de gestordep-front);
#   3. crea las cuentas y los datos por la API, con el worker apagado (scripts/demo/datos-demo.php crear);
#   4. enciende el worker y el scheduler, que quedan encendidos;
#   5. espera a que la cola quede vacia, recalcula las alertas y comprueba los escenarios (datos-demo.php comprobar).
# El worker se enciende despues de crear los datos porque una alerta abierta conserva la causa con que se activo
# (DA-87): asi los trabajos de la cola corren con todos los datos y la causa de cada alerta es la final.
# Uso, desde la raiz del repositorio del front y con el entorno levantado: bash scripts/demo/reiniciar.sh
# Se niega a correr si el proyecto de Docker Compose no es gestordep-front: nunca toca el proyecto gestordep.
set -euo pipefail

# Git Bash convierte las rutas que empiezan con / en rutas de Windows; las de este guion son del contenedor.
export MSYS_NO_PATHCONV=1

raiz=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)
cd "$raiz"

proyecto=$(docker compose config 2> /dev/null | sed -n 's/^name: //p' | head -n 1)
if [ "$proyecto" != "gestordep-front" ]; then
    echo "Alto: este guion solo reinicia el entorno gestordep-front, y aqui el proyecto de Docker Compose es '${proyecto:-desconocido}'." >&2
    exit 1
fi
if ! docker compose ps --status running --services | grep -qx app; then
    echo "Alto: el contenedor app de gestordep-front no esta corriendo. Levanta el entorno con make levantar." >&2
    exit 1
fi

echo "1/5 Deteniendo el worker y el scheduler..."
docker compose stop worker scheduler

echo "2/5 Reconstruyendo la base de gestordep-front (make fresh)..."
make fresh

echo "3/5 Creando las cuentas y los datos por la API, con el worker apagado..."
docker compose exec -T app php /scripts/demo/datos-demo.php crear

echo "4/5 Encendiendo el worker y el scheduler..."
# Se recrean: no guardan estado, y un contenedor viejo puede apuntar a una red que ya no existe tras un `down`.
docker compose up -d --no-deps --force-recreate worker scheduler

echo "5/5 Recalculando las alertas y comprobando los escenarios..."
docker compose exec -T app php /scripts/demo/datos-demo.php comprobar
