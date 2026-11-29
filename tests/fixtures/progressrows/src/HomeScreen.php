<?php

namespace Fix;

use RageKit\Screen;

final class HomeScreen extends Screen
{
    public static function template(): string
    {
        return 'templates/HomeScreen.rk';
    }

    public static function window(): string
    {
        return SidebarWindow::class;
    }
}
