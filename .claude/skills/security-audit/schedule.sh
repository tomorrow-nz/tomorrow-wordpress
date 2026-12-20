#!/bin/zsh
# Installs (or with "remove", uninstalls) the systemd user timer that runs the security audit on Mondays at 07:00.
set -e
source "${0:A:h}/bin/lib.zsh"

readonly runner="${0:A:h}/run.sh"
readonly label="nz.tmrw.wordpress-audit"
readonly units="$HOME/.config/systemd/user"
readonly log="$state/audit.log"

systemctl --user disable --now "$label.timer" 2>/dev/null || true

if [ "${1:-}" = "remove" ]; then
  rm -f "$units/$label.service" "$units/$label.timer"
  systemctl --user daemon-reload
  echo "Removed $label"
  exit 0
fi

mkdir -p "$units" "$state"
cat > "$units/$label.service" <<UNIT
[Unit]
Description=Tomorrow WordPress security audit
After=network-online.target

[Service]
Type=oneshot
ExecStart=$runner
TimeoutStartSec=1h
StandardOutput=append:$log
StandardError=append:$log
UNIT

cat > "$units/$label.timer" <<UNIT
[Unit]
Description=Tomorrow WordPress security audit, Mondays

[Timer]
OnCalendar=Mon *-*-* 07:00:00
Persistent=true

[Install]
WantedBy=timers.target
UNIT

systemctl --user daemon-reload
systemctl --user enable --now "$label.timer" >/dev/null
echo "Scheduled $label for Mondays at 07:00, logging to $log"
