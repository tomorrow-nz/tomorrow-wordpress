#!/usr/bin/env bash
# Which WordPress installs on the servers have the Tomorrow® WordPress plugin, and where each theme gets Timber. Read-only.
# Usage: survey.sh <host>…   Prints: server|site|php|plugin version|timber source
set -uo pipefail

hosts=("$@")

if [ ${#hosts[@]} -eq 0 ]; then
  echo "Usage: survey.sh <host>…" >&2
  exit 1
fi

read -r -d '' remote <<'EOF' || true
php=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null)
find /home -maxdepth 4 -name wp-config.php -not -path '*/wp-content/*' -not -path '*/backups/*' 2>/dev/null | while IFS= read -r config; do
  root=$(dirname "$config")
  [ -d "$root/wp-content/themes" ] || continue
  site=$(basename "$root"); [ "$site" = public ] && site=$(basename "$(dirname "$root")")
  main="$root/wp-content/plugins/tomorrow-wordpress/tomorrow-wordpress.php"
  version="-"
  [ -f "$main" ] && version=$(sed -n 's/^ \* Version: //p' "$main" | head -1)
  timber="none found"
  [ -d "$root/wp-content/plugins/timber-library" ] && timber="timber-library plugin"
  for theme in "$root"/wp-content/themes/*/; do
    case "$(basename "$theme")" in twenty*|ipsum) continue ;; esac
    if [ -f "$theme/composer.lock" ]; then
      locked=$(grep -A1 '"name": "timber/timber"' "$theme/composer.lock" | sed -n 's/.*"version": "\(.*\)".*/\1/p' | head -1)
      [ -n "$locked" ] && timber="composer $locked"
    fi
    grep -qs "needs the Tomorrow" "$theme/functions.php" && timber="the plugin"
  done
  echo "$site|$php|$version|$timber"
done
EOF

for host in "${hosts[@]}"; do
  (
    for login in "root@$host" "$host"; do
      if result=$(ssh -o BatchMode=yes -o ConnectTimeout=10 "$login" 'bash -s' <<< "$remote" 2>/dev/null); then
        [ -n "$result" ] && sed "s/^/$host|/" <<< "$result"
        exit 0
      fi
    done
    echo "$host|UNREACHABLE|||"
  ) &
done | sort

wait
