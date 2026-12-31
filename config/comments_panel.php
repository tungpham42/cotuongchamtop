<?php

/*
| Pages that may show the comments panel.
|
| key   = value stored in panel_comments.location (the page's route key)
| value = true when each item on that page has its own thread, so a
|         location_id is required (e.g. one thread per puzzle)
|
| To add the panel to another page: add its key here, then
|   @include('layouts.partials.commentsPanel', ['location' => 'your.key'])
*/
return [
    'locations' => [
        'ai.home'         => false,
        'ai.easiest'      => false,
        'ai.newbie'       => false,
        'ai.easy'         => false,
        'ai.normal'       => false,
        'ai.hard'         => false,
        'ai.hardest'      => false,
        'ai.master'       => false,
        'human.play'      => false,
        'puzzle.setup'    => false,
        'puzzle.board'    => false,
        'puzzle.list'     => false,
        'puzzle.rating'   => true,
        'puzzle.ai.solve' => true,
        'room.list'       => false,
        'app.dashboard'   => false,
    ],
];
