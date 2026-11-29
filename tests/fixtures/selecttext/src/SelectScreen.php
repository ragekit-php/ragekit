<?php

namespace Fix;

use RageKit\Screen;

final class SelectScreen extends Screen
{
    public const STYLES = [
        'marker' => ['height' => 20, 'width' => 40, 'backgroundColor' => '#ff0000'],
        'tall' => ['height' => 400],
    ];

    public string $markdown = 'Plain **bold** line';

    public static function template(): string
    {
        return 'templates/SelectScreen.rk';
    }
}
