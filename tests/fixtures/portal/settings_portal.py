"""A stand-in for the desktop portal's colour scheme (org.freedesktop.portal.Settings, what Slint asks
on Linux) on the session bus: python3 -I settings_portal.py FILE. FILE holds the scheme as the portal gives it
(0 no preference, 1 dark, 2 light); writing another value there sends SettingChanged, like a desktop
switching between light and dark. Run it on a private bus (dbus-run-session), never the desktop's."""
import sys
from gi.repository import Gio, GLib

XML = """<node><interface name="org.freedesktop.portal.Settings">
<method name="ReadOne"><arg type="s" direction="in"/><arg type="s" direction="in"/><arg type="v" direction="out"/></method>
<method name="Read"><arg type="s" direction="in"/><arg type="s" direction="in"/><arg type="v" direction="out"/></method>
<method name="ReadAll"><arg type="as" direction="in"/><arg type="a{sa{sv}}" direction="out"/></method>
<signal name="SettingChanged"><arg type="s"/><arg type="s"/><arg type="v"/></signal>
<property name="version" type="u" access="read"/>
</interface></node>"""
PATH = "/org/freedesktop/portal/desktop"
IFACE = "org.freedesktop.portal.Settings"
file = sys.argv[1]


def read():
    try:
        with open(file) as f:
            return int(f.read().strip() or 0)
    except (OSError, ValueError):
        return 0


state = {"scheme": read(), "conn": None}


def call(conn, sender, path, iface, method, params, invocation):
    if method == "ReadAll":
        invocation.return_value(GLib.Variant("(a{sa{sv}})", ({"org.freedesktop.appearance": {"color-scheme": GLib.Variant("u", state["scheme"])}},)))
        return
    namespace, key = params.unpack()
    if namespace == "org.freedesktop.appearance" and key == "color-scheme":
        value = GLib.Variant("u", state["scheme"])
        invocation.return_value(GLib.Variant("(v)", (value if method == "ReadOne" else GLib.Variant("v", value),)))
    else:
        invocation.return_dbus_error("org.freedesktop.portal.Error.NotFound", "not set")


def acquired(conn, name):
    state["conn"] = conn
    conn.register_object(PATH, Gio.DBusNodeInfo.new_for_xml(XML).interfaces[0], call, lambda *a: GLib.Variant("u", 2), None)


def poll():
    scheme = read()
    if scheme != state["scheme"] and state["conn"] is not None:
        state["scheme"] = scheme
        state["conn"].emit_signal(None, PATH, IFACE, "SettingChanged",
                                  GLib.Variant("(ssv)", ("org.freedesktop.appearance", "color-scheme", GLib.Variant("u", scheme))))
    return True


Gio.bus_own_name(Gio.BusType.SESSION, "org.freedesktop.portal.Desktop", 0, acquired, None, None)
GLib.timeout_add(100, poll)
GLib.MainLoop().run()
