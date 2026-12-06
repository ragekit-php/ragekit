<?php

declare(strict_types=1);

namespace RageKit\Tests\Core;

use PHPUnit\Framework\TestCase;
use RageKit\Theme;

/** RageKit\Theme goes to the backend (in a running app: tests/e2e/theme.sh). */
final class ThemeTest extends TestCase
{
    protected function tearDown(): void
    {
        Theme::reset();
    }

    public function testSetPassesTheWireValue(): void
    {
        $backend = new RecordingBackend();
        Theme::attach($backend);
        Theme::set(Theme::LIGHT);
        Theme::set(Theme::DARK);
        Theme::set(Theme::SYSTEM);
        self::assertSame(['theme 1', 'theme 2', 'theme 0'], $backend->calls);
        self::assertSame('system', Theme::current());
    }

    public function testASchemeSetBeforeTheAppReachesItsBackend(): void
    {
        Theme::set('dark');
        $backend = new RecordingBackend();
        Theme::attach($backend);
        self::assertSame(['theme 2'], $backend->calls);
    }

    public function testUnknownSchemeThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("unknown theme 'blue' (use light, dark or system)");
        Theme::set('blue');
    }

    public function testCurrentDefaultsToTheBuildScheme(): void
    {
        self::assertSame('system', Theme::current());
        Theme::builtWith('dark');
        self::assertSame('dark', Theme::current());
        self::assertTrue(Theme::isDark(), 'no window reported yet: the build scheme says');
        Theme::set('light');
        self::assertSame('light', Theme::current());
    }

    public function testIsDarkFollowsReports(): void
    {
        Theme::set('system');
        self::assertFalse(Theme::isDark());
        Theme::reported(true);
        self::assertTrue(Theme::isDark());
        Theme::reported(false);
        self::assertFalse(Theme::isDark());
    }
}
