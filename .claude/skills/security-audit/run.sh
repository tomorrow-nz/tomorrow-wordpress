#!/bin/zsh
# Scheduled entry point (schedule.sh): brings the clone up to main, runs the weekly audit unattended on its own branch and emails the result.
set -euo pipefail
export PATH="$HOME/.local/bin:/usr/local/bin:/usr/bin:/bin"

repo="${0:A:h:h:h:h}"
skill="${0:A:h}"
source "$skill/bin/lib.zsh"

today=$(date +%F)
branch="audit/$today"
mode="${1:-}"
[[ "$mode" == (|dry-run) ]] || { echo "usage: run.sh [dry-run]" >&2; exit 2; }
[[ -n "$mode" ]] && export AUDIT_DRY_RUN=1
report="$state/reports/$today${mode:+-$mode}.md"
json="$state/reports/$today${mode:+-$mode}.json"

readonly -a read_tools=("Read" "WebFetch" "WebSearch" "Edit(~/.tmrw-audit/reports/**)" "Edit(~/.tmrw-audit/ledger.md)")
readonly -a fix_tools=("Edit(src/**)" "Edit(forms/**)" "Edit(tests/**)" "Edit(views/**)" "Bash(composer test)")
readonly changes='
  reduce (split("\n")[] | select(length > 0)) as $line ([];
    if $line | test("^(ok|warn|fail)  ") then . + [{status: ($line | split("  ")[0]), summary: ($line | sub("^[a-z]+  "; "")), detail: []}]
    elif length > 0 then .[-1].detail += [$line | sub("^ +"; "")]
    else . end)
'

fallback_json() {
  jq -n --arg date "$today" --arg report "$report" --arg facts "$facts" '{
    date: $date,
    needs_you: [{
      title: "The audit agent produced no report, so nothing below was judged",
      severity: "high",
      detail: ["Its output is in \($report) on pi-5."],
      command: null
    }],
    checked: ($facts | split("\n") | map(select(test("^(ok|warn|fail)  ")) | {summary: .}))
  }'
}

send_report() {
  local file

  for file in "$json" "$json.fallback"; do
    [[ -f "$file" ]] || fallback_json > "$file"
    jq --arg lines "$patched" ".changes = (\$lines | $changes)" "$file" > "$file.tmp" && mv "$file.tmp" "$file"
    "$skill/bin/send-report" "$file" && return
  done

  return 1
}

mkdir -p "$state/reports"
touch "$state/ledger.md"
cd "$repo"
echo "--- $(date '+%Y-%m-%d %H:%M') security audit${mode:+ ($mode)}"

git checkout -q -f main
git pull --quiet --ff-only --tags origin main || echo "could not pull main, auditing $(git rev-parse --short HEAD)" >&2
composer install --no-interaction --no-progress --quiet
facts=$("$skill/bin/check" 2>&1)
git checkout -q -B "$branch" main
patched=$("$skill/bin/bump" 2>&1)
rm -f "$json" "$json.fallback"
[[ -n "$mode" ]] && cp "$state/ledger.md" "$state/ledger.md.before-dry-run"

# The instructions go in the prompt itself: a headless run does not always load a skill named by its slash command.
claude -p "$(awk 'rules >= 2; /^---$/ { rules++ }' "$skill/SKILL.md")

---

Today is $(date '+%A %-d %B %Y'). You are on the branch $branch.

Write the JSON report to $json

$facts
$patched" \
  --allowedTools "${read_tools[@]}" "${fix_tools[@]}" \
  --model "${AUDIT_MODEL:-opus}" --max-turns 120 < /dev/null > "$report" || echo "claude exited $?" >&2

patched+=$'\n'$("$skill/bin/publish" "$branch" "$json" 2>&1)
git checkout -q -f main

# A dry run's verdicts were never sent, so the next real run must still raise them.
[[ -n "$mode" ]] && mv "$state/ledger.md.before-dry-run" "$state/ledger.md"

cat "$report"
send_report || echo "Report email failed." >&2
