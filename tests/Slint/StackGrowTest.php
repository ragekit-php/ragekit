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
}
