<?php

return [
    'login_rate_limit' => max(1, min(60, (int) env('YATU_LOGIN_RATE_LIMIT', 5))),
    'demo_seed_enabled' => filter_var(env('YATU_DEMO_SEED_ENABLED', false), FILTER_VALIDATE_BOOL),
];
