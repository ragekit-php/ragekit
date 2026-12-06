<?php

declare(strict_types=1);

namespace RageKit\Cli\Slint;

use RageKit\Cli\RageKitException;

/**
 * project.yml `ragekit: { theme: light | dark | system }`: the scheme windows start with (until
 * RageKit\Theme::set()). Unset: the kit's (kit.yml `theme: { default: … }`).
 */
final class ThemeConfig
{
    public const SCHEMES = ['light', 'dark', 'system'];

    /** 'light', 'dark', 'system', or '' for the kit's default. */
    public function __construct(public readonly string $scheme = '')
    {
    }

    public static function fromOption(mixed $value): self
    {
        if ($value === null) {
            return new self();
        }
        if (!is_string($value) || !in_array($value, self::SCHEMES, true)) {
            throw new RageKitException('theme must be light, dark or system');
        }
        return new self($value);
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
