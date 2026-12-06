<?php

declare(strict_types=1);

namespace RageKit\Tests\Dev;

use PHPUnit\Framework\TestCase;
use RageKit\Cli\Dev\DevViews;
use RageKit\Cli\Templates\ClassInfo;
use RageKit\Cli\Kits\KitRegistry;
use RageKit\Cli\Templates\ViewProject;

final class DevViewsTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';

    public function testWritesEntriesKitCopiesAndJson(): void
    {
        $out = sys_get_temp_dir() . '/rk-dev-' . uniqid();
        $dir = sys_get_temp_dir() . '/rk-devsrc-' . uniqid();
        mkdir($dir);
        file_put_contents("$dir/S.rk", '<VStack><Label text="{name}" /><Button text="Go" variant="ghost" /></VStack>');
        $class = new ClassInfo('Demo\\S', 'S', "$dir/S.php", true, "$dir/S.rk", ['name' => 'string']);
        $root = (string) realpath(self::ROOT);
        $kits = KitRegistry::load([self::ROOT . '/kits/material/kit.yml', self::ROOT . '/kits/shadcn/kit.yml'], $root);
        $result = DevViews::write(new ViewProject(['Demo\\S' => $class], $kits, 'material', $out, $dir), $out);

        self::assertSame(['rk-screens' => "$out/screens/rk-screens.slint"], $result->entries);
        self::assertSame("export { rk-screens, RkRich, RkEmoji } from \"$out/app.slint\";\n", file_get_contents("$out/screens/rk-screens.slint"));
        $app = (string) file_get_contents("$out/app.slint");
        self::assertStringContainsString("from \"$out/kits/material/rk-material.slint\"", $app);
        self::assertStringContainsString('in property <bool> rk-on-top;', $app);
        $kit = (string) file_get_contents("$out/kits/material/rk-material.slint");
        self::assertStringNotContainsString('"@material"', $kit);
        self::assertStringContainsString("\"$root/kits/material/library/material.slint\"", $kit);
        self::assertSame('S', json_decode((string) file_get_contents($result->screensJson), true)['windows'][0]['pages'][0]['name']);
        self::assertContains("$dir/S.rk", $result->watch);
        self::assertContains("$root/kits/material/rk-material.slint", $result->watch);
        // The generated @ragekit-theme library, its imports made absolute.
        self::assertStringContainsString("import { RkScheme, RkBrand } from \"$out/rk-theme.slint\";", $app);
        self::assertStringNotContainsString('"@ragekit-theme"', $app);
        self::assertStringContainsString('export global RkBrand', (string) file_get_contents("$out/rk-theme.slint"));
        self::assertTrue($result->changed);
        $again = DevViews::write(new ViewProject(['Demo\\S' => $class], $kits, 'material', $out, $dir), $out);
        self::assertFalse($again->changed, 'nothing the shell loads changed');
    }

    public function testKitCopiesImportTheThemeLibraryByPath(): void
    {
        $out = sys_get_temp_dir() . '/rk-dev-' . uniqid();
        $dir = sys_get_temp_dir() . '/rk-devsrc-' . uniqid();
        mkdir("$dir/kits/k", 0777, true);
        file_put_contents("$dir/kits/k/kit.yml", "name: k\nentry: k.slint\nelements:\n  Box:\n    component: KBox\n");
        file_put_contents("$dir/kits/k/k.slint", "import { RkBrand } from \"@ragekit-theme\";\nexport component KBox inherits Rectangle { background: RkBrand.primary; }\n");
        file_put_contents("$dir/S.rk", '<VStack xmlns:k="k"><k:Box /></VStack>');
        $class = new ClassInfo('Demo\\S', 'S', "$dir/S.php", true, "$dir/S.rk");
        $root = (string) realpath(self::ROOT);
        $kits = KitRegistry::load(["$dir/kits/k/kit.yml", self::ROOT . '/kits/material/kit.yml'], $root);
        DevViews::write(new ViewProject(['Demo\\S' => $class], $kits, 'k', $out, $dir), $out);
        self::assertStringContainsString("import { RkBrand } from \"$out/rk-theme.slint\";", (string) file_get_contents("$out/kits/k/k.slint"));
        exec('rm -rf ' . escapeshellarg($dir) . ' ' . escapeshellarg($out));
    }

    /** theme.<name> in a style: app.slint imports the kit's palette global from the kit copy, by path. */
    public function testThemeColoursImportTheKitGlobalFromTheCopy(): void
    {
        $out = sys_get_temp_dir() . '/rk-dev-' . uniqid();
        $dir = sys_get_temp_dir() . '/rk-devsrc-' . uniqid();
        mkdir($dir);
        file_put_contents("$dir/S.rk", '<View style="card"><Label text="x" /></View>');
        $class = new ClassInfo('Demo\\S', 'S', "$dir/S.php", true, "$dir/S.rk", constants: ['STYLES' => ['card' => ['backgroundColor' => 'theme.card']]]);
        $root = (string) realpath(self::ROOT);
        $kits = KitRegistry::load([self::ROOT . '/kits/material/kit.yml', self::ROOT . '/kits/shadcn/kit.yml'], $root);
        DevViews::write(new ViewProject(['Demo\\S' => $class], $kits, 'shadcn', $out, $dir), $out);
        $app = (string) file_get_contents("$out/app.slint");
        self::assertMatchesRegularExpression('/^import \\{[^}]*\\bShad\\b[^}]*\\} from "' . preg_quote("$out/kits/shadcn/shadcn.slint", '/') . '";$/m', $app);
        self::assertStringContainsString('RkBrand.has-card ? RkBrand.card : Shad.card', $app);
        exec('rm -rf ' . escapeshellarg($dir) . ' ' . escapeshellarg($out));
    }
}
