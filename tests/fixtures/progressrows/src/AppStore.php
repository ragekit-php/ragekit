<?php

namespace Fix;

use RageKit\RootStore;

final class AppStore extends RootStore
{
    public Board $board;

    public function __construct()
    {
        parent::__construct();
        $this->board = new Board();
    }
}
