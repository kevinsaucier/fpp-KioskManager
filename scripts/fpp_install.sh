#!/bin/bash
set -Eeuo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
NAME=fpp-kioskmanager-display
CONF="/etc/apache2/conf-available/$NAME.conf"
ENABLED="/etc/apache2/conf-enabled/$NAME.conf"
LEGACY=fpp-kioskmanager
LEGACY_CONF="/etc/apache2/conf-available/$LEGACY.conf"
if (( EUID == 0 )); then SUDO=(); else SUDO=(sudo); fi
created=0
was_enabled=0
legacy_disabled=0
"${SUDO[@]}" test -L "$ENABLED" && was_enabled=1
if "${SUDO[@]}" test -e "$CONF"; then
    if ! "${SUDO[@]}" cmp -s "$HERE/apache-kioskmanager.conf" "$CONF"; then
        echo "ERROR: $CONF exists with different content; refusing to overwrite it." >&2
        exit 1
    fi
else
    "${SUDO[@]}" install -m 0644 "$HERE/apache-kioskmanager.conf" "$CONF"
    created=1
fi
rollback() {
    local rc=$?
    trap - ERR
    set +e
    if (( ! was_enabled )); then "${SUDO[@]}" a2disconf "$NAME"; fi
    if (( created )); then "${SUDO[@]}" rm -f "$CONF"; fi
    if (( legacy_disabled )); then "${SUDO[@]}" a2enconf "$LEGACY"; fi
    "${SUDO[@]}" apache2ctl configtest && "${SUDO[@]}" systemctl reload apache2
    echo "Apache configuration installation failed; attempted rollback." >&2
    exit "$rc"
}
trap rollback ERR
"${SUDO[@]}" a2enconf "$NAME"
# Disable only the known development iframe exception, not an unrelated
# administrator customization. Retain the original file for rollback/review.
if "${SUDO[@]}" test -L "/etc/apache2/conf-enabled/$LEGACY.conf"; then
    if diff -q <("${SUDO[@]}" cat "$LEGACY_CONF") <(cat <<'OLD'
# Kiosk Manager for FPP
# Development iframe compatibility test.

<LocationMatch "^/plugin\.php$">
    <If "%{QUERY_STRING} == 'plugin=fpp-KioskManager&page=iframe-test.php&nopage=1'">
        Header onsuccess unset Content-Security-Policy
    </If>
</LocationMatch>
OLD
    ); then
        "${SUDO[@]}" a2disconf "$LEGACY"
        legacy_disabled=1
    else
        echo "NOTE: Existing development Apache exception left unchanged; inspect $LEGACY_CONF."
    fi
fi
"${SUDO[@]}" apache2ctl configtest
"${SUDO[@]}" systemctl reload apache2
trap - ERR
echo "Kiosk Manager Apache configuration installed."
