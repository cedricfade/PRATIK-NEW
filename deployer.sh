#!/usr/bin/env bash
# Mise à jour du site sur le serveur, après un push sur GitHub :
#   cd ~/pratik-new && ./deployer.sh
#
# Si la commande « php » du serveur n'est pas la bonne version (8.3 ou plus), indiquer la bonne :
#   PHP=/opt/cpanel/ea-php83/root/usr/bin/php ./deployer.sh
# Si Composer n'est pas installé en commande globale :
#   COMPOSER="php composer.phar" ./deployer.sh
set -euo pipefail
cd "$(dirname "$0")"

PHP="${PHP:-php}"
COMPOSER="${COMPOSER:-composer}"

# Page « maintenance » pendant la mise à jour ; le site revient même si une étape échoue.
"$PHP" artisan down --retry=15 || true
trap '"$PHP" artisan up' EXIT

git pull --ff-only
$COMPOSER install --no-dev --optimize-autoloader --no-interaction
"$PHP" artisan migrate --force
"$PHP" artisan optimize:clear
"$PHP" artisan optimize

echo "Site à jour : $(git log -1 --format='%h %s')"
