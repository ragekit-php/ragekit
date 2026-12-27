<?php

declare(strict_types=1);

namespace RageKit\Tests\Kits;

use PHPUnit\Framework\TestCase;
use RageKit\Cli\Kits\Kit;
use RageKit\Cli\Kits\KitRegistry;
use RageKit\Cli\Kits\KitTheme;
use RageKit\Cli\Slint\ThemeConfig;
use RageKit\Cli\Slint\ThemeEmitter;
use RageKit\Tests\Support\Fetched;
use RageKit\Tests\Support\InstalledToolchain;

/** Both shipped kits draw light and dark and take brand colours (RkBrand) for the contract names. */
final class KitColorsTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    private static function kit(string $name): Kit
    {
        $root = (string) realpath(self::ROOT);
        return KitRegistry::load(["$root/kits/material/kit.yml", "$root/kits/shadcn/kit.yml"], $root)->get($name);
    }

    /** The body of shadcn.slint's `export global Shad { … }`. */
    private static function shadGlobal(string $slint): string
    {
        self::assertSame(1, preg_match('/^export global Shad \{\n(.*?)^\}/ms', $slint, $m));
        return $m[1];
    }

    public function testBothKitsMapEveryName(): void
    {
        foreach (['shadcn', 'material'] as $name) {
            self::assertSame(KitTheme::NAMES, array_keys(self::kit($name)->theme->colors ?? []), $name);
        }
        $shadcn = self::kit('shadcn');
        self::assertSame('dark', $shadcn->theme?->default);
        self::assertSame('dark', $shadcn->theme?->unknown);
        $material = self::kit('material');
        self::assertSame('system', $material->theme?->default);
        self::assertSame('light', $material->theme?->unknown);

        // shadcn: one Shad property per name, mapped 1:1; each follows the scheme and the brand.
        $global = self::shadGlobal((string) file_get_contents(self::ROOT . '/kits/shadcn/shadcn.slint'));
        foreach (KitTheme::NAMES as $name) {
            self::assertSame("Shad.$name", $shadcn->theme?->colors[$name]);
            self::assertMatchesRegularExpression(
                '/out property <color> ' . preg_quote($name, '/') . ': RkBrand\.has-' . preg_quote($name, '/') . ' \? RkBrand\.' . preg_quote($name, '/')
                . ' : \(RkScheme\.dark \? #[0-9a-f]{6} : #[0-9a-f]{6}\);/',
                $global,
                "Shad.$name",
            );
        }
        // Hover shades are derived from their (possibly overridden) base colour.
        foreach (['primary', 'secondary', 'destructive'] as $base) {
            self::assertStringContainsString("out property <color> $base-hover: RkBrand.has-$base ?", $global);
        }
    }

    public function testNoLiteralColoursOutsideShad(): void
    {
        $slint = (string) file_get_contents(self::ROOT . '/kits/shadcn/shadcn.slint');
        $outside = str_replace(self::shadGlobal($slint), '', $slint);
        $bad = [];
        foreach (explode("\n", $outside) as $i => $line) {
            if (preg_match('/#[0-9a-fA-F]{3,8}\b/', $line) && !str_contains($line, '// one value for both schemes')) {
                $bad[] = trim($line);
            }
        }
        self::assertSame([], $bad, 'shadcn.slint: literal colours outside Shad (only shadows and scrims may keep one value)');
    }

    public function testKitsCompileWithAnOverride(): void
    {
        $compiler = InstalledToolchain::slintHome() . '/bin/slint-compiler';
        if (!is_file($compiler)) {
            self::markTestSkipped('needs the Slint toolchain');
        }
        Fetched::kit('material');
        Fetched::kit('shadcn');
        $theme = ThemeConfig::fromOption(['light' => ['primary' => '#0096a1'], 'dark' => ['primary' => '#2cc4cf']]);
        foreach (['shadcn', 'material'] as $name) {
            $kit = self::kit($name);
            self::assertNotNull($kit->theme);
            $dir = sys_get_temp_dir() . "/rk-kit-colors-$name-" . uniqid();
            mkdir($dir);
            try {
                file_put_contents("$dir/rk-theme.slint", ThemeEmitter::emit($theme, $kit->theme));
                // What a window can do with the kit's colours: every expression, evaluated in app.slint
                // with the kit's globals imported from its entry (KitTheme::globals()).
                $props = '';
                foreach ($kit->theme->colors as $color => $expression) {
                    $props .= "    out property <color> c-$color: $expression;\n";
                }
                $globals = implode(', ', $kit->theme->globals());
                self::assertNotSame('', $globals);
                $window = (string) $kit->window;
                // A Badge is drawn by both kits themselves (Material's buttons come from Slint's library).
                $badge = $kit->elements['Badge']->component;
                file_put_contents("$dir/app.slint", "import { $window, $badge, $globals } from \"{$kit->entry}\";\n"
                    . "import { RkScheme, RkBrand } from \"@ragekit-theme\";\n"
                    . "export component App inherits $window {\n$props    $badge { text: \"New\"; }\n}\n");
                $command = [$compiler, "$dir/app.slint", '-f', 'cpp', '-o', "$dir/app.h", '-L', "ragekit-theme=$dir/rk-theme.slint"];
                foreach ($kit->libraries as $library => $path) {
                    array_push($command, '-L', "$library=$path");
                }
                exec(implode(' ', array_map('escapeshellarg', $command)) . ' 2>&1', $lines, $code);
                self::assertSame(0, $code, "$name:\n" . implode("\n", $lines));
                // The brand's dark primary reached the kit's own drawing (Slint folds the literal in).
                self::assertContains(0xff2cc4cf, self::colours((string) file_get_contents("$dir/app.h")), $name);
            } finally {
                exec('rm -rf ' . escapeshellarg($dir));
            }
        }
    }

    /** Text on a coloured surface takes that surface's foreground colour (dark text on red, else). */
    public function testShadcnTextUsesTheForegroundOfItsSurface(): void
    {
        $compiler = InstalledToolchain::slintHome() . '/bin/slint-compiler';
        if (!is_file($compiler)) {
            self::markTestSkipped('needs the Slint toolchain');
        }
        Fetched::kit('shadcn');
        $kit = self::kit('shadcn');
        self::assertNotNull($kit->theme);
        $brand = ['card-foreground' => 0x010203, 'secondary-foreground' => 0x040506, 'accent-foreground' => 0x070809, 'destructive-foreground' => 0x0a0b0c];
        $theme = ThemeConfig::fromOption(['dark' => array_map(fn(int $c) => sprintf('#%06x', $c), $brand)]);
        $expected = [
            'Button' => ['secondary-foreground', 'accent-foreground', 'destructive-foreground'],
            'Badge' => ['secondary-foreground', 'destructive-foreground'],
            'Toggle' => ['secondary-foreground', 'accent-foreground'],
            'Avatar' => ['secondary-foreground'],
            'NavList' => ['secondary-foreground', 'accent-foreground'],
            'Card' => ['card-foreground'],
            'Alert' => ['card-foreground'],
            'Select' => ['card-foreground', 'accent-foreground'],
            'DropdownMenu' => ['card-foreground', 'accent-foreground'],
        ];
        $dir = sys_get_temp_dir() . '/rk-kit-foreground-' . uniqid();
        mkdir($dir);
        try {
            file_put_contents("$dir/rk-theme.slint", ThemeEmitter::emit($theme, $kit->theme));
            $missing = [];
            foreach ($expected as $element => $names) {
                $component = $kit->elements[$element]->component;
                // Bound, or Slint folds the branches of a constant variant or title away.
                $bound = match ($element) {
                    'Button', 'Badge' => 'variant: root.v;',
                    'Card', 'Alert' => 'title: root.v;',
                    default => '',
                };
                file_put_contents("$dir/$element.slint", "import { {$kit->window}, $component } from \"{$kit->entry}\";\n"
                    . "export component App inherits {$kit->window} { in property <string> v; $component { $bound } }\n");
                $command = [$compiler, "$dir/$element.slint", '-f', 'cpp', '-o', "$dir/$element.h", '-L', "ragekit-theme=$dir/rk-theme.slint"];
                $lines = [];
                exec(implode(' ', array_map('escapeshellarg', $command)) . ' 2>&1', $lines, $code);
                self::assertSame(0, $code, "$element:\n" . implode("\n", $lines));
                $colours = self::colours((string) file_get_contents("$dir/$element.h"));
                foreach ($names as $name) {
                    if (!in_array(0xff000000 | $brand[$name], $colours, true)) {
                        $missing[] = "$element: $name";
                    }
                }
            }
            self::assertSame([], $missing);
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }

    /**
     * The colour literals in Slint's generated C++ (`Color::from_argb_encoded(+4.281124047e9)`), as ARGB ints.
     *
     * @return list<int>
     */
    private static function colours(string $header): array
    {
        preg_match_all('/from_argb_encoded\(\+?([0-9.e+]+)\)/', $header, $m);
        return array_map(fn(string $n) => (int) round((float) $n), $m[1]);
    }
}
