<?php

declare(strict_types=1);

namespace RageKit\Cli\Slint;

use RageKit\Cli\Kits\KitTheme;

/**
 * The colour names app styles may use as 'theme.<name>' (StyleResolver::color()) and the Slint
 * expression each one is: a kit name is the kit's colour (kit.yml `theme: colors:`) unless
 * project.yml overrides it in the scheme shown now (RkBrand.has-<name>); an app name is
 * RkBrand.<name>. Both follow the window's scheme. Records whether a kit name was used: app.slint
 * then imports the globals the kit's expressions read (KitTheme::globals()).
 */
final class ThemeColors
{
    private bool $usedKitColours = false;

    /**
     * @param string        $kit      the active kit's name (for errors)
     * @param KitTheme|null $theme    its kit.yml `theme:` (null: the kit has no colour names)
     * @param list<string>  $appNames project.yml's own colour names (ThemeConfig::appNames())
     */
    public function __construct(
        private readonly string $kit = '',
        private readonly ?KitTheme $theme = null,
        private readonly array $appNames = [],
    ) {
    }

    /** The Slint expression for a colour name, or null when there's no such name. */
    public function expression(string $name): ?string
    {
        if (in_array($name, $this->appNames, true)) {
            return "RkBrand.$name";
        }
        $colour = $this->theme?->colors[$name] ?? null;
        if ($colour === null) {
            return null;
        }
        $this->usedKitColours = true;
        return "(RkBrand.has-$name ? RkBrand.$name : $colour)";
    }

    /** @return list<string> every name expression() knows: the kit's, then the app's */
    public function names(): array
    {
        return [...array_keys($this->theme?->colors ?? []), ...$this->appNames];
    }

    public function kitName(): string
    {
        return $this->kit;
    }

    /** Whether the kit has colour names at all (kit.yml `theme: colors:`). */
    public function kitHasColours(): bool
    {
        return ($this->theme?->colors ?? []) !== [];
    }

    /** @return list<string> the globals app.slint must import from the kit's entry ([] until a kit name is used) */
    public function kitGlobals(): array
    {
        return $this->usedKitColours ? $this->theme?->globals() ?? [] : [];
    }
}
