#!/usr/bin/env bash
# tests/fixtures/selecttext under Xvfb: <Label selectable> and <Text selectable> (plain and markdown)
# inside a ScrollView. A drag across each line + Ctrl+C puts exactly that line on the clipboard; the
# drag doesn't scroll the ScrollView (a red marker stays put); a timer then appends to the markdown
# text while a selection exists, and the app keeps running and exits cleanly.
# Needs DISPLAY (e.g. Xvfb :99), ImageMagick, python3-gi (GTK) for the clipboard.
#
#   DISPLAY=:99 tests/e2e/select-text.sh            # extra arguments go to ragekit build (e.g. --nano)
set -uo pipefail

root=$(cd "$(dirname "$0")/../.." && pwd)
tmp=$(mktemp -d)
app="$tmp/selecttext"
fail() { echo "!! select-text: $* (files in $tmp)"; echo "--- app output:"; cat "$tmp/app.log" 2>/dev/null; exit 1; }

unset WAYLAND_DISPLAY
cp -r "$root/tests/fixtures/selecttext" "$app"
[ -z "${RAGEKIT_TOOLCHAIN:-}" ] && [ -d "$root/.ragekit" ] && export RAGEKIT_TOOLCHAIN="$root/.ragekit"
(cd "$app" && "$root/bin/ragekit" build "$@") || fail "build failed"

(cd "$app/build/slint" && timeout 40 ./selecttext >"$tmp/app.log" 2>&1) &
pid=$!
window=
for _ in $(seq 1 100); do
    window=$(xwininfo -root -tree | grep -m1 '"selecttext"' | awk '{print $1}')
    [ -n "$window" ] && break
    sleep 0.1
done
[ -n "$window" ] || fail "no window appeared"
t0=$(date +%s)
sleep 0.7 # (the timer starts appending 10 s after the app starts)

marker() { # red pixels in the marker's area: 800 when it hasn't moved
    import -window "$window" "$tmp/shot.png"
    convert "$tmp/shot.png" -crop 40x20+0+0 +repage -fx '(r>0.8)*(g<0.2)*(b<0.2)' -format '%[fx:int(mean*w*h)]' info: | tail -n 1
}
copied() { # drag across the line at y, Ctrl+C, print the clipboard
    python3 -I "$root/tests/e2e/xdrag.py" 1,"$1" 400,"$1"
    python3 -I "$root/tests/e2e/xkey.py" Control_L+c "$window"
    sleep 0.3
    python3 -I "$root/tests/e2e/xclipboard.py" get
}

[ "$(marker)" -gt 700 ] || fail "the red marker isn't at the top before the drags"
got=$(copied 37);  [ "$got" = "Label words here" ] || fail "Label: copied '$got'"
got=$(copied 62);  [ "$got" = "Text words here" ] || fail "Text: copied '$got'"
got=$(copied 87);  [ "$got" = "Plain bold line" ] || fail "markdown Text: copied '$got'"
[ "$(marker)" -gt 700 ] || fail "dragging scrolled the ScrollView"

# The timer appends while the markdown text is selected: select again, wait, the app must still be alive.
got=$(copied 37); [ "$got" = "Label words here" ] || fail "sentinel: copied '$got'" # the clipboard must not hold the markdown text now
python3 -I "$root/tests/e2e/xdrag.py" 1,87 400,87
while [ $(( $(date +%s) - t0 )) -lt 15 ]; do sleep 0.3; done # 10 s wait + 6 ticks (Nano buffers stdout: no polling the log)
kill -0 "$pid" 2>/dev/null || fail "the app died while text was appended"
python3 -I "$root/tests/e2e/xkey.py" Control_L+c "$window"
sleep 0.3
got=$(python3 -I "$root/tests/e2e/xclipboard.py" get)
case "$got" in "Plain bold line"*) ;; *) fail "after the appends the clipboard has '$got'" ;; esac
python3 -I "$root/tests/e2e/xdrag.py" 1,87 500,87
python3 -I "$root/tests/e2e/xkey.py" Control_L+c "$window"
sleep 0.3
got=$(python3 -I "$root/tests/e2e/xclipboard.py" get)
[ "$got" = "Plain bold line tick1 tick2 tick3 tick4 tick5 tick6" ] || fail "after the appends a new selection copied '$got'"
python3 -I "$root/tests/e2e/xclose.py" "$window"
wait "$pid" || fail "the app's exit code was $?"
grep -qx 'ticked' "$tmp/app.log" || fail "the timer never finished"
rm -rf "$tmp"
echo "select-text: ok"
