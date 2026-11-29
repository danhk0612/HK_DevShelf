<?php
// Copy to local.php. Environment variables take precedence. Never commit local.php.
return [
    'name' => 'DevShelf',
    'url' => 'http://localhost:8080', // Include subdirectory, e.g. https://nas.example/devshelf
    'db_dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=devshelf;charset=utf8mb4',
    'db_user' => 'devshelf',
    'db_password' => '',
    'storage' => dirname(__DIR__) . '/storage', // Outside public document root
];
