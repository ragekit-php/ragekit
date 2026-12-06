<?php

namespace Fix;

use RageKit\Screen;
use RageKit\Theme;

/** A second window: its buttons switch every window's scheme. */
final class SecondScreen extends Screen
{
    public static function template(): string
    {
        return 'templates/SecondScreen.rk';
    }

    public function light(): void
    {
        Theme::set(Theme::LIGHT);
    }

    public function system(): void
    {
        Theme::set(Theme::SYSTEM);
    }
}
