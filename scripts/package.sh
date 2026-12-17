#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_DIR="$(mktemp -d "${TMPDIR:-/tmp}/vedismm-modx-package.XXXXXX")"
DIST_DIR="$ROOT/dist"
ZIPBALL="$DIST_DIR/vedismm-1.3.0-pl.transport.zip"
trap 'rm -rf "$BUILD_DIR"' EXIT

required_files=(
  "_build/build.transport.php"
  "_build/register.php"
  "assets/components/vedismm/vedi.png"
  "vendor/autoload.php"
  "core/components/vedismm/processors/submit.class.php"
  "core/components/vedismm/elements/plugins/vedismm.plugin.php"
  "core/components/vedismm/lexicon/ru/default.inc.php"
  "assets/components/vedismm/connector.php"
  "assets/components/vedismm/js/mgr/vedismm.js"
  "docs/en/guide.md"
  "docs/ru/guide.md"
  "marketplace/en/listing.md"
  "marketplace/ru/listing.md"
  "docker-compose.yml"
  "tests/fake-api/router.php"
  "tests/smoke.sh"
  ".github/workflows/ci.yml"
)

fail() {
  printf 'package check failed: %s\n' "$1" >&2
  exit 1
}

command -v unzip >/dev/null 2>&1 || fail "unzip command is required"

for file in "${required_files[@]}"; do
  [[ -f "$ROOT/$file" ]] || fail "missing $file"
done

grep -q 'MODX Extras' "$ROOT/docs/en/guide.md" || fail "English guide misses marketplace link"
grep -q 'VediSMM account' "$ROOT/marketplace/en/listing.md" || fail "listing misses external account disclosure"

mkdir -p "$DIST_DIR"
php "$ROOT/_build/build.transport.php" "$BUILD_DIR"
archive="$BUILD_DIR/$(basename "$ZIPBALL")"
unzip -tq "$archive"
entries="$(zipinfo -1 "$archive")"
for file in /manifest.php /vedismm/processors/submit.class.php /vedismm/connector.php /vedismm/vedi.png .register.script; do
  [[ "$entries" == *"$file"* ]] || fail "archive misses $file"
done
[[ "$entries" != *"tests/"* ]] || fail "archive contains tests"
mv "$archive" "$ZIPBALL"
printf 'Built %s\n' "$ZIPBALL"
