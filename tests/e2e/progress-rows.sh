#!/usr/bin/env bash
# tests/fixtures/progressrows under Xvfb: a <Progress> inside an @if inside @foreach cards of a
# window template (a sidebar), one list the window's own collection, one a store's. A Timer replaces
# each row with Collection::set() and more progress: both bars and their Labels follow.
# Needs DISPLAY (e.g. Xvfb :99), ImageMagick.
#
#   DISPLAY=:99 tests/e2e/progress-rows.sh       # extra arguments go to ragekit build (e.g. --nano)
set -uo pipefail

root=$(cd "$(dirname "$0")/../.." && pwd)
tmp=$(mktemp -d)
app="$tmp/progressrows"
fail() { echo "!! progress-rows: $* (files in $tmp)"; echo "--- app output:"; cat "$tmp/app.log" 2>/dev/null; exit 1; }

unset WAYLAND_DISPLAY
cp -r "$root/tests/fixtures/progressrows" "$app"
rm -rf "$app/build"
[ -z "${RAGEKIT_TOOLCHAIN:-}" ] && [ -d "$root/.ragekit" ] && export RAGEKIT_TOOLCHAIN="$root/.ragekit"
(cd "$app" && "$root/bin/ragekit" build "$@") || fail "build failed"

(cd "$app/build/slint" && timeout 20 ./progressrows >"$tmp/app.log" 2>&1) &
pid=$!
window=
for _ in $(seq 1 100); do
    window=$(xwininfo -root -tree | grep -m1 '"progressrows"' | awk '{print $1}')
    [ -n "$window" ] && break
    sleep 0.1
done
[ -n "$window" ] || fail "no window appeared"
sleep 0.3
import -window "$window" "$tmp/before.png"
sleep 3 # the timer reaches 72 of 74 after 2 s and stops
import -window "$window" "$tmp/after.png"
python3 -I "$root/tests/e2e/xclose.py" "$window"
wait "$pid" || fail "the app's exit code was $?"

# The filled part of a bar: light pixels on the row through its middle (the sidebar is 220 px wide).
fill() { convert "$1" -crop "220x1+0+$2" +repage -fx '(r>0.8)*(g>0.8)*(b>0.8)' -format '%[fx:int(mean*w*h)]' info: | tail -n 1; }
# Pixels that differ between the two shots in a Label's rows.
changed() { compare -metric AE -crop "200x20+$1" "$tmp/before.png" "$tmp/after.png" null: 2>&1 | tail -n 1 | awk '{print int($1)}'; }
for bar in "window 74 0+40" "store 151 0+117"; do
    set -- $bar
    before=$(fill "$tmp/before.png" "$2")
    after=$(fill "$tmp/after.png" "$2")
    [ "$after" -gt 160 ] || fail "the $1 collection's bar is only $after px filled after the updates (was $before)"
    [ "$((after - before))" -gt 60 ] || fail "the $1 collection's bar didn't follow set(): $before px, then $after px"
    [ "$(changed "$3")" -gt 50 ] || fail "the $1 collection's Label didn't change"
done
[ "$(cat "$tmp/app.log")" = "done" ] || fail "unexpected output"
rm -rf "$tmp"
echo "progress-rows: ok"
