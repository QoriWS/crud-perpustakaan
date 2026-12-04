<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_URL', '');

define('DB_HOST', 'localhost');
define('DB_NAME', 'db_perpustakaan_crud');
define('DB_USER', 'root');
define('DB_PASS', 'q29ori07sethyu');

try {
    $dsn = 'mysql:host=' . DB_HOST .
           ';dbname=' . DB_NAME .
           ';charset=utf8mb4';

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());

    exit('Koneksi database gagal. Periksa konfigurasi database.');
}
