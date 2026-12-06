<?php

declare(strict_types=1);

namespace RageKit\Tests\Slint;

use PHPUnit\Framework\TestCase;
use RageKit\Cli\Kits\KitRegistry;
use RageKit\Cli\Slint\CompiledViews;
use RageKit\Cli\Slint\SlintCompiler;
use RageKit\Cli\Templates\ClassInfo;
use RageKit\Cli\Templates\Errors\SelectableCantElide;
use RageKit\Cli\Templates\Errors\SelectableUnderContextMenu;
use RageKit\Cli\Templates\TemplateException;
use RageKit\Tests\Support\Fetched;
use RageKit\Tests\Support\InstalledToolchain;

/** <Label selectable overflow maxLines>, in both kits. */
final class LabelTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rk-label-' . uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    private function compile(string $rk, string $kit): CompiledViews
    {
        file_put_contents("$this->dir/S.rk", $rk);
        $class = new ClassInfo('Demo\S', 'S', "$this->dir/S.php", true, "$this->dir/S.rk", props: ['body' => 'string', 'items' => 'list', 'failed' => 'bool', 'lines' => 'int'], handlers: ['go' => []],
            constants: ['STYLES' => ['red' => ['color' => '#ff0000', 'fontSize' => 22, 'fontWeight' => 700, 'textAlign' => 'center'],
                'card' => ['flex' => 1, 'padding' => 16, 'borderWidth' => 1, 'borderColor' => '#333333', 'borderRadius' => 8, 'gap' => 8]]]);
        $root = (string) realpath(self::ROOT);
        $kits = KitRegistry::load(["$root/kits/material/kit.yml", "$root/kits/shadcn/kit.yml"], $root);
        return (new SlintCompiler($kits, $kit))->compile(['Demo\S' => $class]);
    }

    /** @return list<array{string}> */
    public static function kits(): array
    {
        return [['shadcn'], ['material']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kits')]
    public function testOverflowElide(string $kit): void
    {
        $slint = $this->compile('<VStack><Label overflow="elide" text="{{ $body }}" /></VStack>', $kit)->slint;
        self::assertMatchesRegularExpression('/(Shad|Rk)Label \{.*?overflow-mode: "elide";/s', $slint);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kits')]
    public function testMaxLines(string $kit): void
    {
        $slint = $this->compile('<VStack><Label maxLines="2" text="{{ $body }}" /></VStack>', $kit)->slint;
        self::assertMatchesRegularExpression('/(Shad|Rk)Label \{.*?max-lines: 2;.*?wrap: word-wrap;/s', $slint);
        $one = $this->compile('<VStack><Label maxLines="1" text="x" /><Label text="y" /></VStack>', $kit)->slint;
        self::assertStringNotContainsString('wrap:', $one);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kits')]
    public function testBoundMaxLinesWrapsWhenAboveOne(string $kit): void
    {
        $class = $this->compile('<VStack><Label maxLines="{{ $lines }}" text="x" /></VStack>', $kit)->slint;
        self::assertMatchesRegularExpression('/(Shad|Rk)Label \{.*?wrap: root\.\S+ > 1 \? TextWrap\.word-wrap : TextWrap\.no-wrap;/s', $class);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kits')]
    public function testSelectableGoesThroughStyledText(string $kit): void
    {
        $slint = $this->compile('<VStack><Label selectable="true" text="{{ $body }}" /></VStack>', $kit)->slint;
        self::assertMatchesRegularExpression('/(Shad|Rk)SelectableLabel \{.*?selectable: true;.*?styled: RkRich\.plain\(/s', $slint);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kits')]
    public function testSelectableCantElide(string $kit): void
    {
        $this->expectException(SelectableCantElide::class);
        $this->expectExceptionMessage("selectable text can't elide yet; use maxLines, or drop selectable");
        $this->compile('<VStack><Label selectable="true" overflow="elide" text="x" /></VStack>', $kit);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kits')]
    public function testSelectableMayUseMaxLines(string $kit): void
    {
        $slint = $this->compile('<VStack><Label selectable="true" maxLines="3" text="x" /></VStack>', $kit)->slint;
        self::assertMatchesRegularExpression('/(Shad|Rk)SelectableLabel \{.*?max-lines: 3;/s', $slint);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kits')]
    public function testSelectableUnderContextMenuIsAnError(string $kit): void
    {
        $this->expectException(SelectableUnderContextMenu::class);
        $this->compile('<VStack><View><Label selectable="true" text="x" /><ContextMenu><MenuItem text="Copy" onClick="x" /></ContextMenu></View></VStack>', $kit);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kits')]
    public function testSelectableMustBeALiteral(string $kit): void
    {
        $this->expectException(TemplateException::class);
        $this->expectExceptionMessage('selectable takes true or false, not a binding');
        $this->compile('<VStack><Label selectable="{{ $body }}" text="x" /></VStack>', $kit);
    }

    /** The text styles still land on the component, which declares them as inputs, in every mode. */
    #[\PHPUnit\Framework\Attributes\DataProvider('kits')]
    public function testTextStylesApplyInEveryMode(string $kit): void
    {
        foreach (['', ' overflow="elide"', ' maxLines="2"', ' selectable="true"'] as $mode) {
            $slint = $this->compile('<VStack><Label' . $mode . ' text="x" style="red" /></VStack>', $kit)->slint;
            self::assertMatchesRegularExpression('/(Shad|Rk)(Selectable)?Label \{.*?color: #ff0000;.*?font-size: 22px;.*?font-weight: 700;.*?horizontal-alignment: center;/s', $slint, "mode '$mode'");
        }
    }

    public function testKitWithoutSelectableComponentGivesAClearError(): void
    {
        $root = (string) realpath(self::ROOT);
        $kitDir = "$this->dir/kit";
        mkdir($kitDir);
        $yml = (string) file_get_contents("$root/kits/shadcn/kit.yml");
        $yml = (string) preg_replace('/^    selectable-component:.*\n/m', '', $yml);
        self::assertStringNotContainsString('selectable-component', $yml);
        file_put_contents("$kitDir/kit.yml", str_replace('name: shadcn', 'name: bare', $yml));
        foreach (glob("$root/kits/shadcn/*") ?: [] as $f) {
            if (is_file($f) && !str_ends_with($f, 'kit.yml')) {
                copy($f, "$kitDir/" . basename($f));
            }
        }
        file_put_contents("$this->dir/S.rk", '<VStack><Label selectable="true" text="x" /></VStack>');
        $class = new ClassInfo('Demo\S', 'S', "$this->dir/S.php", true, "$this->dir/S.rk");
        $kits = KitRegistry::load(["$kitDir/kit.yml"], $root);
        $this->expectException(TemplateException::class);
        $this->expectExceptionMessage("kit bare's Label declares selectable but no selectable-component");
        (new SlintCompiler($kits, 'bare'))->compile(['Demo\S' => $class]);
    }
    /**
     * 0.10.0 regression (doctor's Tunnels screen): two flexible cards side by side, each a View with
     * an HStack of Labels, made Slint report a binding loop through the Label's width, because the
     * kits' Label bound `wrap`. The cards sit in a ScrollView, as on that screen. Slint must accept it with both kits, and with maxLines too.
     */
    public function testTwoCardsOfLabelsSideBySideHaveNoBindingLoop(): void
    {
        $compiler = InstalledToolchain::slintHome() . '/bin/slint-compiler';
        if (!is_file($compiler) || !Fetched::kit('material')) {
            self::markTestSkipped('needs the Slint toolchain and Slint\'s Material library');
        }
        $card = "<View style=\"card\">\n<HStack gap=\"8\"><Label text=\"Staging\" size=\"title\" /><Label text=\"\" grow=\"true\" /><Button text=\"Start\" onClick=\"go\" /></HStack>\n"
            . "<Label text=\"{{ \$body }}\" />\n@foreach (\$items as \$i)\n<HStack><Label text=\"{{ \$i }}\" /><Label text=\"ok\" /></HStack>\n@endforeach\n"
            . "@if (\$failed)\n<Label text=\"{{ \$body }}\" MAXLINES />\n@endif\n</View>\n";
        // A wrapping Label (maxLines 2) is height-for-width, like a wrapping <Text>: two side by side in a
        // ScrollView loop in Slint whatever the kit does (a known limit, docs/templates.md), so that
        // one is checked outside a ScrollView.
        $scroll = fn(string $c) => "<VStack grow=\"true\">\n<ScrollView grow=\"true\">\n<VStack grow=\"true\">\n<HStack gap=\"16\">\n$c$c</HStack>\n</VStack>\n</ScrollView>\n</VStack>";
        $plain = fn(string $c) => "<VStack>\n<HStack gap=\"16\">\n$c$c</HStack>\n</VStack>";
        foreach (['' => $scroll, 'maxLines="2"' => $plain] as $maxLines => $layout) {
            $rk = $layout(str_replace('MAXLINES', $maxLines, $card));
            foreach (['shadcn', 'material'] as $kit) {
                $out = $this->compile($rk, $kit);
                file_put_contents("$this->dir/app.slint", $out->slint);
                $command = [$compiler, "$this->dir/app.slint", '-f', 'cpp', '-o', "$this->dir/app.h"];
                foreach ($out->librariesIn(dirname($command[1])) as $name => $path) {
                    array_push($command, '-L', "$name=$path");
                }
                $lines = [];
                exec(implode(' ', array_map('escapeshellarg', $command)) . ' 2>&1', $lines, $code);
                self::assertSame(0, $code, "$kit $maxLines:\n" . implode("\n", $lines));
            }
        }
    }
}
