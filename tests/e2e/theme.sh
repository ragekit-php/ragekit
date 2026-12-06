#!/usr/bin/env bash
# tests/fixtures/theme under Xvfb: RageKit\Theme switches every window's scheme at runtime. The app
# runs on a private D-Bus session where a stand-in desktop portal (tests/fixtures/portal/
# settings_portal.py) says the OS prefers dark; then: type into the Entry, Light → light window (and
# Theme::isDark() false), Dark → dark, a second window opens dark, its Light button turns both
# windows light, its System button follows the OS again (dark), and the OS switching to light turns
# both light, live. The Entry's text survives (the app prints Theme's state and the text whenever
# they change; stdbuf: Nano buffers its output). Needs DISPLAY (e.g. Xvfb :99, no window manager),
# dbus-run-session, python3-gi and ImageMagick's import.
#
#   DISPLAY=:99 tests/e2e/theme.sh            # extra arguments go to ragekit build (e.g. --nano)
set -uo pipefail

root=$(cd "$(dirname "$0")/../.." && pwd)
if [ -z "${RK_THEME_BUS:-}" ]; then
    # Its own session bus: the desktop's portal (and its real scheme) must not answer.
    RK_THEME_BUS=1 exec dbus-run-session -- "$0" "$@" 2> >(grep -v '^dbus-daemon' >&2)
fi
tmp=$(mktemp -d)
app="$tmp/theme"
pid=
portal=
fail() { echo "!! theme: $* (files in $tmp)"; echo "--- app output:"; cat "$tmp/app.log" 2>/dev/null; kill $pid $portal 2>/dev/null; exit 1; }

unset WAYLAND_DISPLAY
cp -r "$root/tests/fixtures/theme" "$app"
[ -z "${RAGEKIT_TOOLCHAIN:-}" ] && [ -d "$root/.ragekit" ] && export RAGEKIT_TOOLCHAIN="$root/.ragekit"
(cd "$app" && "$root/bin/ragekit" build "$@") || fail "build failed"

echo 1 >"$tmp/os" # the portal's "prefer dark"
python3 -I "$root/tests/fixtures/portal/settings_portal.py" "$tmp/os" &
portal=$!
sleep 0.5
(cd "$app/build/slint" && timeout 40 stdbuf -oL ./themeapp >"$tmp/app.log" 2>&1) &
pid=$!
window=
for _ in $(seq 1 100); do
    window=$(xwininfo -root -tree | grep -m1 '"themeapp": ("themeapp"' | awk '{print $1}')
    [ -n "$window" ] && break
    sleep 0.1
done
[ -n "$window" ] || fail "no window appeared"
sleep 1

# Brightness (0-255) of the screen pixel at x,y: the window's background there.
brightness() { import -window root -crop "1x1+$1+$2" -depth 8 -colorspace Gray txt:- | tail -1 | sed -E 's/^[^(]*\(([0-9.]+).*/\1/' | cut -d. -f1; }
expect() { # $1: light|dark, $2: x, $3: y, $4: which window
    local b
    b=$(brightness "$2" "$3")
    if [ "$1" = light ]; then [ "$b" -gt 180 ] || fail "$4 should be light (brightness $b)"; else [ "$b" -lt 80 ] || fail "$4 should be dark (brightness $b)"; fi
}
said() { # $1: the line the app prints last (scheme <isDark> <current> <note>)
    for _ in $(seq 1 30); do
        [ "$(tail -1 "$tmp/app.log")" = "$1" ] && return 0
        sleep 0.1
    done
    fail "the app's last line is '$(tail -1 "$tmp/app.log")', expected '$1'"
}
click() { python3 -I "$root/tests/e2e/xclick.py" "$@"; sleep 0.7; kill -0 "$pid" 2>/dev/null || fail "the app exited"; }
# The build's scheme: Material's is system (the OS: dark here), shadcn's dark. Button centres differ
# by kit (shadcn's fields and buttons are shorter): main window Light/Dark/Second, second window Light/System.
case " $* " in
    *" --kit=shadcn "*) built=dark entry=200,34 light=48,78 dark=118,78 open=290,78 light2=48,34 system2=127,34 ;;
    *) built=system entry=200,43 light=56,100 dark=144,100 open=342,100 light2=56,36 system2=152,36 ;;
esac
main=350,250    # the main window's background, outside the second window (300x200 at 0,0)
second=150,150  # the second window's background

expect dark ${main/,/ } "the main window ($built; the OS prefers dark)"
python3 -I "$root/tests/e2e/xclick.py" $entry
python3 -I "$root/tests/e2e/xtype.py" "kept" "$window"
said "scheme dark $built kept"
click $light # Light
expect light ${main/,/ } "the main window after Light"
said "scheme light light kept"
click $dark # Dark
expect dark ${main/,/ } "the main window after Dark"
said "scheme dark dark kept"
click $open # Second: opens a window, dark from the start
for _ in $(seq 1 50); do xwininfo -root -tree | grep -q '"themeapp second"' && break; sleep 0.1; done
sleep 0.5
expect dark ${second/,/ } "the second window"
click $light2 # the second window's Light: both windows
expect light ${second/,/ } "the second window after its Light"
expect light ${main/,/ } "the main window after the second window's Light"
said "scheme light light kept"
click $system2 # the second window's System: the OS prefers dark
expect dark ${second/,/ } "the second window back on system"
expect dark ${main/,/ } "the main window back on system"
said "scheme dark system kept"
echo 2 >"$tmp/os" # the OS switches to light
sleep 1
expect light ${second/,/ } "the second window after the OS switched to light"
expect light ${main/,/ } "the main window after the OS switched to light"
said "scheme light system kept"

python3 -I "$root/tests/e2e/xclose.py" "$window"
wait "$pid" || fail "the app's exit code was $?"
kill "$portal" 2>/dev/null
rm -rf "$tmp"
echo "theme: ok"
