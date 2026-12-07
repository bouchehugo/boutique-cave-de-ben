#!/usr/bin/env bash
# Sauvegarde de la boutique : la base (produits, commandes, réglages, pages) et les médias.
#
# Usage, depuis le dossier du site WordPress (celui qui contient wp-config.php) :
#   bash /chemin/vers/le/depot/scripts/sauvegarde.sh
# Variables possibles :
#   WP_PATH   dossier du site (par défaut : le dossier courant)
#   DEST      dossier des sauvegardes (par défaut : sauvegardes/ du dépôt)
#   MASQUER   1 (par défaut) = clés Stripe et mots de passe retirés du .sql, pour pouvoir le mettre dans Git
#             0 = export complet, pour une vraie sauvegarde stockée hors du dépôt
set -euo pipefail

DEPOT="$(cd "$(dirname "$0")/.." && pwd)"
SITE="${WP_PATH:-$(pwd)}"
DEST="${DEST:-$DEPOT/sauvegardes}"
MASQUER="${MASQUER:-1}"
DATE="$(date +%F)"

mkdir -p "$DEST"

# Sous Windows (Git Bash + Local), wp-cli tourne avec le PHP Windows : il lui faut des chemins Windows
chemin() {
  if command -v cygpath >/dev/null 2>&1; then cygpath -w "$1"; else echo "$1"; fi
}

# Sous Windows avec Local, le wp.bat fourni casse sur les chemins avec espaces :
# on appelle directement le wp-cli.phar de Local avec le PHP du shell du site
if command -v cygpath >/dev/null 2>&1 && [ -n "${LOCALAPPDATA:-}" ]; then
  PHAR="$(cygpath -u "$LOCALAPPDATA")/Programs/Local/resources/extraResources/bin/wp-cli/wp-cli.phar"
  if [ -f "$PHAR" ]; then
    PHAR_WIN="$(cygpath -w "$PHAR")"
    wp() { php "$PHAR_WIN" "$@"; }
  fi
fi

if [ ! -f "$SITE/wp-config.php" ]; then
  echo "Pas de wp-config.php dans $SITE : lancez le script depuis le dossier du site ou définissez WP_PATH." >&2
  exit 1
fi

SQL="$(chemin "$DEST/base-$DATE.sql")"

if [ "$MASQUER" = "0" ]; then
  # la base complète : produits, commandes, réglages, pages
  wp db export "$SQL" --path="$(chemin "$SITE")"
else
  # même export, mais les clés Stripe et les empreintes de mots de passe sont remplacées dans le fichier
  # (la base du site n'est pas modifiée ; search-replace garde les données sérialisées valides)
  # (clés d'API, secret du webhook, et « client_secret » des paiements de test enregistrés dans les commandes)
  wp search-replace '(sk|rk|pk|rt|cs)_(test|live)_[A-Za-z0-9_]+|whsec_[A-Za-z0-9]+|(pi|seti)_[A-Za-z0-9]+_secret_[A-Za-z0-9]+' 'CLE_RETIREE' \
    --regex --all-tables-with-prefix --export="$SQL" --path="$(chemin "$SITE")" --quiet
  # empreintes des mots de passe : remplacées directement dans le fichier exporté (colonne user_pass, non sérialisée)
  sed -i -E 's/\$(wp\$2y|P)\$[./A-Za-z0-9$]{20,}/MOT_DE_PASSE_RETIRE/g' "$DEST/base-$DATE.sql"
fi

# les médias : images des produits, logo
tar -czf "$DEST/medias-$DATE.tar.gz" -C "$SITE/wp-content" uploads

echo "Sauvegarde terminée :"
ls -lh "$DEST/base-$DATE.sql" "$DEST/medias-$DATE.tar.gz"
