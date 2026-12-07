<?php

declare(strict_types=1);

namespace RageKit\Tests\Kits;

use PHPUnit\Framework\TestCase;
use RageKit\Cli\Kits\KitRegistry;
use RageKit\Cli\Kits\KitTheme;
use RageKit\Cli\RageKitException;

/** kit.yml `theme:` (default, unknown, colors: every contract name → a Slint expression). */
final class KitThemeTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    /** @return array<string, string> */
    private static function colors(): array
    {
        return array_combine(KitTheme::NAMES, array_map(fn(string $n) => "Kit.$n", KitTheme::NAMES));
    }

    public function testParsesTheThemeBlock(): void
    {
        $theme = KitTheme::fromArray(['default' => 'dark', 'unknown' => 'dark', 'colors' => self::colors()], 'kit.yml');
        self::assertSame('dark', $theme->default);
        self::assertSame('dark', $theme->unknown);
        self::assertSame('Kit.card', $theme->colors['card']);
        self::assertSame(KitTheme::NAMES, array_keys($theme->colors));
        self::assertCount(17, KitTheme::NAMES);

        // The shipped kits name every colour.
        $root = (string) realpath(self::ROOT);
        $kits = KitRegistry::load(["$root/kits/material/kit.yml", "$root/kits/shadcn/kit.yml"], $root);
        self::assertSame('Shad.card', $kits->get('shadcn')->theme?->colors['card']);
        self::assertSame('MaterialPalette.surface_container', $kits->get('material')->theme?->colors['card']);
        self::assertEqualsCanonicalizing(KitTheme::NAMES, array_keys($kits->get('material')->theme->colors ?? []));
        self::assertEqualsCanonicalizing(KitTheme::NAMES, array_keys($kits->get('shadcn')->theme->colors ?? []));
    }

    public function testMissingNamesAreListed(): void
    {
        $colors = self::colors();
        unset($colors['card'], $colors['ring']);
        $this->expectException(RageKitException::class);
        $this->expectExceptionMessage('kit.yml: theme.colors is missing: card, ring');
        KitTheme::fromArray(['colors' => $colors], 'kit.yml');
    }

    public function testUnknownColourNameIsAnError(): void
    {
        $this->expectException(RageKitException::class);
        $this->expectExceptionMessage("kit.yml: theme.colors: unknown name 'cards'");
        KitTheme::fromArray(['colors' => [...self::colors(), 'cards' => 'Kit.card']], 'kit.yml');
    }

    public function testKitWithoutThemeHasNull(): void
    {
        $dir = sys_get_temp_dir() . '/rk-kittheme-' . uniqid();
        mkdir($dir);
        try {
            file_put_contents("$dir/kit.yml", "name: bare\nentry: bare.slint\n");
            $kits = KitRegistry::load(["$dir/kit.yml"], (string) realpath(self::ROOT));
            self::assertNull($kits->get('bare')->theme);
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
