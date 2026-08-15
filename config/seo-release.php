<?php

declare(strict_types=1);

return [
    'redirect_limit' => 10,
    'request_timeout' => 20,

    /*
     * Paths intentionally present in only one snapshot. Keep these empty by
     * default: additions/removals must be explicitly reviewed for each release.
     */
    'allowlist' => [
        'new' => [],
        'removed' => [],
        'redirected' => [
            '/magaza/',
        ],
    ],
];
