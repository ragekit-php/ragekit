#!/usr/bin/env bash
# demo/kitchen-sink under Xvfb: opens every section of the sidebar and every tab, and uses a few
# things on the way (a right-click menu, 200 chat messages, a new key, the tray and notification
# buttons without a desktop, the light/dark switch), checking the app keeps running and the
# window keeps its size (an element that caps a column's width shrinks the whole window). Extra
# arguments go to ragekit build, e.g. --kit=material. Needs DISPLAY (Xvfb :99, no window manager), xwininfo, python3.
set -uo pipefail

root=$(cd "$(dirname "$0")/../.." && pwd)
demo="$root/demo/kitchen-sink"
tmp=$(mktemp -d)
fail() { echo "!! kitchen-sink: $* (files in $tmp)"; kill "$pid" 2>/dev/null; exit 1; }

(cd "$demo" && "$root/bin/ragekit" build "$@") || { echo "!! kitchen-sink: build failed"; exit 1; }
# No D-Bus session (no real notifications from a test) and no microphone.
(cd "$demo/build/slint" && env -u WAYLAND_DISPLAY -u DBUS_SESSION_BUS_ADDRESS RAGEKIT_AUDIO_NULL=1 ./kitchen-sink >/dev/null 2>&1) &
pid=$!
window=
for _ in $(seq 1 100); do
    window=$(xwininfo -root -tree | grep -m1 '("kitchen-sink"' | awk '{print $1}')
    [ -n "$window" ] && break
    sleep 0.1
done
[ -n "$window" ] || fail "no window appeared"
sleep 0.5
size() { xwininfo -id "$window" | awk '/Width:/ {w=$2} /Height:/ {h=$2} END {print w "x" h}'; }
expected=$(size)
step() { # $1: what; then xclick.py positions
    local what=$1
    shift
    python3 -I "$root/tests/e2e/xclick.py" "$@"
    sleep 0.5
    kill -0 "$pid" 2>/dev/null || fail "the app exited during '$what'"
    [ "$(size)" = "$expected" ] || fail "'$what' resized the window to $(size) (was $expected)"
}
# Entry placeholder / password / readonly (Inputs, first tab). Field centres: shadcn / Material.
case " $* " in
    *" --kit=material "*) name=534,250 secret=534,314 readonly=534,405 box=184,203,700,70 label=184,350,300,24 summary=184,606,300,24 ;;
    *) name=534,221 secret=534,265 readonly=534,334 box=184,203,700,70 label=184,290,300,20 summary=184,498,300,20 ;;
esac
crop() { echo "${1}x${2}+${3}+${4}"; }
shot() { timeout 5 import -window "$window" "$tmp/$1.png"; }
IFS=, read -r bx by bw bh <<<"$box"
IFS=, read -r lx ly lw lh <<<"$label"
IFS=, read -r mx my mw mh <<<"$summary"
step "Inputs: password field" $secret
shot before
python3 -I "$root/tests/e2e/xtype.py" "secret9" "$window"; sleep 0.5
shot password
[ "$(compare -metric AE "$tmp/before.png[$(crop $lw $lh $lx $ly)]" "$tmp/password.png[$(crop $lw $lh $lx $ly)]" null: 2>&1 | cut -d' ' -f1)" != "0" ] \
    || fail "typing into the password field didn't reach PHP (the 'Secret: N characters' label didn't change)"
# The same text in the plain field shows letters, the password field shows dots: the boxes differ.
python3 -I "$root/tests/e2e/xclick.py" $name
python3 -I "$root/tests/e2e/xtype.py" "secret9" "$window"; sleep 0.5
shot plain
IFS=, read -r sx sy <<<"$secret"
IFS=, read -r nx ny <<<"$name"
[ "$(compare -metric AE "$tmp/password.png[$(crop 600 30 $bx $((sy - 15)))]" "$tmp/plain.png[$(crop 600 30 $bx $((ny - 15)))]" null: 2>&1 | cut -d' ' -f1)" != "0" ] \
    || fail "the password field shows its characters"
# A readonly field takes no typing: the summary line (built from the name it shows) stays as it is.
shot ro-before
python3 -I "$root/tests/e2e/xclick.py" $readonly
python3 -I "$root/tests/e2e/xtype.py" "zz" "$window"; sleep 0.5
shot ro-after
[ "$(compare -metric AE "$tmp/ro-before.png[$(crop $mw $mh $mx $my)]" "$tmp/ro-after.png[$(crop $mw $mh $mx $my)]" null: 2>&1 | cut -d' ' -f1)" = "0" ] \
    || fail "a readonly Entry took typing"
python3 -I "$root/tests/e2e/xclick.py" 80,59 # (focus goes elsewhere)

# The sidebar's sections (fixed-height rows, the same with both kits) and their tabs.
step "Inputs: both tabs" 80,59 717,106 367,106
step "Display: three tabs" 80,97 512,106 768,106 277,106
step "Navigation" 80,135
step "Layout: select a row" 80,173 400,263
step "Overlays: right-click the card" 80,211 3@533,200
python3 -I "$root/tests/e2e/xkey.py" Escape "$window"
step "Chat: 200 more messages" 80,249 811,67
# Bursts of 200 into the virtual list: it stays on the last message (scrolling down changes nothing).
for _ in 1 2 3; do python3 -I "$root/tests/e2e/xclick.py" 811,67; done
python3 -I "$root/tests/e2e/xmove.py" 870,620; sleep 1
timeout 5 import -window "$window" "$tmp/burst.png"
python3 -I "$root/tests/e2e/xscroll.py" 500,300 down 30; sleep 0.8
timeout 5 import -window "$window" "$tmp/burst-down.png"
[ "$(compare -metric AE "$tmp/burst.png[700x440+180+115]" "$tmp/burst-down.png[700x440+180+115]" null: 2>&1 | cut -d' ' -f1)" = "0" ] \
    || fail "after bursts of messages, the chat wasn't at its last message"
step "Desktop: new key, tray, notification" 80,287 343,468 343,318 675,168
step "back to Inputs" 80,59
# The sidebar's scheme switch (RageKit\Theme::set): every scheme once; light and dark show in the
# content area's background.
luma() { timeout 5 import -window "$window" "$tmp/$1.png"; convert "$tmp/$1.png" -crop 1x1+500+600 -format '%[fx:int(255*luma)]' info:; }
step "Theme: system" 80,366
step "Theme: light" 80,404
[ "$(luma light)" -gt 128 ] || fail "Light didn't show a light background"
step "Theme: dark" 80,442
[ "$(luma dark)" -lt 128 ] || fail "Dark didn't show a dark background"
python3 -I "$root/tests/e2e/xclose.py" "$window"
wait "$pid"
rm -rf "$tmp"
echo "ok kitchen-sink: every section and tab, window stays $expected"
