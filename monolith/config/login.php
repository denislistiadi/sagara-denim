<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Login Rate Limiting
    |--------------------------------------------------------------------------
    |
    | Batas kegagalan login per email dan per IP. Jendela waktu dihitung dari
    | kegagalan pertama, dan blokir berlaku setelah batas terlampaui. Nilai
    | ini sejalan dengan pengaturan rate limit di backend FastAPI.
    |
    */

    'max_failures_email' => (int) env('LOGIN_MAX_FAILURES_EMAIL', 5),
    'max_failures_ip' => (int) env('LOGIN_MAX_FAILURES_IP', 20),
    'window_minutes' => (int) env('LOGIN_WINDOW_MINUTES', 15),
    'block_minutes' => (int) env('LOGIN_BLOCK_MINUTES', 15),

];
