<?php

declare(strict_types=1);

namespace RageKit\Tests\Slint;

use PHPUnit\Framework\TestCase;
use RageKit\Cli\Kits\KitRegistry;
use RageKit\Cli\Kits\KitTheme;
use RageKit\Cli\RageKitException;
use RageKit\Cli\Slint\BinderEmitter;
use RageKit\Cli\Slint\CompiledViews;
use RageKit\Cli\Slint\ScreensJson;
use RageKit\Cli\Slint\SlintCompiler;
use RageKit\Cli\Slint\ThemeConfig;
use RageKit\Cli\Templates\ClassInfo;
use RageKit\Tests\Support\Fetched;
use RageKit\Tests\Support\InstalledToolchain;

/** The scheme every window starts with (project.yml `theme:`, else the kit's) and the properties RageKit\Theme drives. */
final class ThemeCompileTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rk-theme-' . uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    private function compile(string $kit, ?ThemeConfig $theme = null, ?KitRegistry $kits = null): CompiledViews
    {
        file_put_contents("$this->dir/S.rk", '<VStack><Label text="hi" /><Button text="Go" onClick="go" /></VStack>');
        $class = new ClassInfo('Demo\S', 'S', "$this->dir/S.php", true, "$this->dir/S.rk", handlers: ['go' => []]);
        $root = (string) realpath(self::ROOT);
        $kits ??= KitRegistry::load(["$root/kits/material/kit.yml", "$root/kits/shadcn/kit.yml"], $root);
        return (new SlintCompiler($kits, $kit, theme: $theme ?? ThemeConfig::fromOption(null)))->compile(['Demo\S' => $class]);
    }

    public function testWindowCarriesThemeProperties(): void
    {
        $dark = $this->compile('material', ThemeConfig::fromOption('dark'));
        self::assertStringContainsString('in property <int> rk-theme: 2;', $dark->slint);
        self::assertStringContainsString('out property <bool> rk-dark:', $dark->slint);
        self::assertStringContainsString('in property <int> rk-os-scheme;', $dark->slint);
        self::assertStringContainsString('root.action(-4, root.rk-dark ? "1" : "0");', $dark->slint);
        self::assertStringContainsString('import { Palette } from "std-widgets.slint";', $dark->slint);
        // One source of truth for what the window shows: the generated library's RkScheme.
        self::assertStringContainsString('import { RkScheme, RkBrand } from "@ragekit-theme";', $dark->slint);
        self::assertStringContainsString('out property <bool> rk-dark: RkScheme.dark;', $dark->slint);
        self::assertSame('dark', $dark->theme);

        // Unset: the kit's default (kit.yml theme: default).
        $material = $this->compile('material');
        self::assertStringContainsString('in property <int> rk-theme: 0;', $material->slint);
        self::assertSame('system', $material->theme);
        $shadcn = $this->compile('shadcn');
        self::assertStringContainsString('in property <int> rk-theme: 2;', $shadcn->slint);
        self::assertSame('dark', $shadcn->theme);
        self::assertStringContainsString('in property <int> rk-theme: 1;', $this->compile('shadcn', ThemeConfig::fromOption('light'))->slint);

        // Unknown OS scheme (no preference): Material shows light, shadcn dark.
        self::assertMatchesRegularExpression('/dark: .*ColorScheme\.unknown && false/', $material->themeSlint);
        self::assertMatchesRegularExpression('/dark: .*ColorScheme\.unknown && true/', $shadcn->themeSlint);
    }

    public function testKitThemeDefaults(): void
    {
        $root = (string) realpath(self::ROOT);
        $kits = KitRegistry::load(["$root/kits/material/kit.yml", "$root/kits/shadcn/kit.yml"], $root);
        self::assertSame(['system', 'light'], [$kits->get('material')->theme?->default, $kits->get('material')->theme?->unknown]);
        self::assertSame(['dark', 'dark'], [$kits->get('shadcn')->theme?->default, $kits->get('shadcn')->theme?->unknown]);

        // A kit without theme: (an ejected 0.10 kit) follows the OS, light when it has no preference.
        $kitDir = "$this->dir/bare";
        mkdir($kitDir);
        foreach (glob("$root/kits/shadcn/*") ?: [] as $f) {
            if (is_file($f)) {
                copy($f, "$kitDir/" . basename($f));
            }
        }
        $yml = (string) preg_replace('/^theme:.*\n(?:  .*\n)*/m', '', (string) file_get_contents("$root/kits/shadcn/kit.yml"));
        file_put_contents("$kitDir/kit.yml", str_replace('name: shadcn', 'name: bare', $yml));
        $bare = KitRegistry::load(["$kitDir/kit.yml", "$root/kits/material/kit.yml"], $root);
        self::assertNull($bare->get('bare')->theme);
        $out = $this->compile('bare', null, $bare);
        self::assertStringContainsString('in property <int> rk-theme: 0;', $out->slint);
        self::assertMatchesRegularExpression('/dark: .*ColorScheme\.unknown && false/', $out->themeSlint);
    }

    public function testBuildSchemeReachesTheBinderAndScreensJson(): void
    {
        $out = $this->compile('shadcn');
        self::assertStringContainsString("public static function theme(): string\n    {\n        return 'dark';", BinderEmitter::emit($out->windows, theme: $out->theme));
        self::assertSame('dark', json_decode(ScreensJson::emit($out->windows, $out->theme), true)['theme']);
    }

    public function testThemeOptionErrors(): void
    {
        self::assertSame('', ThemeConfig::fromOption(null)->scheme);
        self::assertSame(2, ThemeConfig::fromOption(null)->wire('dark'));
        self::assertSame(0, ThemeConfig::fromOption('system')->wire('dark'));
        self::assertSame(1, ThemeConfig::fromOption('light')->wire('system'));
        $this->expectException(RageKitException::class);
        $this->expectExceptionMessage('theme must be light, dark or system');
        ThemeConfig::fromOption('blue');
    }

    public function testKitThemeErrors(): void
    {
        $this->expectException(RageKitException::class);
        $this->expectExceptionMessage('kit.yml: theme: default must be light, dark or system');
        KitTheme::fromArray(['default' => 'blue'], 'kit.yml');
    }

    public function testSlintAcceptsTheWindowWithBothKits(): void
    {
        $compiler = InstalledToolchain::slintHome() . '/bin/slint-compiler';
        if (!is_file($compiler) || !Fetched::kit('material')) {
            self::markTestSkipped('needs the Slint toolchain and Slint\'s Material library');
        }
        foreach (['shadcn' => null, 'material' => ThemeConfig::fromOption('light')] as $kit => $theme) {
            $out = $this->compile($kit, $theme);
            file_put_contents("$this->dir/app.slint", $out->slint);
            $command = [$compiler, "$this->dir/app.slint", '-f', 'cpp', '-o', "$this->dir/app.h"];
            foreach ($out->librariesIn(dirname($command[1])) as $name => $path) {
                array_push($command, '-L', "$name=$path");
            }
            $lines = [];
            exec(implode(' ', array_map('escapeshellarg', $command)) . ' 2>&1', $lines, $code);
            self::assertSame(0, $code, "$kit:\n" . implode("\n", $lines));
            self::assertStringContainsString('set_rk_theme', (string) file_get_contents("$this->dir/app.h"));
        }
    }
}
