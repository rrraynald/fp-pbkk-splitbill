<?php

return [
    // Dibaca ProductionSeeder; jangan panggil env() di seeder karena kosong setelah config:cache.
    'admin_email' => env('ADMIN_EMAIL'),
    'admin_password' => env('ADMIN_PASSWORD'),
];
