<?php

namespace Fix;

use RageKit\Window;

/** A frameless window whose sidebar lists tasks: its own collection and the store's. */
final class SidebarWindow extends Window
{
    public Tasks $tasks;

    public function __construct()
    {
        $this->tasks = new Tasks();
        $this->tasks->add(new Task('task', 0.03, 2, 74));
    }

    public static function template(): string
    {
        return 'templates/SidebarWindow.rk';
    }
}
