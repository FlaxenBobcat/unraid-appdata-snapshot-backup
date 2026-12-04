#!/bin/bash
# Builds archive/<package>.txz from src/ and writes its version and SHA256 into the .plg.
# Usage: ./build.sh [version]   (default: today's date, e.g. 2026.12.04)
set -euo pipefail
cd "$(dirname "$0")"
NAME="appdata.snapshot.backup"
VERSION="${1:-$(date +%Y.%m.%d)}"
PKG="$NAME-$VERSION-x86_64-1"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

cp -a src/. "$STAGE/"
find "$STAGE" -type d -exec chmod 755 {} +
find "$STAGE" -type f -exec chmod 644 {} +
chmod 755 "$STAGE/usr/local/emhttp/plugins/$NAME/scripts/asb"
echo "$VERSION" > "$STAGE/usr/local/emhttp/plugins/$NAME/version"

mkdir -p archive
rm -f "archive/$NAME"-*.txz
(cd "$STAGE" && chown -R root:root . && makepkg -l y -c n "$OLDPWD/archive/$PKG.txz" >/dev/null)

SHA="$(sha256sum "archive/$PKG.txz" | cut -d" " -f1)"
sed -i -E "s|(<!ENTITY version +\")[^\"]*|\1$VERSION|; s|(<!ENTITY sha256 +\")[^\"]*|\1$SHA|" "$NAME.plg"
echo "Built archive/$PKG.txz  sha256=$SHA"
