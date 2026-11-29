<?php

namespace Fix;

use RageKit\Store;

final class Board extends Store
{
    public Tasks $jobs;

    public function __construct()
    {
        $this->jobs = new Tasks();
        $this->jobs->add(new Task('job', 0.03, 2, 74));
    }
}
