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
}
