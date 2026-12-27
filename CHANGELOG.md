# Changelog

All notable changes to RageKit. Versions follow [semantic versioning](https://semver.org); while
RageKit is on 0.x, a minor version (0.1 → 0.2) may break things, and the entry says what and how
to update. Patch versions (0.1.0 → 0.1.1) only fix things.

"Breaking" covers more than the PHP API: the `.rk` template syntax, the core element contract
(what every kit accepts), the `kit.yml` and `module.yml` formats, the C functions a module library
implements, and `project.yml` options. Kits and modules distributed as Composer packages should
require the RageKit minor version they were written for, e.g. `"ragekit/ragekit": "^0.3"`.

## [0.11.0] - 2026-12-27

Light and dark themes with brand colours, fixes for 0.10.0's Label layout bug and Windows' extra
console window, and TypePHP 0.11. To update: `composer require ragekit/ragekit:^0.11`, run
`ragekit setup` (the toolchain changed), then rebuild.

**To update ejected and custom kits:** a kit now names its colours for light and dark. Add a
`theme:` block to its `kit.yml` with every colour name (`default`, `unknown`, `colors`; see
docs/kits.md "Theme colours") and import `{ RkScheme, RkBrand } from "@ragekit-theme"` where its
colours are defined, or eject the kit again (`ragekit eject shadcn`) to get the new shadcn. A kit
without `theme:` keeps building, but `theme.<name>` in styles is a build error with it. In shadcn,
`Shad.muted` is now the muted *background*; the grey text colour it used to be is
`Shad.muted-foreground`, so replace `Shad.muted` with `Shad.muted-foreground` in a copy you keep.

### Added

- **Themes: light and dark** (docs/templates.md "Themes"). Both kits draw both schemes.
  - project.yml `ragekit: { theme: dark | light | system }` chooses the scheme windows start with
    (default: the kit's, shadcn dark, Material system).
  - `RageKit\Theme::set('light' | 'dark' | 'system')` switches every open window and every later
    one while the app runs, keeping state; `Theme::current()` and `Theme::isDark()` (follows the OS
    under `system`). Calling it in `createStore()` applies a saved choice before the first window.
  - Styles name colours: `'backgroundColor' => 'theme.card'`, any colour property, switching with
    the scheme. The 17 names (`background`, `foreground`, `card`, `muted`, `border`, `primary`, …)
    are part of the kit contract; an unknown name is a build error listing them.
  - Brand colours: `theme: { scheme, light: {…}, dark: {…} }` overrides kit colours per scheme and
    adds the app's own names (`theme.success`). shadcn draws its elements with them; with Material
    they reach app styles and the parts RageKit draws (the destructive button and Alert, the Dialog
    panel, Select, menus, …), not the Material library's own components.
  - Images: `LOGO_LIGHT` in an `App::assets()` class shows instead of `LOGO` while the scheme is
    light.
  - For kit authors: kit.yml `theme: { default, unknown, colors }` and the generated `@ragekit-theme`
    library (`RkScheme.dark`, `RkBrand`), docs/kits.md "Theme colours".
- The kitchen sink has a System / Light / Dark switch in its sidebar and a card in brand colours.

### Changed

- shadcn sets Slint's `Palette` to dark (and to light when the app switches), so Slint's built-in
  defaults, such as the text selection colour, follow the kit instead of the desktop's scheme.
- Material: the parts RageKit draws (Select, Textarea, outline and ghost buttons, menus, the title
  bar's buttons, …) take the theme's foreground colours, so a brand `foreground` reaches them; a
  pressed destructive button is a shade of the `destructive` colour.
- shadcn: text on a coloured surface now uses that surface's `-foreground` colour (`secondary-`,
  `accent-`, `card-`, `destructive-foreground`), so a destructive button's label stays white in light
  mode and a brand's own foregrounds reach buttons, badges, cards and menus.
- **TypePHP 0.11.0** (was 0.10.1), with phpx 2.10.0 and php-nano's current master; on Windows, normal
  builds now ship PHP 8.5.14. Two patches are gone because upstream has
  the fixes (Core functions in Nano, php-nano on MSVC); three new ones are in docs/toolchain.md
  "Patches RageKit carries".

### Fixed

- Linux, normal builds with a private PHP: after a TypePHP update the build failed with undefined
  `php::` references, because `~/.typephp` still held the old PHPX library.
- `ragekit setup` no longer needs as much memory as the biggest download: on Windows, TypePHP's
  65 MB release ran into PHP's default 128 MB `memory_limit`.
- 0.10.0 regression: Labels in cards side by side inside a ScrollView failed the build with a Slint
  binding loop. The kits' Label no longer binds `wrap`; the compiler sets it only on a Label with
  `maxLines` above 1. Ejected kits: delete the `wrap:` line from your Label component.
- Windows: an app opened an empty console window next to its own, and closing that console ended
  the app. Apps are now built without one (`ragekit: { console: true }` brings it back); started
  from a terminal they still print there.
- Windows: the arrows of Select and Accordion didn't show in either kit. They are drawn now, no longer text.
- Windows: the build showed no progress while it compiled (step 7 could sit silent for minutes).
  The seconds counter now runs there too, and the C++ files compile in parallel as on Linux.

## [0.10.0] - 2026-11-29

Forms, text and layout: inputs with placeholders and passwords, selectable and eliding text, fewer
layout surprises, and a runtime cheat sheet. To update: `composer require ragekit/ragekit:^0.10`, then
rebuild. Two things to check:

- **A ScrollView no longer scrolls on a mouse drag** (the drag is left for selecting text); the wheel,
  the scrollbar and touch still scroll, and so does the keyboard with `keys="true"`. If your app relied on dragging with the mouse, offer
  the scrollbar or buttons instead.
- **Ejected and custom kits:** a kit's Label now takes `overflow-mode`, `max-lines` and `selectable`, and
  `kit.yml` may name a `selectable-component`; Entry takes `placeholder`, `password` and `readonly`,
  Textarea `readonly`. A kit without them keeps building, but `selectable`, `overflow`, `maxLines`,
  `placeholder`, `password` and `readonly` won't work until you re-eject it (`ragekit eject <kit>`) or
  add them (docs/kits.md).

### Added

- Entry takes `placeholder`, `password` and `readonly`; Textarea takes `readonly` (both kits).
- Label takes `selectable`, `overflow="elide"` and `maxLines`. For kit authors (and ejected kits): a kit's Label takes `overflow-mode` (string), `max-lines` and `selectable`, and kit.yml may name a `selectable-component` (`ShadSelectableLabel`/`RkSelectableLabel`, drawing `StyledText`, regular weight) that the compiler uses for `selectable="true"` (docs/kits.md); an ejected kit needs them to build templates that use the new attributes.
- `<Text selectable="true">`: drag, double-click and triple-click select, Ctrl+C copies (both kits; not inside a View with a ContextMenu).
- Methods shown in templates take literal arguments: `{{ running('staging') }}`, `{{ $store->jobs->count('failed') }}`, `{{ $job->label(true) }}` (text, numbers, `true`/`false`, checked against the parameter types at build time; one value per argument list).
- An `@if` branch in a `<VStack>`/`<HStack>` may hold several elements (laid out like the stack); `@foreach`, a `<View>`, tabs and accordions still take one.
- `ragekit dev` warns when a window's content is wider than the width the app asked for, naming the element and its template line (`…; the widest element is <Label> at templates/Php.rk:42`).
- Clearer build errors: `$store->a->b->c` says templates read two levels and suggests a store method; a conditional `fontWeight`/`color`/`fontSize` in `@style` without a base value shows an example base.

### Changed

- Apps no longer scroll on a mouse drag in a ScrollView (the wheel, the scrollbar and touch still do, and so does the keyboard with `keys="true"`).

### Fixed

- A stack stretches when the element growing is inside an `@if` or `@foreach` (a ScrollView in an `@if` branch no longer collapses to an empty page).

### Documentation

- New [runtime cheat sheet](docs/modules-cheatsheet.md): one example each for Clipboard, Timer, Keyring, Http, Links, LocalTime and `<Emoji>`.
- ScrollView's body is a growing `<VStack>` (a `<View>` doesn't stretch its children); box styles on a stack need a `<View>`; `overflow="elide"` is the remedy for a long one-line Label widening its box or window.
- In compiled apps, `/` between two ints truncates like C++ (72 / 74 is 0), so a Progress fed by it stays empty; use a float operand (`$done / (float) $total`) or `fdiv()` (docs/templates.md, "TypePHP and your PHP code"). An e2e check now covers a Progress in an `@if` in a window template's `@foreach` card following `Collection::set()`.

## [0.9.2] - 2026-11-25

A fix for updating to 0.9.1. To update: `composer require ragekit/ragekit:^0.9`. No app changes.

### Fixed

- **An app's existing `build/` works after a Slint update.** After `ragekit setup` installed
  Slint 1.19.1, a build folder made with 1.19.0 failed to compile (`generated with Slint compiler
  version 1.19.0 … must match exactly`) until it was deleted, because the generated views only
  counted as stale when a template changed. They are now also regenerated when the Slint compiler
  changes, and RageKit's native libraries rebuild once after a toolchain change.

## [0.9.1] - 2026-11-25

Fixes, most of them found while building a larger app. To update:
`composer require ragekit/ragekit:^0.9`, then `ragekit setup` once for Slint 1.19.1. No app changes.

### Fixed

- **`Collection::remove()` and `unset($collection[$i])` work in compiled apps.** They threw
  (`array_splice(): Argument #1 ($array) must be of type array, null given`), or crashed a Nano
  build, though plain PHP (`ragekit dev`, tests) was fine. A TypePHP 0.10 bug with a parent class's
  private property passed by reference; `Collection` no longer does that. The gallery e2e test now
  removes from a collection in normal and Nano builds.
- **An app started without a display** (over SSH, for example) prints one line saying so
  (`ragekit: no display to open a window on …`) and exits with 1, instead of a panic from winit.

### Changed

- **Slint 1.19.1** (was 1.19.0): a ListView keeps its rows in place while its scroll position
  doesn't change and no longer lays out in a loop when scrolling to a row; a window keeps its size
  when the display scale changes after a resize; SVG images with `image-fit: cover` draw correctly
  in the software renderer.
- **`ragekit doctor` checks for the X11 client libraries** apps need to open a window (also under
  XWayland and WSLg), and names the Debian/Ubuntu packages if one is missing, as on a minimal WSL.

### Documentation

- ScrollView takes the same styles as `VStack`/`HStack`; the docs said it took backgrounds and
  corners, which the compiler rejects (put it inside a `<View>` for those).
- The layout docs start with the rule behind most surprises: a one-line Label's text is its
  minimum width.
- Navigation: use `reset()`, not `replace()`, for a sidebar that switches sections.
- Images: ship them at the size you show them; the software renderer scales without smoothing.

## [0.9.0] - 2026-11-23

Updated dependencies and faster builds: Slint 1.19.0, TypePHP 0.10.1, and RageKit's own C++
compiled file by file, several at once, so `ccache` can reuse it (CI takes about half as long).
Templates lay out as in 0.8. To update: `composer require ragekit/ragekit:^0.9`, then
`ragekit setup` once. Apps only need changes if a class declares one of the method names TypePHP
0.10 reserves (see "Changed"). Tested on Linux (Xvfb); not yet checked on Windows: the new
Windows downloads are pinned and their checksums verified, but no build ran there.

### Changed

- **Slint 1.19.0** (was 1.18.1). Templates behave as before: RageKit doesn't opt into Slint's 1.19
  edition yet, because `ragekit dev` (Slint's C++ interpreter) can't select one in 1.19, and dev and
  release builds must lay out the same.
- **TypePHP 0.10.1** (was 0.9.5), with phpx 2.9.8. TypePHP 0.10 reserves the method names
  `toStream`, `toBigInt`, `toBigFloat`, `toDecimal`, `toObject`, `toStdList` and `toStdDict`, and
  `toInt`, `toFloat`, `toString`, `toBool` and `toArray` must have the keyword's signature (public,
  no parameters, returning that type). An app class declaring one otherwise no longer compiles:
  rename the method.
- **Faster builds on Linux:** RageKit's own C++ (the bridge library, modules, the dev shell) is
  compiled one file at a time into object files, several at once (`RAGEKIT_JOBS`, default: the
  number of CPUs), then linked. With `ccache` in front of `g++`, a rebuild reuses those objects:
  a demo that took 26 s to build again takes 2 s.

### Security

- **TypePHP's build tools use symfony/filesystem and symfony/yaml 8.1.11** (were 8.1.9), which fix
  a path escape and slow YAML parsing. TypePHP only reads your own project's files with them.

### Known limits

- Colour emoji inside text (`<Text>`, markdown) still come out monochrome on Linux: Slint picks a
  regular font with monochrome emoji glyphs first (slint-ui/slint#15132). `<Emoji>` draws them in
  colour.

## [0.8.1] - 2026-10-29

Layout fixes found while building the dev-null.sh client, and a whole redraw on Windows after a
restore from minimised. Nothing changes for 0.8.0 apps.

### Fixed

- **A screen's root `<VStack padded="false">` / `<HStack padded="false">` reaches the window's
  edges** (it still got a 16 px margin), for a sidebar along the edge; a root `<View>` already did.
  Also inside a `Window` template's `<Content />`.
- **Windows: a window restored from minimised, or shown again from the tray, is drawn whole.** The
  0.8.0 fix nudged the window's size, which only redrew what moved: with a title bar and a sidebar
  that stay put, those stayed black. The renderer now forgets what was on screen and draws it all.
- **An empty `<View>` (a rule, a spacer) no longer caps its stack's maximum size**, which made a
  window impossible to widen (or heighten) past its content.
- **An empty `<Text>` in the shadcn and Material kits no longer caps the window's width** (a status
  line that is usually empty, in the window's column, fixed its width).

## [0.8.0] - 2026-10-27

The rest of what a chat app needs, driven by the dev-null.sh client: formatted text and colour emoji,
the OS's file dialogs, pasting images, long lists that stay fast, scrolling to a message, an image
viewer, notification replies and an unread badge, Opus voice notes, and lists inside list rows. The
tray and notifications now work on Windows too. Tested on Linux (Xvfb) and by hand on Windows 11;
macOS isn't supported. Nothing changes for 0.7 apps. Custom backends: see "Changed".

### Changed

- **The `Backend` interface gained methods** for the features above (`copyText`/`pasteText`,
  `pasteImage`/`clipboardHasImage`, `isMinimized`, …): a custom backend implements them (RageKit's
  Slint backend does; `tests/Core/RecordingBackend.php` shows the minimum).

### Added

- **Focus from PHP:** `ref="search"` on an Entry or Textarea, and `$this->focus('search')` in a
  screen (or `onPress="focus('search')"` in a template) gives it the keyboard focus. Kits: an element
  declares `focus: <int property>` in kit.yml (see docs/kits.md).
- **Clipboard:** `RageKit\Clipboard::copy($text)` and `Clipboard::paste()`, text only, through an
  open window (normal and Nano builds, `ragekit dev`). See docs/state.md, "Clipboard". Backends gain
  `copyText()`/`pasteText()`; the bridge exports `rk_clipboard_set`/`rk_clipboard_get`.

- **`<ScrollView virtual="true">`** for long lists: only the rows in view exist (Slint's ListView,
  generated by RageKit, no widget style needed). 5000 chat bubbles: about 36 MB instead of 128 MB.
  stickToBottom, onTop and older rows added above keep working (the view keeps its place by itself).
  See docs/templates.md, "Long lists".
- **Collections update in place at the front too**: rows added at the front of a collection (older
  messages) are inserted there, and rows dropped from the front are removed there, instead of every
  row being rewritten (bridge and `ragekit dev`).
- **`Window::minimized()`**: whether a window is minimised to the taskbar or dock (`visible()` only
  covers `hide()`). Backends gain `isMinimized()`; the bridge exports `rk_window_is_minimized`.
- **Tray and notifications on Windows:** the tray module uses the taskbar's notification area (left
  click = `onClick`, right click = the menu; png, ico or svg icons) and the notifications module
  shows toast notifications (clicks and `close()` work; the app registers itself under
  `HKCU\Software\Classes\AppUserModelId`, no installer needed). See docs/modules.md.
- **Arrays inside collection rows:** an item's array member (strings, or image sources) can be shown
  with a `@foreach` inside the item's loop, e.g. a post's pictures. The bridge exports
  `rk_rows_list_begin`/`rk_rows_list_end`; rows with arrays compare them by content, so unchanged
  rows stay as they are.
- **Audio plays Opus in MP4** (voice notes recorded in browsers): libopus on Linux (loaded at runtime),
  Media Foundation on Windows (also AAC/M4A); `Sound::load()` errors say why a file can't be played
  (new module function `audio_load_error`).
- **Notifications: replies and a badge.** `Notification::show(…, onReply: fn(string $text) => …)` adds a
  reply field (Windows toasts, KDE's inline reply); `Notification::badge($count)` puts a number on
  the taskbar button (Windows) or dock icon (Unity launcher API: KDE, Ubuntu's dock). The module's
  `notifications_show` takes a `reply` placeholder and posts "replied"; new `notifications_badge`.
- **`<ImageViewer source="…">`:** an image that zooms with the wheel (around the pointer), pans by
  dragging and switches between fitted and 100 % on a double-click. See docs/templates.md.
- **`<Shortcut capture="true" enabled="{{ … }}">`:** keys the window sees before a focused input
  (Tab, arrows, Return), only while the condition holds, e.g. Tab taking a suggestion.
  `RageKit\Emoji::suggest('tad')` lists matching `:shortcodes:`.
- **`<Dialog onDismiss="method">`:** runs after Esc or a click outside closed the dialog.
- **Scroll to a row:** `<ScrollView ref="thread">` and `$this->scrollTo('thread', $row)` in a screen
  put that row in the middle of the view (plain and virtual lists); `scrollToEnd('thread')` goes to
  the end and sticks there again. `keys="true"`: Page Up / Page Down scroll it, even from an input. See docs/templates.md, "ScrollView".
- **Formatted text:** `<Text markdown="true" onLink="method">` draws chat-style markdown: bold,
  italic, code, links (also bare URLs; a click runs onLink with the URL), bullet lists, fenced code
  blocks, line breaks and `:shortcodes:`, parsed natively through Slint's StyledText. Kits: Text
  declares `markdown`, a `styled` property and `onLink` (docs/kits.md); both kits do.
- **Colour emoji:** `<Emoji text="…" size="32" />` draws emoji as colour images from the system's
  emoji font (Noto Color Emoji through HarfBuzz on Linux, Segoe UI Emoji through DirectWrite on
  Windows), which the software renderer can't draw in text; `RageKit\Emoji::only()` / `count()` find
  emoji-only messages. See docs/templates.md, "Emoji". app.slint gains the `RkRich` and `RkEmoji`
  globals, answered natively for every window.
- **Pasting images:** `Clipboard::image()` saves the clipboard's image (a screenshot, an image copied
  in a browser, or a copied image file) in the app's cache folder and returns its path;
  `Clipboard::hasImage()`. `<PasteImage onPaste="method" />` runs a handler on Ctrl+V when the
  clipboard holds an image, even in a focused input (text still pastes as usual). Linux: X11/XWayland,
  or wl-paste; Windows: PNG, bitmaps (saved as png) and copied files. See docs/state.md and
  docs/templates.md. Backends gain `pasteImage()`/`clipboardHasImage()`; the bridge exports
  `rk_clipboard_image`/`rk_clipboard_has_image`; window components declare `rk-has-image()`.
- **dialogs module: the OS's file dialogs.** `RageKit\Dialogs\FileDialog::open()` / `save()` /
  `folder()` with a title, file type filters, several files and a start folder; the paths come back
  in a callback, the app keeps running meanwhile. Linux: xdg-desktop-portal (GNOME, KDE, Flatpak);
  Windows: the common item dialogs. See docs/modules.md, "The dialogs module". On X11/XWayland the
  dialog opens over the app's window (the portal gets it as the parent).

### Fixed

- **`<Emoji>` is smooth at every size:** the emoji font's picture (96 px on Windows, 136 px from Noto on
  Linux) is averaged down to the exact pixel size it's shown at, scale factor included, instead of
  Slint's own scaling, which samples only four pixels and left a big emoji jagged. `RkEmoji.images`
  takes the size as a second argument.
- **Windows: no black window after minimising.** With an input focused (its caret blinking), a
  window restored from the taskbar or the tray stayed black except for the input: Slint's software
  renderer copies only what changed to the window, and it went on drawing while minimised. RageKit now
  skips frames while a window is minimised and has the first one after a restore draw everything.
- **No more "Recursion detected" for a View in a View:** a plain column `<View>` inside another
  `<View>` (a quote inside a chat bubble) with wrapping text made Slint's layout recurse at run time;
  such a View is now laid out as a column without a flexbox, like the ones in a `@foreach` (same look).
- **`focus()` puts the caret at the end** of the input's text (Entry and Textarea in both kits): text PHP set in the same handler (a picked suggestion) is typed after, not into.

- **slint-compiler no longer crashes on a list of cards**: a column `<View>` repeated by `@foreach`
  inside another `<View>`, with wrapping text, made it overflow its stack. Such a View is now laid
  out as a plain column (same look).
- **Readable layout errors**: when slint-compiler finds a binding loop (sizes depending on each
  other) or crashes, the build shows a few of its errors and a hint instead of dozens. See
  docs/templates.md, "Layout limits".

## [0.7.1] - 2026-10-26

A Windows build fix for larger apps, and a new kitchen sink. Nothing changes for 0.7.0 apps.

### Changed

- **`demo/kitchen-sink`** is organised as sections in a sidebar (Inputs, Display, Navigation,
  Layout, Overlays, and the new Chat and Desktop sections showing 0.7's features), each a screen in
  one window; the README shows it.

### Fixed

- **Windows: apps with many screens build again.** The generated `views_glue.cc` had more sections
  than MSVC allows in an object file (C1128); libraries are now compiled with `/bigobj`.
- An empty `<Text variant="code">` no longer draws an empty pill (both kits).

## [0.7.0] - 2026-10-26

What a real desktop app needs around its UI, driven by a dev-null.sh client.
Signed API requests with a key kept in the OS keyring, a browser sign-in that comes back through an
app link, a chat view that scrolls like a messaging app, desktop notifications and a tray icon.
Tested on Linux (Xvfb, and by hand on GNOME 48) and Windows (notifications and the tray are Linux
only for now); macOS isn't supported.
Nothing changes for 0.6 apps. Custom backends and kits: see "Changed".

### Added

App:

- **Timers.** `RageKit\Timer::every(5, fn() => …)` runs a function every 5 seconds until
  `stop()`, `Timer::after(0.5, fn() => …)` once. Ticks run on the UI thread like clicks: the
  windows show the new values afterwards, and an uncaught exception goes to
  `App::uncaughtException()`. Normal and Nano builds and `ragekit dev`. See docs/state.md,
  "Timers: polling and delays".
- **App links** (`ragekit: { links: [myapp] }`): the app runs as a single instance; another launch,
  by a `myapp://…` link or plainly, hands over to it, which comes to the front and gets
  `App::linkOpened($url)`. `Links::register('myapp')` makes the app the OS's handler (Linux: a
  .desktop file and mimeapps.list; Windows: the registry). `Links::openInBrowser($url)` and
  `Links::query($url)` (Nano builds have no `parse_str()`). Built apps only, not `ragekit dev`.
  On Linux such an app runs on XWayland when it can: GNOME's Wayland lets a window come forward
  only with an activation token, which browsers don't hand over yet (the token is used when one
  comes; `RAGEKIT_WAYLAND=1` keeps Wayland).
  See docs/links.md.
- **Windows:** `Window::hide()` / `show()` (a window off the screen keeps its screens' state) and
  `Window::raise()`.
- **App icon** (`ragekit: { icon: assets/icon.png }`): every window shows it, it's copied next to
  the executable and named in the `.desktop` file of `Links::register()`; on Windows a png also
  becomes the `.exe`'s icon (an `.ico` wrapping the png).
- **`App::cacheDir()`:** a folder for the app's cache files (`~/.cache/<app>` on Linux,
  `%LOCALAPPDATA%\<app>` on Windows), created on first use.
- **`RageKit\LocalTime`:** `format('H:i', $timestamp)` and `offset()` in the computer's own
  timezone (an app's `date()` is UTC). See docs/state.md, "Local time".

- **`ragekit package`** makes a `.tar.gz` (a folder that runs from anywhere) or a `.deb` (installs
  into `/opt` with a menu entry, the icon, the app's link schemes, and `Depends:` computed by
  `dpkg-shlibdeps`) in `dist/`. Metadata: `ragekit: { package: { version, description, … } }`. See
  docs/getting-started.md, "Packaging".

Templates:

- **`<ScrollView>`**: a column that scrolls (wheel, drag, its own scrollbar). For chats:
  `stickToBottom` (opens and stays at the bottom while the user is there), `anchor="bottom"` (rows
  added above don't move what's shown) and `onTop` (a handler to load older rows). Built by the
  compiler, so it works the same with every kit. See docs/templates.md, "ScrollView".
- **`<Entry onSubmit="send">`**: a handler for Return. The value is up to date when it runs.
- **Pressable Views, context menus and shortcuts.** `<View onPress onHoverIn onHoverOut>` (React
  Native's Pressable names); `<ContextMenu>` with `<MenuItem>`s inside a View opens at the pointer
  on a right-click; `<Shortcut keys="Ctrl+F" onPress="find" />` handles a key combination while its
  screen shows (also while typing in an input, for keys the input doesn't use). See
  docs/templates.md, "View", "ContextMenu" and "Keyboard shortcuts".
- **A chat composer:** `<Textarea rows="1" maxRows="8" onSubmit="send">` grows with its text up to
  `maxRows` lines, then scrolls (keeping the caret in view); with `onSubmit`, Return sends and
  Shift+Return or Alt+Return adds a line.

Modules:

- **Crypto** (`modules: [crypto]`): `Ed25519Key` (generate, sign, verify), `Ssh` (the
  `ssh-ed25519` public key line, its `SHA256:` fingerprint, and SSHSIG signatures as
  `ssh-keygen -Y sign` makes them), `Hash::sha256/sha512` and `Random::bytes`. Monocypher 4.0.2
  underneath. See docs/modules.md, "The crypto module".
- **Keyring** (`modules: [keyring]`): `Keyring::set/get/delete` keep secrets in the OS's credential
  store: the Secret Service (GNOME Keyring, KWallet) through libsecret on Linux, loaded at runtime;
  Credential Manager on Windows. A locked keyring is an error, never "nothing stored". See
  docs/modules.md, "The keyring module".
- **Notifications** (`modules: [notifications]`): `Notification::show($title, $body, onClick:,
  onClose:)` on Linux desktops (the freedesktop notification service through GLib, loaded at
  runtime). See docs/modules.md, "The notifications module".
- **Tray** (`modules: [tray]`): `Tray::show($icon, $tooltip, onClick:)` with a menu (`item()`,
  `separator()`), on Linux desktops with a StatusNotifierItem host (KDE, XFCE, GNOME with the
  AppIndicator extension). With `Window::hide()` an app keeps running in the tray when its window
  is closed. See docs/modules.md, "The tray module".
- **Uploads in the http module:** `RageKit\Http\Multipart` builds a `multipart/form-data` body
  (fields and files, any bytes), sent with `Request::multipart()`.
- **Recording in the audio module:** `Recorder::start(onLevel:, onFull:)` / `stop($path)` records a
  voice note (16 kHz mono WAV, up to 61 s) and returns a `Recording` with its length and a 48-bar
  waveform; `Sound::speed()` plays faster or slower. See docs/modules.md, "Recording".

### Fixed

- **`<Text variant="code">` is monospace now** in both kits: they ship JetBrains Mono (SIL OFL,
  fetched by the build, embedded), since Slint doesn't resolve the generic `monospace` family.
- **A wrapping `<Text>` under `@if` in a `<View>`** got the height of one line, so its View came out
  too short (a chat bubble's last lines spilled out). Slint's flexbox measures what is under an `if`
  without its width; such a Text is now always there, hidden and emptied, and an empty `<Text>`
  takes no room in both kits.
- **Windows: audio started before the first window** (e.g. in `App::start()`) no longer crashes the
  app: miniaudio now initialises COM apartment-threaded, as the window system needs on that thread.
- **`ragekit eject`** lists every file the build fetches for a kit (now also its font) for
  `.gitignore`.
- An app that ends without running its event loop (a second launch handing over to the running
  one) no longer crashes on exit: the host released PHP closures after PHP had shut down.

### Changed

- **Backends:** `RageKit\Backend` gains `startTimer()`/`stopTimer()` (ticks come back as
  `Events::deliver('@timer', $id, 'tick', '')`), `setVisible()`, `raise()`, `links()`,
  `claimInstance()`, `registerLink()`, `openUrl()`, `utcOffset()` and `cacheDir()`. The Slint bridge exports
  `rk_timer_*`, `rk_links_*`, `rk_open_url`, `rk_utc_offset`, `rk_window_set_visible` and
  `rk_window_raise`; the dev protocol has `timer-start`/`timer-stop`, `hide`/`show` (and a
  headless-only `advance <ms>` control, since Slint's testing backend mocks time).
- **The core element contract:** `Entry` gains the event `onSubmit`; `Textarea` gains `maxRows` and
  `onSubmit: { callback: submitted, enables: submit-on-return }` (a new `kit.yml` event option:
  using the event sets that bool property). A kit of your own should add them (see the shadcn and
  Material kits); templates that use them otherwise fail to build with that kit. New core element
  `ContextMenu` (see docs/kits.md); a kit without it falls back to Material's. A kit's `Text`
  should take no room when its text is empty (the compiler hides a `<Text>` under `@if` in a
  `<View>` that way).

## [0.6.0] - 2026-10-25

Lists of objects in templates (`RageKit\Collection`) with an image per row, TypePHP 0.9.5, and
Windows fixes. Nothing changes for 0.5 apps, except: run `ragekit setup` again (new TypePHP), and
remove a `maxWidth` you added to wrapping Views as a workaround (it still works, it's just not
needed). Bridges and kits: `rk::Instance` gained `set_rows()` (a no-op by default) and the bridge
exports `rk_rows_*`.

### Added

- **Lists of objects in templates.** A `RageKit\Collection` subclass names its item class in
  `const OF`; `@foreach ($devices as $device)` then reads the items' typed members:
  `{{ $device->name }}`, `{{ $device->label() }}`, in text, attributes, `@if` and handler
  arguments, checked at build time. Collections work as screen, window and store members;
  `count($devices)` counts them. Change them with `add()`, `[] =`, `set()`, `remove()`, `clear()`.
  Only rows that changed are redrawn. `ragekit dev` keeps collections across PHP restarts.
- **Images inside `@foreach`.** `<Image source="{{ $device->image }}">` and
  `@foreach ($photos as $photo) <Image source="{{ $photo }}" />` show each row's own image,
  resolved like single bound images (registered assets, files, web images downloaded once and
  cached), with `fallback` per row.

### Fixed

- **A wrapping `<View>` (`flexWrap: 'wrap'`) no longer caps the window at one child's width.**
  Slint's wrapping flexbox reported a maximum width of about one item, so a list of 440 px cards
  kept a 940 px window at 472 px. A wrapping View without a `width`/`maxWidth` of its own now grows
  with the window; the `maxWidth: 10000` workaround can go.
- **Nano builds on Windows (MSVC) link again** with TypePHP 0.9.5: `ragekit setup` applies a php-nano
  patch on Windows (SHA-3 config, CRC32 and ReflectionFiber code Nano doesn't build). Run
  `ragekit setup` again.
- **Windows normal builds copy PHP's DLLs next to the executable** (`php8ts.dll`, `phpx.dll`,
  `libmpdec`, `gmp`, `mpfr`) from the installed TypePHP release, on every build. The app now starts
  without PHP on PATH, and a copy left from an older TypePHP no longer wins over the new one (that
  showed as a missing entry point such as `?empty_string@php@@…` after updating).

### Changed

- **TypePHP 0.9.5.** `ragekit setup` now installs TypePHP v0.9.5 (was v0.9.4 plus 8 commits); run
  `ragekit setup` again after updating. Among its fixes: writes through a property to an
  `ArrayAccess` object (`$this->items[] = $x`) now call `offsetSet()` instead of replacing the
  object with an array, and tpc creates the output folder itself.

## [0.5.1] - 2026-10-24

The dev shell on Windows: `ragekit dev` (hot reload) now works there too. Nothing changes for
0.5 apps.

### Added

- **`ragekit dev` on Windows.** The dev shell now builds with MSVC and runs there: hot reload,
  PHP restarts with state restored, and native modules (loaded with `LoadLibrary`).

### Changed

- The dev shell talks to the app's PHP and to `ragekit dev` over 127.0.0.1 (a one-time token
  passed in the environment) instead of inherited fds 3 and 4, on every OS. Nothing changes for
  apps; a custom dev runtime opens the link with `RageKit\Slint\Dev\Channel::connect()`.

### Fixed

- Windows: detecting MSVC a second time in one process (vcvars printing `PATH` where the
  environment had `Path`) left the old `Path` in place, so `cl.exe` wasn't found.

## [0.5.0] - 2026-10-24

Images from PHP: registered assets, files and web images behind the same `source`. Nothing changes
for 0.4 apps; kits with an `image` prop and custom bridges see the additions under Changed.

### Added

- **Images from PHP** (docs/templates.md, "Image"): `source="{{ $cover }}"` shows whatever a string
  property, method or `$store` value holds while the app runs: a registered image, a file, or an
  `http(s)://` URL, downloaded in the background (http module) and cached in the user's cache
  folder. `fallback="…"` is shown while a bound image is empty, loading or failed.
- **Registered images:** `App::assets()` returns classes of path constants (`['images' =>
  Images::class]`); templates show them as `$assets->images->logo`, the build checks and embeds
  them, and `Images::LOGO` in PHP switches a bound image to the embedded copy.
  `ragekit make:assets Images` creates such a class.
- demo/fetch shows the repository owner's avatar.

### Changed

- **Kits:** `image` props can be bound (`in property <image>` set from PHP), and
  `source="{name}"` (the old spelling) now says to write `{{ $name }}`.
- **Bridge C API:** `rk_set_image_asset`, `rk_set_image_file`, `rk_cache_dir`; generated window
  instances implement `set_image()` (and `asset()` when the app registers images).

## [0.4.0] - 2026-10-24

Generators for screens, windows, components, stores, services and flows, templates that find
themselves, and two crash fixes. Nothing changes for 0.3 apps; a custom backend implements one new
method (`printError()`, see Changed).

### Added

- **Generators:** `ragekit make:screen`, `make:window`, `make:component`, `make:store`,
  `make:service` and `make:flow` create a class (and, for screens, windows and components, its
  `.rk` template) in the recommended folders (`src/Screens`, `src/Windows`, `src/Stores`, …).
  `make:store` also adds the store to the app's root store. `ragekit stub:publish` copies the
  stubs into the app's `stubs/` so it can change what `make:` writes. Docs: docs/make.md.
- **Templates find themselves:** a screen, window or component without `template()` uses
  `templates/<its path under src/>.rk`, e.g. `templates/Screens/LoginScreen.rk` for
  `src/Screens/LoginScreen.php`. Overriding `template()` still works.
- **`App::uncaughtException()`:** where exceptions nobody caught in a handler or a module event
  end up. By default they're printed to stderr; override it to show or log them.

### Fixed

- An exception a click handler or a module event's callback didn't catch ended the app ("Fatal
  error" in normal builds, a segfault in Nano builds). It's now printed and the app keeps running.
- An app could crash on exit while a sound was playing: the audio module freed its sounds while
  miniaudio's audio thread was still mixing them. It now shuts the engine down first.

### Changed

- **Backends:** `RageKit\Backend` gains `printError(string $line)` (the Slint backend writes to
  stderr through the bridge's new `rk_print_error`, since Nano PHP has no `STDERR`).

## [0.3.0] - 2026-10-24

The app gets a shape: an app class you extend, a `Window` object per OS window, and app-wide state
in stores. This release breaks 0.2 apps; "Upgrading from 0.2" below lists every change.

### Added

- **The app class.** Apps extend `RageKit\App`: `firstScreen()` names the main window's first
  screen, `title()`, `width()` and `height()` its title and size, `createStore()` the app's state
  and `start()` runs once the main window is open. `main()` becomes `(new MyApp())->run()`.
  `$this->main()` is the main window.
- **Stores** (docs/state.md): `RageKit\RootStore` holds the app's stores (`RageKit\Store`), each a
  typed public property. PHP reads them typed as `AppStore::get()->session`; templates of screens
  and windows read `{{ $store->session->userName }}` and `{{ $store->session->signedIn() }}`, call
  `onClick="$store->session->signOut()"` (with arguments too) and bind inputs two-way to
  `{{ $store->settings->darkMode }}`. Every window showing a store value follows it. Stores tell
  the app what happened with events (`$this->emit('signedOut')`, `->on('signedOut', …)`), so the
  app class turns them into navigation and stores never navigate. All of it is checked at build
  time and compiles in Nano builds. `ragekit dev` keeps the stores across PHP restarts.
- `demo/navigator` signs in: a sign-in screen, the user's name and Sign out in the title bar, and
  the app class resetting the window on `signedIn` / `signedOut`.

### Changed

- **`Window` replaces `Layout`.** Every OS window is a `RageKit\Window`: the plain `Window` keeps
  the OS's title bar, a subclass with a template draws its own (what a layout did). It owns the
  window's navigator (`$window->navigator()`), its toasts, `close()`, `minimize()`,
  `toggleMaximize()`, `$maximized`, and `back()` / `canGoBack()` for a back button.
- **Closing the main window ends the app** and closes the other windows; closing another window
  only closes it. (Before, the app ended when the last window closed.) Apps that should keep
  running override `App::mainWindowClosed()`.
- `App::open()` returns the new `Window` instead of an id.
- The navigator is only the stack (`push`, `back`, `replace`, `reset`, `canGoBack`, `top`, `depth`,
  `stack`); toasts moved to the window.
- `ragekit dev` loads every file that declares a function (main.php) up front, also when it
  declares the app's class too.

### Upgrading from 0.2

- **The app class.** Move what `main()` did into a class: `final class MyApp extends App` with
  `firstScreen()` returning the screen you opened, and `title()`, `width()`, `height()` returning
  what you passed to `open()`. `main()` becomes `(new MyApp())->run();`. `new App()` no longer works
  (`App` is abstract).
- **Layout → Window.** `extends Layout` → `extends Window`, `use RageKit\Layout` →
  `use RageKit\Window`, and in screens `public static function layout(): string` →
  `public static function window(): string`. A screen that returned `''` from `layout()` drops the
  method (the default is `Window::class`). Templates stay as they are.
- In a screen, `$this->layout` is gone: use `$this->currentWindow()`.
- `App::open()` returns a `Window`; `App::close($id)` is gone: `$window->close()`.
- A window that should outlive the main window can't anymore unless the app overrides
  `mainWindowClosed()`; e.g. counter-slint's About closes with the main window now.
- `$store` is reserved in templates: rename a screen property or a loop variable called `store`.
- Kits, modules, `.rk` syntax and `project.yml` are unchanged.

## [0.2.0] - 2026-10-22

### Added

- The `http` module: HTTP and HTTPS requests on a worker thread, so the window never waits
  (`RageKit\Http\Http::get($url)->send(fn (Response $r) => …)`), with headers, bodies, timeouts,
  downloads to a file with progress, and cancelling. Works in Nano builds. Linux uses libcurl
  (building needs `libcurl4-openssl-dev`), Windows WinHTTP. Example: `demo/fetch`.
- **Rageblade** templates: a Blade-flavoured syntax in `.rk` files, compiled ahead of time like
  the rest: `{{ expressions }}` (a strict, typed PHP subset: properties, methods, constants,
  arithmetic, comparisons, logic, ternaries, `count()`), `@foreach ($list as $i => $item)`,
  `@if`/`@elseif`/`@else`, and handlers with expression arguments (`onClick="move($i, 1)"`).
  The older syntax (`{name}`, `each=`, `when=`) still builds; `each=`/`when=` print a hint.
- **Styles, React Native's way:** a `STYLES` constant with React Native's property names,
  `style="card row"`, conditional styles with `@style(['selected' => $cond])`, inline style
  attributes that take expressions (`width="{{ $p * 200 }}"`), and `transition` to animate style
  changes. Kit elements take the outer-box styles (size, margin, flex, position, opacity; Label
  also text styles).
- **`<View>`:** React Native's box: background, border, corners, clip and shadow around a flexbox
  layout (direction, wrap, justify/align, gap, padding), with `position: 'absolute'` children for
  corners and overlays. A root `<View>` fills the window. The demos use Rageblade now, and
  kitchen-sink's Layout tab shows View, wrapping, a corner badge and a styled selectable list.
- `ragekit eject <kit> [name]` copies a kit (shadcn, material, or a Composer kit) into the app's
  `kits/` folder with its components renamed, and switches `project.yml` to it, so the app can
  change how elements are drawn. `ragekit eject` lists the kits.
- `<Dialog open="{{ $confirmDelete }}" title="…">`: a dialog over the whole window, shown while a
  bool property is true; a click outside it or Esc closes it.
- `$this->toast('Saved')` in a screen or layout shows a message in the window's bottom-right
  corner for about 3 seconds.
- `<DropdownMenu text="⋯">` with `<MenuItem text="…" onClick="…" />`s: a button that opens a menu;
  each item calls its own handler.
- `<Text variant="h1">Settings</Text>`: React Native's Text with shadcn's typography variants (`h1`
  to `h4`, `p`, `lead`, `large`, `small`, `muted`, `code`, `blockquote`); the text is the element's
  content, `{{ expressions }}` included. `Label` is unchanged.
- **Navigator:** a window holds a stack of screens. `$this->navigator()->push(new PhotosScreen($album))`
  shows the next screen in the same window, `back()`, `replace()` and `reset()` move around, and a
  covered screen keeps its state. Layouts get `back()` / `canGoBack()` for a back button; Alt+Left
  goes back too. `shown()` / `hidden()` hooks on Screen. Screens sharing a layout compile into one
  Slint window component (a page each); `ragekit dev` keeps the whole stack across PHP restarts.
  Toasts now belong to the window, so they stay up across navigation. Example: `demo/navigator`,
  docs: docs/navigation.md.
- Navigation core elements `Sidebar`, `NavList` (two-way `selected`), `Breadcrumb` (`onSelect`
  calls the handler with the clicked item), `Pagination` (two-way `page`) and `<Accordion>` with
  `<Section>`s (one open at a time), in shadcn and Material; kitchen-sink's new Navigation tab
  shows them. Kit events can now pass a value: `onSelect: { callback: selected, value: string }`.
- Core elements `Switch`, `Textarea`, `RadioGroup`, `Toggle`, `Badge`, `Avatar`, `Alert`,
  `Skeleton` and `Spinner`, in the shadcn and Material kits. `demo/kitchen-sink` shows them in two
  new tabs and has its own title bar.
- Layouts: `RageKit\Layout` frames screens that name it in `layout()`, with its own template
  (`<Content />` marks the screen), state and handlers, and a context interface the screens
  implement (`{context.title}`). Such windows are frameless: `<WindowDrag>` moves the window
  (double-click maximises), `<WindowControls />` adds the kit's minimise, maximise and close
  buttons, and the edges resize. On Linux the app moves and resizes the window itself (no window
  manager snapping) and these apps run on XWayland in a Wayland session (`RAGEKIT_WAYLAND=1` keeps
  Wayland). On Windows the OS moves and resizes the window (with snapping). Example:
  `demo/titlebar`.

### Upgrading from 0.1

- Templates written for 0.1 still build: `{name}`, `each=` and `when=` work and print a hint
  pointing to `{{ }}`, `@foreach` and `@if`.
- New methods on the base classes: `Screen` has `shown()`, `hidden()` and `navigator()`, `Layout`
  has `back()` and `canGoBack()`. A screen or layout of yours with a method of one of those names
  (and another signature) must rename it.
- Kits written for 0.1 keep working: core elements they don't provide (Text, Dialog, DropdownMenu,
  the navigation elements, toasts) fall back to Material's. A kit that wants to offer them follows
  the contract in docs/kits.md.

## [0.1.2] - 2026-10-19

### Added

- Windows: `install-build-tools.ps1` installs Visual Studio 2022 Build Tools with the C++
  workload (or adds the workload to an existing install, or finishes an interrupted one).
  `ragekit setup` offers to run it when they're missing, and the "Build Tools not found" error
  points to it. Apps can ask during `composer create-project` with the Composer hook
  `RageKit\Cli\Composer\Hooks::offerBuildTools` (the starter does).

### Fixed

- Windows: `setup.ps1` in a git clone of RageKit failed with "php-nano-core-dependency.patch
  doesn't fit": Git for Windows had checked the patch out with CRLF line endings. Patches are now
  applied with LF line endings, setup's TypePHP checkout ignores the user's line-ending conversion,
  and `.gitattributes` keeps patch files LF.

## [0.1.1] - 2026-10-18

### Fixed

- Windows: `ragekit setup` failed with "could not start composer". Tools installed as `.bat` or
  `.cmd` files (like Composer) are now found on PATH.
- Windows: normal (non-Nano) builds failed with "phpx library not found". They now link PHPX from
  the TypePHP release `ragekit setup` installs.

## [0.1.0] - 2026-10-18

The first release. Experimental: Linux is where it's built and tested, Windows works but
is tested less, macOS isn't supported yet.

### Apps

- Screens and components as PHP classes (public properties are state, public methods are
  handlers), each with a `.rk` template; `App::open()` for multiple windows.
- Templates: `VStack`/`HStack`, bindings (`{count}`, computed methods), two-way inputs, `when` and
  `each`, child components with props, `<Tabs>`.
- Core elements every kit accepts: Label, Button, Entry, Checkbox, Slider, Select, Image,
  Progress, Card, Separator.
- Kits: `material` (Slint's Material 3 library) and `shadcn`; kits in the app (`kits/`) and in
  Composer packages; `image` props embedded at build time.
- Native modules (runtime-loaded C++ libraries with a generated PHP API), starting with `audio`
  (WAV, FLAC, MP3 via miniaudio); events from native threads; `assets:` copied next to the
  executable.

### Building

- `ragekit build` / `run`: templates compiled ahead of time to Slint and C++, PHP compiled by
  TypePHP; normal builds or Nano builds (`nano: true` or `--nano`, a stripped-down PHP runtime
  compiled into the executable); renderer choice (`software`, `femtovg`, `skia`).
- `ragekit dev`: hot reload of templates, kits, images and PHP with screen state kept (Linux).
- `ragekit setup` installs the pinned TypePHP and Slint (shared per user, one folder per set of
  pins; `--prune` deletes the ones of other versions); `ragekit doctor` checks everything a build
  needs.
- Starter app: `composer create-project ragekit/starter`.

### Known limits

- TypePHP compiles a subset of PHP; code that runs in `ragekit dev` can still fail to build.
- Windows: normal builds don't copy PHP's DLLs next to the executable; `ragekit dev` is Linux-only,
  and native modules are less tested there.
- Normal builds on Linux compile a private PHP once (~10 minutes) unless PHP's embed library is
  installed (`libphp8.4-embed`, plus `php8.4-dev`, `cmake`, `libgmp-dev` and `libmpfr-dev`).
- No networking in Nano builds; PHP runs on the UI thread.
- Apps built with RageKit are GPLv3 when distributed (see THIRD_PARTY_NOTICES.md).
