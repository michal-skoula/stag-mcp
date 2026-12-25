#!/bin/sh
# Tells the monitor every minute that this site works. Coolify runs it inside the container.
#
#   HEARTBEAT_URL     where to report. Empty: do nothing.
#   HEARTBEAT_TOKEN   this site's own token.
#   HEARTBEAT_CHECKS  what must work, separated by spaces. Default: "/".
#                       /path        answers 200 within 20 seconds
#                       /path=302    answers that status
#                       proc:name    a process whose command line contains the name is running
#                       fresh:N:file the file changed in the last N minutes
#   HEARTBEAT_HOST    Host header for the page checks, when the site cares.
set -u
[ -n "${HEARTBEAT_URL:-}" ] || exit 0

failed=""
note() { failed="${failed:+$failed; }$1"; }

for check in ${HEARTBEAT_CHECKS:-/}; do
  case $check in
    /*)
      path=${check%%=*} want=200
      case $check in *=*) want=${check##*=} ;; esac
      got=$(curl -s -o /dev/null -m 20 -w '%{http_code}' -H 'X-Forwarded-Proto: https' \
        ${HEARTBEAT_HOST:+-H "Host: $HEARTBEAT_HOST"} "http://127.0.0.1:${PORT:-8080}$path") || true
      [ "$got" = "$want" ] || note "$path answered $got instead of $want"
      ;;
    proc:*)
      name=${check#proc:} found=""
      for line in /proc/[0-9]*/cmdline; do
        [ "$line" = "/proc/$$/cmdline" ] && continue
        if tr '\0' ' ' <"$line" 2>/dev/null | grep -qF -- "$name"; then found=yes; break; fi
      done
      [ -n "$found" ] || note "$name is not running"
      ;;
    fresh:*)
      rest=${check#fresh:} minutes=${rest%%:*} file=${rest#*:}
      [ -n "$(find "$file" -mmin "-$minutes" 2>/dev/null)" ] || note "$file has not changed for $minutes minutes"
      ;;
    *) note "unknown check $check" ;;
  esac
done

status=ok
[ -z "$failed" ] || status=fail
# Only plain characters go into the JSON.
detail=$(printf '%s' "$failed" | tr -cd 'A-Za-z0-9 ./:;=_-' | cut -c1-500)
curl -s -o /dev/null -m 15 --retry 2 -X POST -H "Authorization: Bearer ${HEARTBEAT_TOKEN:-}" \
  -H 'Content-Type: application/json' -d "{\"status\":\"$status\",\"detail\":\"$detail\"}" "$HEARTBEAT_URL"
echo "$status${detail:+: $detail}"
