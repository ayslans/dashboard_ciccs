    #!/usr/bin/env bash
# Gera o pacote e instala (ou atualiza) o com_ciccsdashboard no Joomla LOCAL do docker-compose.
# Uso, na raiz do repositório: bash docker/instalar.sh
set -euo pipefail

RAIZ="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSE=(docker compose -f "$RAIZ/docker/docker-compose.yml" --env-file "$RAIZ/docker/.env")
VERSAO="$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' "$RAIZ/packages/com_ciccsdashboard/ciccsdashboard.xml")"
PACOTE="com_ciccsdashboard-${VERSAO}.zip"

echo "Gerando dist/${PACOTE}..."
docker run --rm -v "$RAIZ":/app -w /app --entrypoint php joomla:6.1.4-php8.3-apache build/build.php

# O instalador remove o zip ao terminar: instala a partir de uma cópia dentro do container
"${COMPOSE[@]}" exec -T joomla sh -c "cp /dist/${PACOTE} /var/www/html/tmp/${PACOTE} && chown www-data /var/www/html/tmp/${PACOTE}"
"${COMPOSE[@]}" exec -T -u www-data joomla php cli/joomla.php extension:install --path="/var/www/html/tmp/${PACOTE}"
"${COMPOSE[@]}" exec -T joomla rm -f "/var/www/html/tmp/${PACOTE}"

echo "Painel: http://localhost:${JOOMLA_PORT:-8080}/administrator/index.php?option=com_ciccsdashboard"
