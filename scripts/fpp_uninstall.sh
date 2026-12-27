#!/bin/bash
set -Eeuo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
NAME=fpp-kioskmanager-display
CONF="/etc/apache2/conf-available/$NAME.conf"
if (( EUID == 0 )); then SUDO=(); else SUDO=(sudo); fi
if ! "${SUDO[@]}" test -e "$CONF"; then exit 0; fi
if ! "${SUDO[@]}" cmp -s "$HERE/apache-kioskmanager.conf" "$CONF"; then
    echo "ERROR: $CONF was customized. Remove it manually if appropriate." >&2
    exit 1
fi
was_enabled=0
"${SUDO[@]}" test -L "/etc/apache2/conf-enabled/$NAME.conf" && was_enabled=1
"${SUDO[@]}" a2disconf "$NAME"
if ! "${SUDO[@]}" apache2ctl configtest || ! "${SUDO[@]}" systemctl reload apache2; then
    if (( was_enabled )); then "${SUDO[@]}" a2enconf "$NAME"; fi
    "${SUDO[@]}" apache2ctl configtest && "${SUDO[@]}" systemctl reload apache2
    exit 1
fi
"${SUDO[@]}" rm -f "$CONF"
echo "Apache exception removed. Kiosk settings and fallback files retained."
