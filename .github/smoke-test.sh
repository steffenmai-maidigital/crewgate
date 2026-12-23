#!/usr/bin/env bash
# Smoke-Test: Startet das Image im Demo-Modus und prüft, ob die Anmeldeseite antwortet
# und das Protokoll ohne Fehler bleibt.   Aufruf: .github/smoke-test.sh <image>
#
# Smoke test: starts the image in demo mode and checks that the sign-in page responds
# and the log stays free of errors.   Usage: .github/smoke-test.sh <image>
set -euo pipefail
image="${1:?Aufruf / usage: smoke-test.sh <image>}"
name="smoke-$$"
trap 'docker rm -f "$name" >/dev/null 2>&1 || true' EXIT

docker run -d --name "$name" -p 127.0.0.1::80 -e DEMO_MODE=true "$image" >/dev/null
port="$(docker port "$name" 80/tcp | head -n1 | sed 's/.*://')"

for _ in $(seq 1 60); do
    code="$(curl -s -o /tmp/smoke.html -w '%{http_code}' --max-time 5 "http://127.0.0.1:$port/login" || true)"
    [ "$code" = 200 ] && break
    sleep 2
done
if [ "${code:-}" != 200 ]; then
    echo "Anmeldeseite antwortet mit ${code:-nichts} / sign-in page responds with ${code:-nothing}"
    docker logs --tail 60 "$name"
    exit 1
fi
grep -q 'name="password"' /tmp/smoke.html || { echo "Anmeldeformular fehlt / sign-in form missing"; exit 1; }

errors="$(docker exec "$name" sh -c 'cat storage/logs/*.log 2>/dev/null | grep -E "\.(ERROR|CRITICAL|ALERT|EMERGENCY):" | head -n 5' || true)"
if [ -n "$errors" ]; then
    echo "Fehler im Protokoll / errors in the log:"; echo "$errors"
    exit 1
fi
echo "Smoke-Test bestanden / smoke test passed: $image"
