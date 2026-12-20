<?php

declare(strict_types=1);

/**
 * Konfigurasi koneksi PDO ke MySQL/MariaDB XAMPP.
 * Tidak menampilkan detail error database kepada pengguna.
 */
function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $hostHeader = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $isLocal = php_sapi_name() === 'cli'
        || str_starts_with($hostHeader, 'localhost')
        || str_starts_with($hostHeader, '127.0.0.1');

    if ($isLocal) {
        // Konfigurasi XAMPP Lokal (Port 3307 - tidak diubah)
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3307';
        $dbname = getenv('DB_NAME') ?: 'campus_lost_found';
        $username = getenv('DB_USER') ?: 'root';
        $password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
    } else {
        // Konfigurasi Hosting (InfinityFree) - isi password MySQL InfinityFree Anda sebelum upload
        $host = getenv('DB_HOST') ?: 'sql211.infinityfree.com';
        $port = getenv('DB_PORT') ?: '3306';
        $dbname = getenv('DB_NAME') ?: 'if0_43732945_campus_lost_found';
        $username = getenv('DB_USER') ?: 'if0_43732945';
        $password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'ISI_PASSWORD_MYSQL_INFINITYFREE_ANDA';
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $dbname
    );

    try {
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        error_log('[DB Connection Error] ' . $e->getMessage());
        http_response_code(500);
        exit('Terjadi gangguan koneksi sistem. Silakan coba beberapa saat lagi.');
    }

    return $pdo;
}
