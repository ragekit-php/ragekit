<?php

declare(strict_types=1);

namespace RageKit\Tests\Slint;

use PHPUnit\Framework\TestCase;
use RageKit\Cli\Kits\KitRegistry;
use RageKit\Cli\Slint\CompiledViews;
use RageKit\Cli\Slint\SlintCompiler;
use RageKit\Cli\Slint\ThemeConfig;
use RageKit\Cli\Templates\ClassInfo;
use RageKit\Cli\Templates\TemplateException;
use RageKit\Tests\Support\Fetched;
use RageKit\Tests\Support\InstalledToolchain;

/** 'theme.<name>' in app styles: a kit colour name or an app colour (project.yml theme:), following the scheme. */
final class ThemeStyleTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';
    private const STYLES = [
        'card' => ['backgroundColor' => 'theme.card', 'borderColor' => 'theme.border', 'borderWidth' => 1],
        'ok' => ['color' => 'theme.success'],
        'item' => ['backgroundColor' => 'transparent'],
        'active' => ['backgroundColor' => 'theme.primary'],
        'typo' => ['color' => 'theme.sucess'],
        'plain' => ['backgroundColor' => '#18181b'],
        'keyword' => ['color' => 'theme.in', 'backgroundColor' => 'theme.true'],
    ];
    private const BRAND = [
        'light' => ['primary' => '#0096a1', 'success' => '#16a34a', 'in' => '#111', 'true' => '#222'],
        'dark' => ['primary' => '#2cc4cf', 'success' => '#22c55e', 'in' => '#eee', 'true' => '#ddd'],
    ];
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rk-theme-style-' . uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    /** @param list<ClassInfo> $children */
    private function compile(string $rk, string $kit = 'shadcn', array $children = [], ?KitRegistry $kits = null): CompiledViews
    {
        file_put_contents("$this->dir/S.rk", $rk);
        $class = new ClassInfo('Demo\S', 'S', "$this->dir/S.php", true, "$this->dir/S.rk",
            props: ['on' => 'bool', 'items' => 'list'], constants: ['STYLES' => self::STYLES]);
        $root = (string) realpath(self::ROOT);
        $kits ??= KitRegistry::load(["$root/kits/material/kit.yml", "$root/kits/shadcn/kit.yml"], $root);
        $classes = ['Demo\S' => $class];
        foreach ($children as $child) {
            $classes[$child->name] = $child;
        }
        return (new SlintCompiler($kits, $kit, theme: ThemeConfig::fromOption(self::BRAND)))->compile($classes);
    }

    private function fails(string $rk, string $message, string $kit = 'shadcn', ?KitRegistry $kits = null): void
    {
        try {
            $this->compile($rk, $kit, [], $kits);
            self::fail('expected a template error');
        } catch (TemplateException $e) {
            self::assertStringContainsString($message, $e->getMessage());
        }
    }

    public function testKitNameInAStyle(): void
    {
        $out = $this->compile('<View style="card"><Label text="x" /></View>');
        self::assertStringContainsString('(RkBrand.has-card ? RkBrand.card : Shad.card)', $out->slint);
        self::assertStringContainsString('(RkBrand.has-border ? RkBrand.border : Shad.border)', $out->slint);
        // The kit global the expression reads is imported once, on the kit's existing import line.
        self::assertSame(1, preg_match_all('/^import \{[^}]*\bShad\b[^}]*\} from "[^"]*shadcn\.slint";$/m', $out->slint));
        self::assertSame(1, substr_count($out->slint, 'shadcn.slint";'));

        $material = $this->compile('<View style="card"><Label text="x" /></View>', 'material');
        self::assertStringContainsString('(RkBrand.has-card ? RkBrand.card : MaterialPalette.surface_container)', $material->slint);
        self::assertMatchesRegularExpression('/^import \{[^}]*\bMaterialPalette\b[^}]*\} from "[^"]*rk-material\.slint";$/m', $material->slint);
    }

    public function testNoKitGlobalImportWithoutKitNames(): void
    {
        $out = $this->compile('<View style="plain"><Label text="x" style="ok" /></View>');
        self::assertDoesNotMatchRegularExpression('/import \{[^}]*\bShad\b/', $out->slint);
        self::assertStringContainsString('RkBrand.success', $out->slint);
    }

    public function testAppName(): void
    {
        $out = $this->compile('<Label text="x" style="ok" />');
        self::assertStringContainsString('color: RkBrand.success;', $out->slint);
    }

    public function testInConditionalStyle(): void
    {
        $out = $this->compile("<View @style(['item', 'active' => \$on])><Label text=\"x\" /></View>");
        self::assertStringContainsString('(RkBrand.has-primary ? RkBrand.primary : Shad.primary) : transparent)', $out->slint);
    }

    public function testInlineAttribute(): void
    {
        $out = $this->compile('<View backgroundColor="theme.muted"><Label text="x" /></View>');
        self::assertStringContainsString('(RkBrand.has-muted ? RkBrand.muted : Shad.muted)', $out->slint);
    }

    public function testInForeachRowAndChildComponent(): void
    {
        file_put_contents("$this->dir/Tile.rk", '<View style="card"><Label text="{{ $title }}" style="ok" /></View>');
        $tile = new ClassInfo('Demo\Tile', 'Tile', "$this->dir/Tile.php", false, "$this->dir/Tile.rk",
            props: ['title' => 'string'], constants: ['STYLES' => self::STYLES]);
        $out = $this->compile("<VStack>\n@foreach (\$items as \$item)\n<View style=\"card\"><Label text=\"{{ \$item }}\" /></View>\n@endforeach\n<Tile title=\"t\" />\n</VStack>", 'shadcn', [$tile]);
        self::assertMatchesRegularExpression('/component Tile[^\n]*\{.*RkBrand\.has-card \? RkBrand\.card : Shad\.card/s', $out->slint);
        self::assertMatchesRegularExpression('/for item in [^\n]*\{.*?RkBrand\.has-card \? RkBrand\.card : Shad\.card/s', $out->slint);
        self::assertStringContainsString('color: RkBrand.success;', $out->slint);
    }

    public function testUnknownName(): void
    {
        $this->fails('<Label text="x" style="typo" />', "style 'typo': color theme.sucess isn't a theme colour; known: background, foreground, card, card-foreground, muted, muted-foreground, border, input, ring, primary, primary-foreground, secondary, secondary-foreground, accent, accent-foreground, destructive, destructive-foreground, success, in, true");
    }

    public function testKitWithoutThemeMap(): void
    {
        $root = (string) realpath(self::ROOT);
        $kitDir = "$this->dir/bare";
        mkdir($kitDir);
        foreach (glob("$root/kits/shadcn/*") ?: [] as $f) {
            if (is_file($f)) {
                copy($f, "$kitDir/" . basename($f));
            }
        }
        $yml = (string) preg_replace('/^theme:.*\n(?:  .*\n)*/m', '', (string) file_get_contents("$root/kits/shadcn/kit.yml"));
        file_put_contents("$kitDir/kit.yml", str_replace('name: shadcn', 'name: bare', $yml));
        $kits = KitRegistry::load(["$kitDir/kit.yml", "$root/kits/material/kit.yml"], $root);
        self::assertNull($kits->get('bare')->theme);

        $this->fails('<View style="card"><Label text="x" /></View>', "theme.card: kit bare has no theme colours (theme: in its kit.yml, see docs/kits.md)", 'bare', $kits);
        // Without theme.* (or with app names only) it builds.
        $out = $this->compile('<View style="plain"><Label text="x" style="ok" /></View>', 'bare', [], $kits);
        self::assertStringContainsString('RkBrand.success', $out->slint);
    }

    public function testSlintAcceptsItWithBothKits(): void
    {
        $compiler = InstalledToolchain::slintHome() . '/bin/slint-compiler';
        if (!is_file($compiler) || !Fetched::kit('material')) {
            self::markTestSkipped('needs the Slint toolchain and Slint\'s Material library');
        }
        file_put_contents("$this->dir/Tile.rk", '<View style="card"><Label text="{{ $title }}" style="ok" /></View>');
        $tile = new ClassInfo('Demo\Tile', 'Tile', "$this->dir/Tile.php", false, "$this->dir/Tile.rk",
            props: ['title' => 'string'], constants: ['STYLES' => self::STYLES]);
        $rk = "<VStack>\n<View @style(['card', 'active' => \$on])><Label text=\"a\" style=\"ok\" /><Button text=\"b\" /></View>\n"
            . "@foreach (\$items as \$item)\n<View style=\"card\"><Label text=\"{{ \$item }}\" /></View>\n@endforeach\n"
            . "<Tile title=\"t\" />\n<View style=\"keyword\"><Label text=\"k\" /></View>\n</VStack>";
        foreach (['shadcn', 'material'] as $kit) {
            $out = $this->compile($rk, $kit, [$tile]);
            file_put_contents("$this->dir/app.slint", $out->slint);
            $command = [$compiler, "$this->dir/app.slint", '-f', 'cpp', '-o', "$this->dir/app.h"];
            foreach ($out->librariesIn($this->dir) as $name => $path) {
                array_push($command, '-L', "$name=$path");
            }
            $lines = [];
            exec(implode(' ', array_map('escapeshellarg', $command)) . ' 2>&1', $lines, $code);
            self::assertSame(0, $code, "$kit:\n" . implode("\n", $lines));
        }
    }
}
