<?php

namespace Fix;

use RageKit\App;
use RageKit\Screen;
use RageKit\Timer;

/** A selectable Label and Text, and a markdown Text that grows every 500 ms for 3 s. */
final class SelectApp extends App
{
    private SelectScreen $screen;

    private ?Timer $poll = null;

    private int $count = 0;

    protected function firstScreen(): Screen
    {
        $this->screen = new SelectScreen();
        return $this->screen;
    }

    protected function title(): string
    {
        return 'selecttext';
    }

    protected function width(): int
    {
        return 520;
    }

    protected function height(): int
    {
        return 300;
    }

    protected function start(): void
    {
        Timer::after(10, function (): void {
            $this->poll = Timer::every(0.5, function (): void {
                $this->count++;
                $this->screen->markdown .= ' tick' . $this->count;
                if ($this->count === 6) {
                    $this->poll?->stop();
                    echo "ticked\n";
                }
            });
        });
    }
}
