<?php

return [
    'cache_ttl' => (int) env('DASHBOARD_CACHE_TTL', 25),

    'poll_interval' => (int) env('DASHBOARD_POLL_INTERVAL', 30),
];
