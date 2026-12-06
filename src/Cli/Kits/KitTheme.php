<?php

declare(strict_types=1);

namespace RageKit\Cli\Kits;

use RageKit\Cli\RageKitException;

/**
 * kit.yml `theme:`: the scheme apps using the kit start with (`default`: light, dark or system;
 * project.yml `theme:` wins), and what the kit shows when neither the app nor the OS has a preference
 * (`unknown`: light or dark). A kit without `theme:` follows the OS and shows light then.
 */
final class KitTheme
{
    public function __construct(
        public readonly string $default = 'system',
        public readonly string $unknown = 'light',
    ) {
    }

    public static function fromArray(mixed $raw, string $where): self
    {
        if (!is_array($raw) || array_is_list($raw) && $raw !== []) {
            throw new RageKitException("$where: theme: must be a map (default, unknown)");
        }
        foreach (array_keys($raw) as $key) {
            if (!in_array($key, ['default', 'unknown'], true)) {
                throw new RageKitException("$where: theme: unknown key '$key' (use default, unknown)");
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
        return new self($default, $unknown);
    }
}
