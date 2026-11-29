<?php

declare(strict_types=1);

namespace RageKit\Tests\Slint;

use PHPUnit\Framework\TestCase;
use RageKit\Cli\Kits\KitRegistry;
use RageKit\Cli\Slint\SlintCompiler;
use RageKit\Cli\Templates\ClassInfo;

/** A stack stretches when an element it holds, or one inside its @if / @foreach, grows. */
final class StackGrowTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rk-grow-' . uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    private function compile(string $rk): string
    {
        file_put_contents("$this->dir/S.rk", $rk);
        $class = new ClassInfo('Demo\S', 'S', "$this->dir/S.php", true, "$this->dir/S.rk", props: ['open' => 'bool', 'items' => 'list']);
        $root = (string) realpath(self::ROOT);
        $kits = KitRegistry::load(["$root/kits/material/kit.yml", "$root/kits/shadcn/kit.yml"], $root);
        return (new SlintCompiler($kits, 'shadcn'))->compile(['Demo\S' => $class])->slint;
    }


    public function testGrowingElementInAnIfStretchesTheStack(): void
    {
        $slint = $this->compile("<HStack grow=\"true\">\n@if (!\$open)\n<VStack grow=\"true\"><ScrollView><Label text=\"a\" /></ScrollView></VStack>\n@endif\n@if (\$open)\n<HStack grow=\"true\"><Label text=\"b\" /></HStack>\n@endif\n</HStack>");
        self::assertMatchesRegularExpression('/HorizontalLayout \{\s+spacing: 8px;\s+alignment: stretch;/', $slint);
    }

    public function testGrowingElementInAForeachStretchesTheStack(): void
    {
        $slint = $this->compile("<VStack>\n@foreach (\$items as \$i)\n<HStack grow=\"true\"><Label text=\"x\" /></HStack>\n@endforeach\n</VStack>");
        self::assertMatchesRegularExpression('/VerticalLayout \{\s+spacing: 8px;\s+alignment: stretch;/', $slint);
    }

    public function testBareScrollViewBranchStretches(): void
    {
        $slint = $this->compile("<VStack>\n@if (\$open)\n<ScrollView><Label text=\"a\" /></ScrollView>\n@endif\n</VStack>");
        self::assertMatchesRegularExpression('/VerticalLayout \{\s+spacing: 8px;\s+alignment: stretch;/', $slint);
    }

    public function testNonGrowingIfKeepsStart(): void
    {
        $slint = $this->compile("<VStack>\n@if (\$open)\n<Label text=\"a\" />\n@endif\n</VStack>");
        self::assertMatchesRegularExpression('/VerticalLayout \{\s+spacing: 8px;\s+alignment: start;/', $slint);
        self::assertStringNotContainsString('alignment: stretch', $slint);
    }

    public function testSeveralElementsInAVStackBranch(): void
    {
        $slint = $this->compile("<VStack>\n@if (\$open)\n<Label text=\"a\" />\n<Label text=\"b\" />\n@endif\n</VStack>");
        self::assertMatchesRegularExpression('/if root\.p\d+ : VerticalLayout \{\s+spacing: 8px;\s+alignment: start;/', $slint);
        self::assertStringContainsString('"a"', $slint);
        self::assertStringContainsString('"b"', $slint);
    }

    public function testSeveralElementsInAnUnpaddedHStackBranch(): void
    {
        $slint = $this->compile("<HStack padded=\"false\">\n@if (\$open)\n<Label text=\"a\" />\n<Label text=\"b\" />\n@else\n<Label text=\"c\" />\n@endif\n</HStack>");
        self::assertMatchesRegularExpression('/if root\.p\d+ : HorizontalLayout \{\s+spacing: 0px;\s+alignment: start;/', $slint);
    }

    public function testGrowingElementInAMultiElementBranchStretches(): void
    {
        $slint = $this->compile("<VStack>\n@if (\$open)\n<Label text=\"a\" />\n<ScrollView><Label text=\"b\" /></ScrollView>\n@endif\n</VStack>");
        self::assertMatchesRegularExpression('/VerticalLayout \{\s+spacing: 8px;\s+alignment: stretch;\s+vertical-stretch: 0;\s+if root\.p\d+ : VerticalLayout \{\s+spacing: 8px;\s+alignment: stretch;\s+vertical-stretch: 1;/', $slint);
    }

    public function testImplicitWrapperKeepsTheParentsGap(): void
    {
        file_put_contents("$this->dir/S.rk", "<VStack @style(['spaced'])>\n@if (\$open)\n<Label text=\"a\" />\n<Label text=\"b\" />\n@endif\n</VStack>");
        $class = new ClassInfo('Demo\S', 'S', "$this->dir/S.php", true, "$this->dir/S.rk", props: ['open' => 'bool'], constants: ['STYLES' => ['spaced' => ['gap' => 16]]]);
        $root = (string) realpath(self::ROOT);
        $kits = KitRegistry::load(["$root/kits/material/kit.yml", "$root/kits/shadcn/kit.yml"], $root);
        $slint = (new SlintCompiler($kits, 'shadcn'))->compile(['Demo\S' => $class])->slint;
        self::assertMatchesRegularExpression('/if root\.p\d+ : VerticalLayout \{\s+spacing: 16px;/', $slint);
    }

    public function testRkAttributesAreNotListedInUnknownAttributeErrors(): void
    {
        try {
            $this->compile('<VStack colour="red"><Label text="a" /></VStack>');
            self::fail('expected an error');
        } catch (\RageKit\Cli\Templates\TemplateException $e) {
            self::assertStringContainsString("has no attribute 'colour'", $e->getMessage());
            self::assertStringNotContainsString('rk-implicit', $e->getMessage());
        }
    }
}
