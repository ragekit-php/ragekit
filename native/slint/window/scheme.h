// The OS's colour scheme, fed into each window as rk-os-scheme (RageKit\Theme, `system`). Slint
// follows the OS through std-widgets' Palette.color-scheme only until something assigns it, and
// assigning ColorScheme.unknown back doesn't help: Material's palette reads unknown as light. So
// windows resolve the scheme themselves (rk-theme, else rk-os-scheme) and assign Palette.color-scheme,
// and this keeps rk-os-scheme current: a change tracker on the private function Slint's own
// `SlintInternal.color-scheme` compiles to (reactive: the OS switching is seen live). Used by the
// bridge (generated glue) and the dev shell (interpreter); header only.
#pragma once

#include <slint.h>

#include <utility>

namespace rk::scheme {

/** 0 unknown (no preference), 1 light, 2 dark: what rk-os-scheme holds. */
inline int from(slint::cbindgen_private::ColorScheme scheme)
{
    switch (scheme) {
    case slint::cbindgen_private::ColorScheme::Light: return 1;
    case slint::cbindgen_private::ColorScheme::Dark: return 2;
    default: return 0;
    }
}

/** Calls `set` with the OS's scheme for a component's window now and whenever it changes, while alive. */
class OsWatch {
public:
    template <class T, class Set>
    void watch(const slint::ComponentHandle<T> &component, Set set)
    {
        auto root = component.into_dyn();
        set(from(slint::cbindgen_private::slint_context_color_scheme(&root)));
        tracker_.init(
            std::move(root),
            [](const auto &r) { return from(slint::cbindgen_private::slint_context_color_scheme(&r)); },
            [set](const auto &, int scheme) { set(scheme); });
    }

private:
    slint::private_api::ChangeTracker tracker_;
};

} // namespace rk::scheme
