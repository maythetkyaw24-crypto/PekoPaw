<?php

/*
| v2.2 performance – only the MySQL / TiDB connection is customised here (everything else comes from
| Laravel's defaults).
|
| DB_PERSISTENT=true keeps the database connection open between requests. With TiDB Cloud every new
| connection needs a TLS handshake to Singapore, which costs more than most queries, so re-using the
| connection makes every page noticeably faster. Turn it off again if your host limits connections.
*/

$sslCa = class_exists(\Pdo\Mysql::class) ? \Pdo\Mysql::ATTR_SSL_CA : \PDO::MYSQL_ATTR_SSL_CA;

return [
    'connections' => [
        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                $sslCa => env('MYSQL_ATTR_SSL_CA'),
                \PDO::ATTR_PERSISTENT => (bool) env('DB_PERSISTENT', false),
            ], fn ($v) => $v !== null && $v !== false) : [],
        ],
    ],
];
