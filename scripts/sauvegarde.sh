#!/usr/bin/env bash
# Sauvegarde de la boutique : la base (produits, commandes, réglages, pages) et les médias.
#
# Usage, depuis le dossier du site WordPress (celui qui contient wp-config.php) :
#   bash /chemin/vers/le/depot/scripts/sauvegarde.sh
# Variables possibles :
#   WP_PATH  dossier du site (par défaut : le dossier courant)
#   DEST     dossier des sauvegardes (par défaut : sauvegardes/ du dépôt)
set -euo pipefail

DEPOT="$(cd "$(dirname "$0")/.." && pwd)"
SITE="${WP_PATH:-$(pwd)}"
DEST="${DEST:-$DEPOT/sauvegardes}"
DATE="$(date +%F)"

mkdir -p "$DEST"

# Sous Windows (Git Bash + Local), wp-cli tourne avec le PHP Windows : il lui faut des chemins Windows
chemin() {
  if command -v cygpath >/dev/null 2>&1; then cygpath -w "$1"; else echo "$1"; fi
}

if [ ! -f "$SITE/wp-config.php" ]; then
  echo "Pas de wp-config.php dans $SITE : lancez le script depuis le dossier du site ou définissez WP_PATH." >&2
  exit 1
fi

# la base : produits, commandes, réglages, pages
wp db export "$(chemin "$DEST/base-$DATE.sql")" --path="$(chemin "$SITE")"

# les médias : images des produits, logo
tar -czf "$DEST/medias-$DATE.tar.gz" -C "$SITE/wp-content" uploads

echo "Sauvegarde terminée :"
ls -lh "$DEST/base-$DATE.sql" "$DEST/medias-$DATE.tar.gz"
