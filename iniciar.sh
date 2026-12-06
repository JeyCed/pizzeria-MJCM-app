#!/usr/bin/env bash
# Arranca la pizzería en modo local.
#   ./iniciar.sh          → solo desde esta computadora  (http://localhost:8000)
#   ./iniciar.sh --red    → también desde otros equipos de tu red (tableta de cocina)
cd "$(dirname "${BASH_SOURCE[0]}")" || exit 1

HOST=127.0.0.1
[ "${1:-}" = "--red" ] && HOST=0.0.0.0

echo "Pizzería lista en http://localhost:8000   (Ctrl+C para detener)"
[ "$HOST" = "0.0.0.0" ] && echo "Desde otro equipo usa: http://$(hostname -I 2>/dev/null | awk '{print $1}'):8000"

# Varios "workers": la pantalla de cocina consulta al servidor cada 4 s y con uno solo se encola.
PHP_CLI_SERVER_WORKERS=4 exec php artisan serve --host="$HOST" --port=8000
