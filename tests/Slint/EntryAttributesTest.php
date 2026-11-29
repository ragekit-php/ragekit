<?php

declare(strict_types=1);

namespace RageKit\Tests\Slint;

use PHPUnit\Framework\TestCase;
use RageKit\Cli\Kits\KitRegistry;
use RageKit\Cli\Slint\CompiledViews;
use RageKit\Cli\Slint\SlintCompiler;
use RageKit\Cli\Templates\ClassInfo;
use RageKit\Cli\Templates\TemplateException;

/** Entry placeholder / password / readonly, Textarea readonly (in a running app: tests/e2e/kitchen-sink.sh). */
final class EntryAttributesTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rk-entry-' . uniqid();
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    private function compile(string $rk, string $kit = 'shadcn'): CompiledViews
    {
        file_put_contents("$this->dir/S.rk", $rk);
        $class = new ClassInfo('Demo\S', 'S', "$this->dir/S.php", true, "$this->dir/S.rk", props: ['name' => 'string', 'hint' => 'string', 'body' => 'string']);
        $root = (string) realpath(self::ROOT);
        $kits = KitRegistry::load(["$root/kits/material/kit.yml", "$root/kits/shadcn/kit.yml"], $root);
        return (new SlintCompiler($kits, $kit))->compile(['Demo\S' => $class]);
    }

    /** @return array<string, array{string, string}> */
    public static function kits(): array
    {
        return ['shadcn' => ['shadcn', 'ShadEntry'], 'material' => ['material', 'RkEntry']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kits')]
    public function testEntryPlaceholderPasswordReadonly(string $kit, string $component): void
    {
        $slint = $this->compile('<VStack><Entry value="{{ $name }}" placeholder="Name" password="true" readonly="true" /></VStack>', $kit)->slint;
        self::assertMatchesRegularExpression('/' . $component . ' \{.*?placeholder: "Name";.*?password: true;.*?read-only: true;/s', $slint);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kits')]
    public function testBoundPlaceholder(string $kit): void
    {
        $slint = $this->compile('<VStack><Entry value="{{ $name }}" placeholder="{{ $hint }}" /></VStack>', $kit)->slint;
        self::assertMatchesRegularExpression('/placeholder: "\\\\\{root\.p\d+\}";/', $slint);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kits')]
    public function testTextareaReadonly(string $kit): void
    {
        $slint = $this->compile('<VStack><Textarea value="{{ $body }}" readonly="true" /></VStack>', $kit)->slint;
        self::assertStringContainsString('read-only: true;', $slint);
        $this->expectException(TemplateException::class);
        $this->compile('<VStack><Textarea value="{{ $body }}" password="true" /></VStack>', $kit);
    }
}
