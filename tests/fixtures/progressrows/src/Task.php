<?php

namespace Fix;

final class Task
{
    public function __construct(
        public string $name = '',
        public float $progress = 0.0,
        public int $done = 0,
        public int $total = 0,
        public bool $running = true,
    ) {
    }

    public function label(): string
    {
        return $this->done . ' of ' . $this->total . ' done';
    }

    /** Called from the template with a literal string argument. */
    public function ratio(string $of): string
    {
        return $this->done . ' ' . $of . ' ' . $this->total;
    }
}
