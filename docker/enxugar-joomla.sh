#!/usr/bin/env bash
# Deixa em "Components" do admin do Joomla LOCAL só o Painel CICCS.
#
# Os outros componentes do menu (Banners, Contacts, News Feeds, Smart Search, Tags e Multilingual
# Associations) são extensões do core com locked=1: o Joomla não permite desinstalá-los, e apagar os arquivos
# quebraria a verificação de integridade e as atualizações do core. O caminho suportado é DESATIVAR o
# componente e tudo que depende dele (plugins e módulos): some do menu, não carrega código e as rotas
# deixam de responder (404). É reversível: bash docker/enxugar-joomla.sh --reverter
#
# Antes de alterar, grava um backup do banco em docker/backups/ (fora do git).
# Uso, na raiz do repositório: bash docker/enxugar-joomla.sh [--reverter]
set -euo pipefail

RAIZ="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSE=(docker compose -f "$RAIZ/docker/docker-compose.yml" --env-file "$RAIZ/docker/.env")
PREFIXO="ccd_"   # JOOMLA_DB_PREFIX do docker-compose.yml
DB_NAME="$(sed -n 's/^DB_NAME=//p' "$RAIZ/docker/.env")"
DB_USER="$(sed -n 's/^DB_USER=//p' "$RAIZ/docker/.env")"
DB_PASSWORD="$(sed -n 's/^DB_PASSWORD=//p' "$RAIZ/docker/.env")"

ESTADO=0
[ "${1:-}" = "--reverter" ] && ESTADO=1

# tipo|pasta|elemento (pasta vazia para componentes e módulos)
EXTENSOES=(
  # Componentes que saem de "Components"
  "component||com_banners"
  "component||com_contact"
  "component||com_newsfeeds"
  "component||com_finder"
  "component||com_tags"
  "component||com_associations"
  # Banners
  "module||mod_banners"
  "plugin|webservices|banners"
  # Contacts
  "plugin|content|contact"
  "plugin|editors-xtd|contact"
  "plugin|privacy|contact"
  "plugin|user|contactcreator"
  "plugin|webservices|contact"
  "plugin|finder|contacts"
  # News Feeds
  "plugin|webservices|newsfeeds"
  "plugin|finder|newsfeeds"
  # Smart Search
  "module||mod_finder"
  "plugin|content|finder"
  "plugin|extension|finder"
  "plugin|finder|categories"
  "plugin|finder|content"
  # Tags
  "module||mod_tags_popular"
  "module||mod_tags_similar"
  "plugin|behaviour|taggable"
  "plugin|finder|tags"
  "plugin|webservices|tags"
)

sql() {
  "${COMPOSE[@]}" exec -T -e MYSQL_PWD="$DB_PASSWORD" db mariadb -u"$DB_USER" "$DB_NAME" "$@"
}

mkdir -p "$RAIZ/docker/backups"
BACKUP="$RAIZ/docker/backups/joomla-$(date +%Y%m%d-%H%M%S).sql"
"${COMPOSE[@]}" exec -T -e MYSQL_PWD="$DB_PASSWORD" db mariadb-dump -u"$DB_USER" --single-transaction "$DB_NAME" > "$BACKUP"
echo "Backup do banco: docker/backups/$(basename "$BACKUP")"

CONDICOES=()
for item in "${EXTENSOES[@]}"; do
  IFS='|' read -r tipo pasta elemento <<< "$item"
  CONDICOES+=("(type = '$tipo' AND folder = '$pasta' AND element = '$elemento')")
done
ONDE="$(IFS=' OR '; echo "${CONDICOES[*]}" | sed 's/) (/) OR (/g')"

# Nunca toca no Painel CICCS nem em extensões protegidas do core
sql -e "UPDATE ${PREFIXO}extensions SET enabled = ${ESTADO}
        WHERE (${ONDE}) AND protected = 0 AND element <> 'com_ciccsdashboard';"

# O admin guarda o menu e a lista de componentes em cache
"${COMPOSE[@]}" exec -T -u www-data joomla php cli/joomla.php cache:clean > /dev/null

echo "Itens do menu Components ativos:"
sql -e "SELECT m.title AS item FROM ${PREFIXO}menu m JOIN ${PREFIXO}extensions e ON e.extension_id = m.component_id
        WHERE m.client_id = 1 AND m.menutype = 'main' AND m.parent_id = 1 AND m.published = 1 AND e.enabled = 1;"
