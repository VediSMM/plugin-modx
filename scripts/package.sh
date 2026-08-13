#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_DIR="$(mktemp -d "${TMPDIR:-/tmp}/vedismm-modx-package.XXXXXX")"
DIST_DIR="$ROOT/dist"
ZIPBALL="$DIST_DIR/vedismm-1.0.0-pl.transport.zip"
trap 'rm -rf "$BUILD_DIR"' EXIT

required_files=(
  "_build/build.transport.php"
  "core/components/vedismm/processors/submit.php"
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

command -v zip >/dev/null 2>&1 || fail "zip command is required"

for file in "${required_files[@]}"; do
  [[ -f "$ROOT/$file" ]] || fail "missing $file"
done

grep -q 'MODX Extras' "$ROOT/docs/en/guide.md" || fail "English guide misses marketplace link"
grep -q 'VediSMM account' "$ROOT/marketplace/en/listing.md" || fail "listing misses external account disclosure"
grep -q "'vedismm.api_token' => ''" "$ROOT/_build/build.transport.php" || fail "token setting must be empty in build metadata"

mkdir -p "$BUILD_DIR" "$DIST_DIR"
rm -f "$ZIPBALL"
cp -R "$ROOT/_build" "$ROOT/core" "$ROOT/assets" "$ROOT/composer.json" "$BUILD_DIR/"

(
  cd "$BUILD_DIR"
  zip -qr "$ZIPBALL" _build core assets composer.json
)

entries="$(zipinfo -1 "$ZIPBALL")"
[[ "$entries" == *"_build/build.transport.php"* ]] || fail "archive misses build script"
[[ "$entries" == *"core/components/vedismm/processors/submit.php"* ]] || fail "archive misses processor"
[[ "$entries" == *"assets/components/vedismm/connector.php"* ]] || fail "archive misses native connector"
[[ "$entries" != *"tests/"* ]] || fail "archive contains tests"
[[ "$entries" != *"dist/"* ]] || fail "archive contains dist"

printf 'Built %s\n' "$ZIPBALL"
