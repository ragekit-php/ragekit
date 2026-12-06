<?php

namespace Fix;

use RageKit\Screen;
use RageKit\Theme;

/** Switches the scheme; the label says what the windows report (Theme::isDark()). */
final class ThemeScreen extends Screen
{
    public const STYLES = [
        'success' => ['width' => 60, 'height' => 32, 'backgroundColor' => 'theme.success'],
    ];

    public string $note = '';

    /** What scheme() last printed (theme.sh reads the app's output). */
    private string $printed = '';

    public static function template(): string
    {
        return 'templates/ThemeScreen.rk';
    }

    public function scheme(): string
    {
        $scheme = Theme::isDark() ? 'dark' : 'light';
        $line = $scheme . ' ' . Theme::current() . ' ' . $this->note;
        if ($line !== $this->printed) {
            $this->printed = $line;
            echo "scheme $line\n";
        }
        return $scheme;
    }

    public function light(): void
    {
        Theme::set(Theme::LIGHT);
    }

    public function dark(): void
    {
        Theme::set(Theme::DARK);
    }

    public function system(): void
    {
        Theme::set(Theme::SYSTEM);
    }

    public function second(): void
    {
        $this->app->open(new SecondScreen(), title: 'themeapp second', width: 300, height: 200);
    }
}
