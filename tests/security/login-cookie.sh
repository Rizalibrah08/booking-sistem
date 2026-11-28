#!/usr/bin/env bash
# Login ke instance uji dan cetak nilai header Cookie (untuk ZAP_COOKIE).
# Pemakaian: ./login-cookie.sh http://127.0.0.1:8124 rizal@mbs.sch.id password
set -euo pipefail
BASE="${1:-http://127.0.0.1:8124}"; EMAIL="${2:-rizal@mbs.sch.id}"; PASS="${3:-password}"
JAR="$(mktemp)"; trap 'rm -f "$JAR"' EXIT
TOKEN=$(curl -s -c "$JAR" -b "$JAR" "$BASE/login" | grep -o 'name="_token" value="[^"]*"' | sed 's/.*value="//;s/"$//')
CODE=$(curl -s -o /dev/null -w '%{http_code}' -c "$JAR" -b "$JAR" \
  --data-urlencode "_token=$TOKEN" --data-urlencode "email=$EMAIL" --data-urlencode "password=$PASS" "$BASE/login")
[ "$CODE" = "302" ] || { echo "login gagal (HTTP $CODE)" >&2; exit 1; }
awk '!/^#/ || /^#HttpOnly_/ { sub(/^#HttpOnly_/, ""); if (NF>=7) printf "%s%s=%s", (n++?"; ":""), $6, $7 } END { print "" }' "$JAR"
