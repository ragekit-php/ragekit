<?php

namespace Fix;

use Fix\Assets\Images;
use RageKit\App;
use RageKit\Screen;

final class ThemeApp extends App
{
    protected function firstScreen(): Screen
    {
        return new ThemeScreen();
    }

    protected function assets(): array
    {
        return ['images' => Images::class];
    }

    protected function title(): string
    {
        return 'themeapp';
    }

    protected function width(): int
    {
        return 400;
    }

    protected function height(): int
    {
        return 300;
    }
}
