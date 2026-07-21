<?php

/**
 * Shared MySQL connection for DG Essentials.
 *
 * Local requests use the normal XAMPP credentials. Requests from a hosted
 * domain use the InfinityFree credentials below. Environment variables can
 * still override either configuration when the hosting provider supports it.
 */
function db(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $serverName = strtolower((string) ($_SERVER['SERVER_NAME'] ?? ''));
    $isLocal = PHP_SAPI === 'cli' || in_array(
        $serverName,
        ['localhost', '127.0.0.1', '::1'],
        true
    );

    $localConfig = [
        'host' => '127.0.0.1',
        'port' => '3306',
        'name' => 'dg_essentials',
        'user' => 'root',
        'password' => '',
    ];

    /*
     * Replace these four YOUR_INFINITYFREE_* values after creating the
     * database in the InfinityFree control panel. Copy the values exactly
     * from MySQL Databases; the MySQL hostname is usually not localhost.
     */
    $hostingConfig = [
        'host' => 'YOUR_INFINITYFREE_MYSQL_HOST',
        'port' => '3306',
        'name' => 'YOUR_INFINITYFREE_DATABASE_NAME',
        'user' => 'YOUR_INFINITYFREE_DATABASE_USER',
        'password' => 'YOUR_INFINITYFREE_DATABASE_PASSWORD',
    ];

    $config = $isLocal ? $localConfig : $hostingConfig;

    $environmentVariables = [
        'host' => 'DG_DB_HOST',
        'port' => 'DG_DB_PORT',
        'name' => 'DG_DB_NAME',
        'user' => 'DG_DB_USER',
        'password' => 'DG_DB_PASS',
    ];

    foreach ($environmentVariables as $key => $environmentVariable) {
        $value = getenv($environmentVariable);
        if ($value !== false && $value !== '') {
            $config[$key] = $value;
        }
    }

    if (!$isLocal) {
        foreach (['host', 'name', 'user', 'password'] as $requiredKey) {
            if (str_starts_with($config[$requiredKey], 'YOUR_INFINITYFREE_')) {
                throw new PDOException(
                    'InfinityFree database credentials are not configured in config/database.php.'
                );
            }
        }
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $config['name']
    );

    $connection = new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $connection;
}
