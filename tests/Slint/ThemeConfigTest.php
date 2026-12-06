<?php

declare(strict_types=1);

namespace RageKit\Tests\Slint;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RageKit\Cli\RageKitException;
use RageKit\Cli\Slint\ThemeConfig;

/** project.yml `ragekit: { theme: … }`: a scheme, or a map with scheme and per-scheme colours. */
final class ThemeConfigTest extends TestCase
{
    public function testStringAndMapForms(): void
    {
        self::assertSame('dark', ThemeConfig::fromOption('dark')->scheme);
        self::assertSame([], ThemeConfig::fromOption('dark')->light);

        $map = ThemeConfig::fromOption([
            'scheme' => 'system',
            'light' => ['primary' => '#0096a1', 'success' => '#16a34a'],
            'dark' => ['primary' => 'rgb(44, 196, 207)', 'success' => '#22c55e'],
        ]);
        self::assertSame('system', $map->scheme);
        self::assertSame(['primary' => '#0096a1', 'success' => '#16a34a'], $map->light);
        self::assertSame(['primary' => 'rgb(44, 196, 207)', 'success' => '#22c55e'], $map->dark);
        self::assertSame(['success'], $map->appNames());

        // Without scheme: the kit's default.
        $colours = ThemeConfig::fromOption(['light' => ['ring' => '#fff']]);
        self::assertSame('', $colours->scheme);
        self::assertSame(2, $colours->wire('dark'));
    }

    /** @return array<string, array{mixed, string}> */
    public static function errors(): array
    {
        return [
            'colour' => [['light' => ['primary' => 'teal']], "theme.light.primary: 'teal' isn't a colour; use #rgb, #rrggbb, #rrggbbaa, rgb(), rgba() or transparent"],
            'app name in one scheme' => [['light' => ['success' => '#16a34a']], "theme: 'success' is set for light only; an app colour needs both light and dark"],
            'scheme' => ['blue', 'theme must be light, dark or system, or a map with scheme, light and dark'],
            'unknown key' => [['schema' => 'dark'], 'theme must be light, dark or system, or a map with scheme, light and dark'],
            'map scheme' => [['scheme' => 'blue'], 'theme must be light, dark or system, or a map with scheme, light and dark'],
            // An unquoted #colour is a YAML comment: the value arrives as null.
            'yaml comment' => [['light' => ['primary' => null]], "theme.light.primary isn't a colour (quote #colours in YAML: '#0096a1')"],
            'name' => [['light' => ['Brand Blue' => '#000'], 'dark' => ['Brand Blue' => '#000']], "theme.light: 'Brand Blue' isn't a usable colour name (lowercase letters, digits and -)"],
        ];
    }

    #[DataProvider('errors')]
    public function testErrors(mixed $option, string $message): void
    {
        $this->expectException(RageKitException::class);
        $this->expectExceptionMessage($message);
        ThemeConfig::fromOption($option);
    }

    public function testOverrideForOneSchemeIsFine(): void
    {
        $config = ThemeConfig::fromOption(['dark' => ['primary' => '#2cc4cf']]);
        self::assertSame(['primary' => '#2cc4cf'], $config->dark);
        self::assertSame([], $config->light);
        self::assertSame([], $config->appNames());
    }

    public function testYamlCommentColourFromAFile(): void
    {
        $this->expectException(RageKitException::class);
        $this->expectExceptionMessage("theme.dark.ring isn't a colour (quote #colours in YAML: '#0096a1')");
        ThemeConfig::fromOption(\Symfony\Component\Yaml\Yaml::parse("dark:\n  ring: #0096a1\n"));
    }

    /** Slint keywords are fine as names: RkBrand reads them qualified (RkBrand.in), checked by ThemeStyleTest's slint-compiler run. */
    public function testKeywordsAreUsableNames(): void
    {
        $config = ThemeConfig::fromOption(['light' => ['in' => '#111', 'true' => '#222'], 'dark' => ['in' => '#eee', 'true' => '#ddd']]);
        self::assertSame(['in', 'true'], $config->appNames());
    }
}
