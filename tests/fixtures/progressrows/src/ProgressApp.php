<?php

namespace Fix;

use RageKit\App;
use RageKit\RootStore;
use RageKit\Screen;
use RageKit\Timer;

/**
 * Every 0.25 s, replaces the window's task and the store's job with Collection::set(), each with
 * more progress (from 3% to 97%, then it stops). Echoes "done" when it stops.
 */
final class ProgressApp extends App
{
    private ?Timer $timer = null;

    private int $step = 0;

    protected function firstScreen(): Screen
    {
        return new HomeScreen();
    }

    protected function createStore(): RootStore
    {
        return new AppStore();
    }

    protected function title(): string
    {
        return 'progressrows';
    }

    protected function width(): int
    {
        return 480;
    }

    protected function height(): int
    {
        return 320;
    }

    protected function start(): void
    {
        $this->timer = Timer::every(0.25, function (): void {
            $this->step++;
            $done = 2 + $this->step * 9;
            if ($done > 72) {
                $done = 72;
            }
            // 74.0: compiled, int / int divides like C++ and truncates ($done / 74 would be 0).
            $progress = $done / 74.0;
            $window = $this->main();
            if ($window instanceof SidebarWindow) {
                $window->tasks->set(0, new Task('task', $progress, $done, 74));
            }
            AppStore::get()->board->jobs->set(0, new Task('job', $progress, $done, 74));
            if ($done === 72) {
                $this->timer?->stop();
                echo "done\n";
            }
        });
    }
}
