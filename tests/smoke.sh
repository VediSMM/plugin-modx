#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

docker compose -f "$ROOT/docker-compose.yml" config >/dev/null
bash "$ROOT/scripts/package.sh" --check >/dev/null
entries="$(zipinfo -1 "$ROOT/dist/vedismm-1.1.0-pl.transport.zip")"
case "$entries" in
  *"core/components/vedismm/src/Service/VediSMMGateway.php"*) ;;
  *) printf 'MODX smoke failed: archive misses gateway\n' >&2; exit 1 ;;
esac

printf 'MODX smoke checks passed.\n'
