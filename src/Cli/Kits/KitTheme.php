<?php

declare(strict_types=1);

namespace RageKit\Cli\Kits;

use RageKit\Cli\RageKitException;

/**
 * kit.yml `theme:`: the scheme apps using the kit start with (`default`: light, dark or system;
 * project.yml `theme:` wins), what the kit shows when neither the app nor the OS has a preference
 * (`unknown`: light or dark), and `colors`: every contract name (NAMES) → the Slint expression
 * for that colour in a window (`card: Shad.card`). A kit without `theme:` follows the OS, shows
 * light then, and has no colour names.
 */
final class KitTheme
{
    /** The colour names every kit provides (shadcn's vocabulary). */
    public const NAMES = [
        'background', 'foreground', 'card', 'card-foreground', 'muted', 'muted-foreground', 'border',
        'input', 'ring', 'primary', 'primary-foreground', 'secondary', 'secondary-foreground', 'accent',
        'accent-foreground', 'destructive', 'destructive-foreground',
    ];

    /**
     * @param array<string, string> $colors contract name → Slint expression, in NAMES order
     */
    public function __construct(
        public readonly string $default = 'system',
        public readonly string $unknown = 'light',
        public readonly array $colors = [],
    ) {
    }

    /**
     * The globals the colour expressions read (`Shad.card` → Shad), to import from the kit's entry
     * wherever the expressions are evaluated (app.slint). RkBrand / RkScheme come from @ragekit-theme.
     *
     * @return list<string>
     */
    public function globals(): array
    {
        $globals = [];
        foreach ($this->colors as $expression) {
            preg_match_all('/(?<![\w.-])([A-Za-z_][\w-]*)\s*\./', $expression, $m);
            foreach ($m[1] as $name) {
                if (!in_array($name, ['RkBrand', 'RkScheme'], true) && !in_array($name, $globals, true)) {
                    $globals[] = $name;
                }
            }
        }
        return $globals;
    }

    public static function fromArray(mixed $raw, string $where): self
    {
        if (!is_array($raw) || array_is_list($raw) && $raw !== []) {
            throw new RageKitException("$where: theme: must be a map (default, unknown, colors)");
        }
        foreach (array_keys($raw) as $key) {
            if (!in_array($key, ['default', 'unknown', 'colors'], true)) {
                throw new RageKitException("$where: theme: unknown key '$key' (use default, unknown, colors)");
            }
        }
        $default = $raw['default'] ?? 'system';
        if (!in_array($default, ['light', 'dark', 'system'], true)) {
            throw new RageKitException("$where: theme: default must be light, dark or system");
        }
        $unknown = $raw['unknown'] ?? 'light';
        if (!in_array($unknown, ['light', 'dark'], true)) {
            throw new RageKitException("$where: theme: unknown must be light or dark");
        }
        return new self($default, $unknown, self::colors($raw['colors'] ?? [], $where));
    }

    /** @return array<string, string> */
    private static function colors(mixed $raw, string $where): array
    {
        if (!is_array($raw) || array_is_list($raw) && $raw !== []) {
            throw new RageKitException("$where: theme.colors must be a map (colour name: Slint expression)");
        }
        foreach ($raw as $name => $expression) {
            if (!in_array($name, self::NAMES, true)) {
                throw new RageKitException("$where: theme.colors: unknown name '$name' (the names: " . implode(', ', self::NAMES) . ')');
            }
            if (!is_string($expression) || trim($expression) === '') {
                throw new RageKitException("$where: theme.colors.$name must be a Slint expression, e.g. Shad.$name");
            }
        }
        $missing = array_values(array_diff(self::NAMES, array_keys($raw)));
        if ($missing !== []) {
            throw new RageKitException("$where: theme.colors is missing: " . implode(', ', $missing));
        }
        $colors = [];
        foreach (self::NAMES as $name) {
            $colors[$name] = trim($raw[$name]);
        }
        return $colors;
    }
}
