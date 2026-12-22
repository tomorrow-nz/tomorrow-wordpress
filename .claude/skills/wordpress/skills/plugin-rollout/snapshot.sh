#!/usr/bin/env bash
# Usage: snapshot.sh take <url list file> <folder>
#        snapshot.sh compare <before folder> <after folder>
# SNAPSHOT_STRIP holds an extra perl expression for values that change on every load of this site.
set -uo pipefail

take() {
  local list=$1 folder=$2 url name code
  local empty=()
  mkdir -p "$folder"; : > "$folder/_status.txt"

  while IFS= read -r url; do
    [ -n "$url" ] || continue
    name=$(printf '%s' "$url" | sed -E 's#^https?://[^/]+##; s#[^A-Za-z0-9]+#_#g'); name=${name:-_root}
    code=$(curl -s -m 60 -o "$folder/$name.raw" -w '%{http_code}' "$url")
    case "$code" in 000|502|503|504) sleep 3; code=$(curl -s -m 60 -o "$folder/$name.raw" -w '%{http_code}' "$url") ;; esac
    [ "$code" != "200" ] || [ -s "$folder/$name.raw" ] || empty+=("$url")

    sed -E \
      -e 's/(nonce|_wpnonce|gform_ajax|state_[0-9]+|gform_unique_id)(["'"'"' :=]+(value=)?["'"'"']?)[A-Za-z0-9+\/=_-]+/\1\2X/g' \
      -e 's/gform_[a-z_]*[0-9a-f]{8,}/gform_X/g' \
      -e 's/[0-9a-f]{32,}/HASH/g' \
      -e 's/(ver|v)=[0-9a-zA-Z.]+/\1=X/g' \
      -e 's/"(ajax_)?nonce":"[^"]+"/"nonce":"X"/g' \
      "$folder/$name.raw" > "$folder/$name.html"
    perl -0pi -e "s/(gfield--type-honeypot.*?<label[^>]*>(?:<span[^>]*>)?)[^<]*(<)/\${1}X\${2}/g; s/value='[A-Za-z0-9+\\/=]{40,}'/value='B64'/g; s#<lastmod>[^<]*</lastmod>#<lastmod>X</lastmod>#g" "$folder/$name.html"
    [ -z "${SNAPSHOT_STRIP:-}" ] || perl -pi -e "$SNAPSHOT_STRIP" "$folder/$name.html"

    rm "$folder/$name.raw"
    echo "$code $url" >> "$folder/_status.txt"
  done < "$list"

  awk '{print $1}' "$folder/_status.txt" | sort | uniq -c | tr '\n' ' '; echo
  [ "${#empty[@]}" = "0" ] || echo "EMPTY BODY (a missing template answers 200 with nothing): ${empty[*]}"
}

compare() {
  local before=$1 after=$2 file name exact=0 reordered=0
  local changed=()

  for file in "$before"/*.html; do
    name=$(basename "$file")

    if cmp -s "$file" "$after/$name"; then
      exact=$((exact + 1))
    elif cmp -s <(sort "$file") <(sort "$after/$name"); then
      reordered=$((reordered + 1))
    else
      changed+=("$name")
    fi
  done

  echo "identical=$exact same-lines-different-order=$reordered changed=${#changed[@]} ${changed[*]:-}"
  diff "$before/_status.txt" "$after/_status.txt" > /dev/null && echo "status codes identical" || { echo "STATUS CODES CHANGED"; diff "$before/_status.txt" "$after/_status.txt"; }
}

case "${1:-}" in
  take) take "$2" "$3" ;;
  compare) compare "$2" "$3" ;;
  *) sed -n 2,4p "$0"; exit 1 ;;
esac
