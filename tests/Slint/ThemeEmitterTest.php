<?php

declare(strict_types=1);

namespace RageKit\Tests\Slint;

use PHPUnit\Framework\TestCase;
use RageKit\Cli\Kits\KitTheme;
use RageKit\Cli\Slint\ThemeConfig;
use RageKit\Cli\Slint\ThemeEmitter;
use RageKit\Tests\Support\InstalledToolchain;

/** The generated library @ragekit-theme: RkScheme (the scheme a window shows) and RkBrand (project.yml colours). */
final class ThemeEmitterTest extends TestCase
{
    private static function config(): ThemeConfig
    {
        return ThemeConfig::fromOption([
            'light' => ['primary' => '#0096a1', 'success' => '#16a34a'],
            'dark' => ['success' => '#22c55e'],
        ]);
    }

    public function testOverrideAndAppName(): void
    {
        $slint = ThemeEmitter::emit(self::config(), new KitTheme('dark', 'dark'));
        self::assertStringContainsString('export global RkScheme {', $slint);
        self::assertStringContainsString('out property <bool> dark: Palette.color-scheme == ColorScheme.dark || (Palette.color-scheme == ColorScheme.unknown && true);', $slint);
        self::assertStringContainsString('export global RkBrand {', $slint);
        // primary: overridden for light only.
        self::assertStringContainsString('out property <bool> has-primary: !RkScheme.dark;', $slint);
        self::assertStringContainsString('out property <color> primary: RkScheme.dark ? transparent : #0096a1;', $slint);
        // Not overridden.
        self::assertStringContainsString('out property <bool> has-card: false;', $slint);
        self::assertStringContainsString('out property <color> card: transparent;', $slint);
        // App name: both schemes.
        self::assertStringContainsString('out property <bool> has-success: true;', $slint);
        self::assertStringContainsString('out property <color> success: RkScheme.dark ? #22c55e : #16a34a;', $slint);
        foreach (KitTheme::NAMES as $name) {
            self::assertStringContainsString("out property <color> $name:", $slint);
        }

        // A kit without theme: shows light with no preference.
        self::assertStringContainsString('ColorScheme.unknown && false', ThemeEmitter::emit(new ThemeConfig(), null));
    }

    public function testSlintAcceptsIt(): void
    {
        $compiler = InstalledToolchain::slintHome() . '/bin/slint-compiler';
        if (!is_file($compiler)) {
            self::markTestSkipped('needs the Slint toolchain');
        }
        $dir = sys_get_temp_dir() . '/rk-theme-emit-' . uniqid();
        mkdir($dir);
        try {
            file_put_contents("$dir/rk-theme.slint", ThemeEmitter::emit(self::config(), new KitTheme('dark', 'dark')));
            file_put_contents("$dir/app.slint", <<<'SLINT'
                import { RkScheme, RkBrand } from "@ragekit-theme";
                export component App inherits Window {
                    out property <bool> dark: RkScheme.dark;
                    background: RkBrand.has-primary ? RkBrand.primary : RkBrand.success;
                }
                SLINT);
            $command = [$compiler, "$dir/app.slint", '-f', 'cpp', '-o', "$dir/app.h", '-L', "ragekit-theme=$dir/rk-theme.slint"];
            exec(implode(' ', array_map('escapeshellarg', $command)) . ' 2>&1', $lines, $code);
            self::assertSame(0, $code, implode("\n", $lines));
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }
}
