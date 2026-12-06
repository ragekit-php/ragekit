<?php

namespace RageKit;

/**
 * Light or dark, for every window at once:
 *
 *     Theme::set(Theme::LIGHT);           // or Theme::DARK, or Theme::SYSTEM (follow the OS)
 *     $label = Theme::isDark() ? 'Dark' : 'Light';
 *
 * The scheme applies to every open window and every window opened later; nothing else changes
 * (state and windows stay as they are). Until set(), windows use the build's scheme: project.yml
 * `ragekit: { theme: … }`, else the kit's (shadcn dark, Material system). To keep the user's
 * choice, store it yourself and call set() in createStore(): before the first window opens, so it
 * never shows the other scheme first.
 */
final class Theme
{
    public const LIGHT = 'light';
    public const DARK = 'dark';
    public const SYSTEM = 'system';

    private static ?Backend $backend = null;

    /** What set() chose ('' = nothing yet). */
    private static string $chosen = '';

    /** The build's scheme (RageKit\Generated\Screens::theme(), handed over by the backend). */
    private static string $built = 'system';

    /** What the windows last reported: -1 nothing yet, 0 light, 1 dark. */
    private static int $reported = -1;

    /** @internal App's constructor hands over its backend; a scheme set before reaches it now. */
    public static function attach(?Backend $backend): void
    {
        self::$backend = $backend;
        if ($backend !== null && self::$chosen !== '') {
            $backend->setTheme(self::wire(self::$chosen));
        }
    }

    /** Light, dark or system (follows the OS, live); throws \InvalidArgumentException for anything else. */
    public static function set(string $scheme): void
    {
        $wire = self::wire($scheme);
        self::$chosen = $scheme;
        self::$backend?->setTheme($wire);
    }

    /** What set() chose ('system' included), else the build's scheme. */
    public static function current(): string
    {
        return self::$chosen !== '' ? self::$chosen : self::$built;
    }

    /**
     * Whether the windows show the dark scheme now (with 'system': what the OS asks for). Kept current
     * by the windows, which report every change (an OS switch too) like a click: bindings that read
     * it follow.
     */
    public static function isDark(): bool
    {
        if (self::$reported >= 0) {
            return self::$reported === 1;
        }
        return self::current() === self::DARK;
    }

    /** @internal What set() chose ('' if nothing): dev mode keeps it across a PHP restart. */
    public static function chosen(): string
    {
        return self::$chosen;
    }

    /** @internal The backend hands over the build's scheme (RageKit\Generated\Screens::theme()). */
    public static function builtWith(string $scheme): void
    {
        self::$built = $scheme;
    }

    /** @internal A window reports the scheme it shows (action -4). */
    public static function reported(bool $dark): void
    {
        self::$reported = $dark ? 1 : 0;
    }

    /** @internal Tests: back to the state before any app. */
    public static function reset(): void
    {
        self::$backend = null;
        self::$chosen = '';
        self::$built = 'system';
        self::$reported = -1;
    }

    /** 0 system, 1 light, 2 dark: what the bridge takes. */
    private static function wire(string $scheme): int
    {
        if ($scheme === self::SYSTEM) {
            return 0;
        }
        if ($scheme === self::LIGHT) {
            return 1;
        }
        if ($scheme === self::DARK) {
            return 2;
        }
        throw new \InvalidArgumentException("unknown theme '$scheme' (use light, dark or system)");
    }
}
