<?php
/**
 * Central database configuration.
 * Prefer environment variables on production/cPanel. Existing project values
 * remain as fallbacks so the package can be uploaded without editing dozens of files.
 */
return [
    'host' => getenv('DB_HOST') ?: 'localhost',
    'port' => (int) (getenv('DB_PORT') ?: 9878),
    'user' => getenv('DB_USER') ?: 'dkwintrushme_freescriptviudeo',
    'password' => getenv('DB_PASSWORD') ?: 'dkwintrushme_freescriptviudeo',
    'database' => getenv('DB_NAME') ?: 'dkwintrushme_freescriptviudeo',
    'charset' => 'utf8mb4',
];
