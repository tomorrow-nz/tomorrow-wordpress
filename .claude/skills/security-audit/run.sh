#!/bin/zsh
# Scheduled entry point (schedule.sh): brings the clone up to main, runs the weekly security audit unattended and emails the result.
set -euo pipefail
export PATH="$HOME/.local/bin:/usr/local/bin:/usr/bin:/bin"

repo="${0:A:h:h:h:h}"
skill="${0:A:h}"
source "$skill/bin/lib.zsh"

today=$(date +%F)
mode="${1:-}"
[[ "$mode" == (|dry-run) ]] || { echo "usage: run.sh [dry-run]" >&2; exit 2; }
[[ -n "$mode" ]] && export AUDIT_DRY_RUN=1
report="$state/reports/$today${mode:+-$mode}.md"
json="$state/reports/$today${mode:+-$mode}.json"

fallback_json() {
  jq -n --arg date "$today" --arg report "$report" --arg facts "$facts" '{
    date: $date,
    needs_you: [{
      title: "The audit agent produced no report, so nothing below was judged",
      detail: ["Its output is in \($report) on pi-5."],
      command: null
    }],
    checked: ($facts | split("\n") | map(select(length > 0) | {summary: .}))
  }'
}

send_report() {
  "$skill/bin/send-report" "$json" && return

  fallback_json > "$json.fallback"
  "$skill/bin/send-report" "$json.fallback"
}

mkdir -p "$state/reports"
touch "$state/ledger.md"
cd "$repo"
echo "--- $(date '+%Y-%m-%d %H:%M') security audit${mode:+ ($mode)}"

git pull --quiet --ff-only --tags origin main || echo "could not pull main, auditing $(git rev-parse --short HEAD)" >&2
facts=$("$skill/bin/check" 2>&1)
rm -f "$json" "$json.fallback"
[[ -n "$mode" ]] && cp "$state/ledger.md" "$state/ledger.md.before-dry-run"

claude -p "/security-audit

Today is $(date '+%A %-d %B %Y').

Write the JSON report to $json

$facts" \
  --allowedTools "Read" "Edit(~/.tmrw-audit/reports/**)" "Edit(~/.tmrw-audit/ledger.md)" "WebFetch" "WebSearch" \
  --model "${AUDIT_MODEL:-opus}" --max-turns 80 < /dev/null > "$report" || echo "claude exited $?" >&2

# A dry run's verdicts were never sent, so the next real run must still raise them.
[[ -n "$mode" ]] && mv "$state/ledger.md.before-dry-run" "$state/ledger.md"

cat "$report"
send_report || echo "Report email failed." >&2
