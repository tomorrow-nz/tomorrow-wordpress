#!/usr/bin/env bash
# Usage, as root on the server: cutover.sh [--dry-run] <site user> <WordPress root> <theme folder> [<vendor folder the theme keeps>]
# Pulls the migrated theme, swaps its vendor and reloads the site's own PHP-FPM, as one step behind a maintenance file.
set -euo pipefail

dry=no
[ "${1:-}" = "--dry-run" ] && { dry=yes; shift; }

user=$1; root=$2; theme=$3; kept=${4:-}
home=$(getent passwd "$user" | cut -d: -f6)
domain=$(basename "$(dirname "$root")")
as() { sudo -u "$user" -H "$@" < /dev/null; }

config=/etc/nginx/sites-available/$domain
include=$(grep -oE 'forge-conf/[^/;*[:space:]]+' "$config" | head -1 || true)
service=$(grep -rhso 'php[0-9.]*-fpm' "$config" ${include:+/etc/nginx/$include} | sort -u || true)
[ "$(printf '%s\n' "$service" | grep -c .)" = "1" ] || { echo "cannot tell which PHP-FPM serves $domain: '$service'"; exit 1; }

branch=$(as git -C "$theme" rev-parse --abbrev-ref HEAD)
as git -C "$theme" fetch -q origin
incoming=$(as git -C "$theme" diff --name-only HEAD "origin/$branch")
[ -n "$incoming" ] || { echo "nothing to pull on $branch"; exit 1; }
as git -C "$theme" merge-base --is-ancestor HEAD "origin/$branch" || { echo "the checkout has commits origin/$branch lacks"; exit 1; }
clash=$(comm -12 <(printf '%s\n' "$incoming" | sort) <(as git -C "$theme" status --porcelain | cut -c4- | sort))
[ -z "$clash" ] || { echo "uncommitted files the pull would touch: $clash"; exit 1; }
(cd "$root" && as wp plugin is-active tomorrow-wordpress 2> /dev/null) || { echo "the Tomorrow plugin is not active: stop"; exit 1; }

echo "site $domain | reloads $service | branch $branch | pulls: $(printf '%s' "$incoming" | tr '\n' ' ')"
echo "theme vendor after: ${kept:-removed}"
[ "$dry" = "no" ] || exit 0

stage=""
if [ -n "$kept" ]; then
  stage=$(as mktemp -d -p "$home")
  as sh -c "git -C '$theme' show 'origin/$branch:composer.json' > '$stage/composer.json' && git -C '$theme' show 'origin/$branch:composer.lock' > '$stage/composer.lock'"
  as composer install --no-dev --no-interaction --no-progress --working-dir="$stage" 2>&1 | tail -1
  [ -f "$stage/vendor/autoload.php" ] && [ -d "$stage/vendor/$kept" ] || { echo "staged vendor is incomplete"; exit 1; }
fi

old="$home/$(basename "$theme")-vendor-before-cutover"
[ ! -e "$old" ] || { echo "$old is in the way"; exit 1; }
trap 'echo "FAILED mid cut-over: $root/.maintenance may still be there and the site answering 503. Fix or roll back, then remove it."' ERR

started=$(date +%s.%N)
as sh -c "printf '<?php \$upgrading = %s;' \"\$(date +%s)\" > '$root/.maintenance'"
as git -C "$theme" pull -q --ff-only
[ ! -d "$theme/vendor" ] || as mv "$theme/vendor" "$old"
[ -z "$stage" ] || as mv "$stage/vendor" "$theme/vendor"
service "$service" reload
as rm "$root/.maintenance"
finished=$(date +%s.%N)

[ -z "$stage" ] || as rm -rf "$stage"
echo "cut-over took $(echo "$finished - $started" | bc) seconds, now at $(as git -C "$theme" log --oneline -1)"
for attempt in 1 2 3 4 5; do
  answer=$(curl -s -o /dev/null -m 20 -w '%{http_code}' "https://$domain/")
  [ "$answer" != "200" ] || break
  sleep 2
done
echo "home page answers $answer"
echo "old vendor kept at $old: delete it once the site is verified"
