<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Agent Paths
    |--------------------------------------------------------------------------
    |
    | Boost writes its guidelines to CLAUDE.md whenever that file exists. Our
    | CLAUDE.md is written by hand and imports AGENTS.md, so the generated
    | guidelines must stay in AGENTS.md or they would be loaded twice.
    |
    */

    'agents' => [
        'claude_code' => [
            'guidelines_path' => 'AGENTS.md',
        ],
    ],

];
