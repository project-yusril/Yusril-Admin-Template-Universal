<?php

return [
    'guard' => 'web',
    'middleware' => ['web'],
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'views' => false,
    'home' => '/dashboard',
    'lowercase_usernames' => true,
    'limiters' => [
        'login' => 'yatu-login',
    ],
    'features' => [],
];
