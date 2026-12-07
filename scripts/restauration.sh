#!/usr/bin/env bash
set -euo pipefail

# Git Bash ne doit pas convertir les chemins internes aux conteneurs en chemins Windows.
case "$(uname -s)" in
  MINGW*|MSYS*) export MSYS_NO_PATHCONV=1 ;;
esac

cd "$(dirname "$0")/.."

if [[ ! -f .env ]]; then
  echo "Créez .env à partir de .env.example et renseignez ses variables." >&2
  exit 1
fi

date_sauvegarde="${1:-}"
if [[ -z "$date_sauvegarde" ]]; then
  dernier_sql="$(find sauvegardes -maxdepth 1 -type f -name 'base-????-??-??.sql' | sort | tail -n 1)"
  date_sauvegarde="${dernier_sql##*/base-}"
  date_sauvegarde="${date_sauvegarde%.sql}"
fi
if [[ ! "$date_sauvegarde" =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}$ ]]; then
  echo "Usage : $0 [AAAA-MM-JJ] (fichiers base-DATE.sql et medias-DATE.tar.gz)" >&2
  exit 2
fi

sql="sauvegardes/base-${date_sauvegarde}.sql"
medias="sauvegardes/medias-${date_sauvegarde}.tar.gz"
if [[ ! -s "$sql" || ! -s "$medias" ]]; then
  echo "Sauvegarde incomplète : $sql et $medias sont nécessaires." >&2
  exit 2
fi
tar -tzf "$medias" | grep -E '^uploads(/|$)' >/dev/null || {
  echo "L'archive média ne contient pas uploads/." >&2
  exit 2
}

docker compose up -d mariadb wordpress
for tentative in {1..30}; do
  if docker compose run --rm -T cli wp core version >/dev/null 2>&1; then
    break
  fi
  if (( tentative == 30 )); then
    echo "WordPress n'est pas prêt après 60 secondes." >&2
    exit 1
  fi
  sleep 2
done

# La base locale est remplacée par la sauvegarde demandée.
docker compose run --rm -T cli wp db reset --yes
docker compose run --rm -T cli wp db import "/sauvegardes/base-${date_sauvegarde}.sql"

old_url="$(docker compose run --rm -T cli wp option get home | tr -d '\r')"
new_url="http://localhost:${WP_PORT:-8080}"
if [[ "$old_url" != "$new_url" ]]; then
  docker compose run --rm -T cli wp search-replace "$old_url" "$new_url" --all-tables --precise --skip-columns=guid
fi
docker compose run --rm -T cli wp option update home "$new_url"
docker compose run --rm -T cli wp option update siteurl "$new_url"

docker compose run --rm -T cli wp plugin install woocommerce --activate
docker compose run --rm -T --entrypoint tar cli -xzf "/sauvegardes/medias-${date_sauvegarde}.tar.gz" -C /var/www/html/wp-content

shopt -s nullglob
themes=(theme/*.zip)
if [[ -f theme/cave-de-ben/style.css ]]; then
  docker compose run --rm -T --entrypoint sh cli -c \
    'mkdir -p /var/www/html/wp-content/themes/cave-de-ben && cp -R /theme/cave-de-ben/. /var/www/html/wp-content/themes/cave-de-ben/'
  docker compose run --rm -T cli wp theme activate cave-de-ben
elif (( ${#themes[@]} > 0 )); then
  docker compose run --rm -T cli wp theme install "/${themes[0]}" --activate
fi
docker compose run --rm -T cli wp rewrite flush
echo "Boutique restaurée sur $new_url"
