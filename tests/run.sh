#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
docker=(env -u DOCKER_HOST -u DOCKER_CONTEXT -u DOCKER_TLS -u DOCKER_TLS_VERIFY -u DOCKER_CERT_PATH docker --host=unix:///var/run/docker.sock)
"${docker[@]}" run --rm --network container:amani-stock-db --mount "type=bind,src=$PWD,dst=/app,readonly" amani-stock-test sh -c 'find modules tests -name "*.php" -print0 | xargs -0 -n1 php -l && php tests/integration.php && php tests/views.php && php tests/permissions.php && php tests/purchases.php && php tests/purchases_views.php && php tests/purchases_permissions.php'
