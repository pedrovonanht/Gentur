<?php

// Primeiro administrador, criado pelo AdminUserSeeder. Os valores vêm do .env.
return [
    'name' => env('ADMIN_NAME', 'Administrador'),
    'email' => env('ADMIN_EMAIL', 'admin@gentur.test'),
    'password' => env('ADMIN_PASSWORD', 'senha-provisoria'),
];
