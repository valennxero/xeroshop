<?php
declare(strict_types=1);

/**
 * Koneksi PDO (singleton).
 * - ERRMODE_EXCEPTION  : error DB tidak diabaikan diam-diam (A10)
 * - EMULATE_PREPARES=0 : prepared statement asli di sisi server (A05 Injection)
 * Selalu pakai ->prepare() + ->execute([...]); JANGAN menyambung variabel ke string SQL.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        // Jangan bocorkan host/user/password ke pengguna
        error_log('[DB] koneksi gagal: ' . $e->getMessage());
        http_response_code(500);
        exit('Layanan sedang tidak tersedia.');
    }
    return $pdo;
}
