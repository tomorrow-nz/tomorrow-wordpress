# Sourced by the audit scripts: where the audit keeps its state and secrets, the name it commits under, and the shared `ok|warn|fail  <check>: <summary>` line.
readonly state="$HOME/.tmrw-audit"
readonly secrets="$HOME/.config/tmrw-audit/env"
readonly -a as_audit=(-c user.name="Tomorrow audit" -c user.email="audit@tomorrowstudio.co.nz")

refuse() {
  echo "refused: $1" >&2
  exit 3
}

line() {
  printf '%s  %s: %s\n' "$1" "$2" "$3"
}

indent() {
  sed 's/^/      /'
}
