<?php

declare(strict_types=1);

namespace RageKit\Cli\Slint;

use RageKit\Cli\Kits\KitTheme;
use RageKit\Cli\RageKitException;

/**
 * project.yml `ragekit: { theme: … }`: either the scheme windows start with (`light`, `dark`,
 * `system`; until RageKit\Theme::set()), or a map `{ scheme?, light?: {name: colour}, dark?: {…} }`.
 * A kit colour name (KitTheme::NAMES) in light/dark overrides it in that scheme (one scheme is
 * fine); any other name is an app colour and needs both. Unset scheme: the kit's (kit.yml
 * `theme: { default: … }`).
 */
final class ThemeConfig
{
    public const SCHEMES = ['light', 'dark', 'system'];

    private const FORMS = 'theme must be light, dark or system, or a map with scheme, light and dark';

    /**
     * @param string                $scheme 'light', 'dark', 'system', or '' for the kit's default
     * @param array<string, string> $light  colour name → Slint colour literal, for the light scheme
     * @param array<string, string> $dark   the same for the dark scheme
     */
    public function __construct(
        public readonly string $scheme = '',
        public readonly array $light = [],
        public readonly array $dark = [],
    ) {
    }

    public static function fromOption(mixed $value): self
    {
        if ($value === null) {
            return new self();
        }
        if (is_string($value)) {
            return new self(self::scheme($value));
        }
        if (!is_array($value) || array_is_list($value) && $value !== []
            || array_diff(array_keys($value), ['scheme', 'light', 'dark']) !== []) {
            throw new RageKitException(self::FORMS);
        }
        $config = new self(
            isset($value['scheme']) ? self::scheme($value['scheme']) : '',
            self::colours($value['light'] ?? [], 'light'),
            self::colours($value['dark'] ?? [], 'dark'),
        );
        foreach ($config->appNames() as $name) {
            foreach (['light', 'dark'] as $scheme) {
                if (!isset($config->$scheme[$name])) {
                    $other = $scheme === 'light' ? 'dark' : 'light';
                    throw new RageKitException("theme: '$name' is set for $other only; an app colour needs both light and dark");
                }
            }
        }
        return $config;
    }

    private static function scheme(mixed $value): string
    {
        if (!is_string($value) || !in_array($value, self::SCHEMES, true)) {
            throw new RageKitException(self::FORMS);
        }
        return $value;
    }

    /** @return array<string, string> */
    private static function colours(mixed $raw, string $scheme): array
    {
        if ($raw === null) {
            return [];
        }
        if (!is_array($raw) || array_is_list($raw) && $raw !== []) {
            throw new RageKitException("theme.$scheme must be a map of colour names to colours, e.g. { primary: '#0096a1' }");
        }
        $colours = [];
        foreach ($raw as $name => $value) {
            $name = (string) $name;
            if (preg_match('/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/', $name) !== 1) {
                throw new RageKitException("theme.$scheme: '$name' isn't a usable colour name (lowercase letters, digits and -)");
            }
            if (str_starts_with($name, 'has-')) {
                throw new RageKitException("theme.$scheme: '$name': colour names can't start with has- (RkBrand uses has-<name>)");
            }
            if ($value === null) {
                // An unquoted #colour starts a YAML comment, so the value arrives empty.
                throw new RageKitException("theme.$scheme.$name isn't a colour (quote #colours in YAML: '#0096a1')");
            }
            $colours[$name] = StyleResolver::colorLiteral($value)
                ?? throw new RageKitException("theme.$scheme.$name: '" . (is_scalar($value) ? $value : gettype($value)) . "' " . StyleResolver::NOT_A_COLOR);
        }
        return $colours;
    }

    /** @return list<string> the app's own colour names (not in the kit contract), first-seen order */
    public function appNames(): array
    {
        return array_values(array_diff(array_unique([...array_keys($this->light), ...array_keys($this->dark)]), KitTheme::NAMES));
    }

    /** The scheme windows start with: this one, else the kit's default. */
    public function resolve(string $kitDefault): string
    {
        return $this->scheme !== '' ? $this->scheme : $kitDefault;
    }

    /** That scheme as the bridge takes it (rk-theme): 0 system, 1 light, 2 dark. */
    public function wire(string $kitDefault): int
    {
        return match ($this->resolve($kitDefault)) {
            'light' => 1,
            'dark' => 2,
            default => 0,
        };
    }
}
