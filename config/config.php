<?php
declare(strict_types=1);

// 'dev' = tampilkan error detail | 'prod' = sembunyikan error (A02, A10)
define('APP_ENV', 'dev');
define('APP_NAME', 'XeroShop');

// Folder project di htdocs XAMPP: http://localhost/xeroshop
define('BASE_URL', '/xeroshop');
define('ROOT_PATH', dirname(__DIR__));

// Database
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'aas_shop');
define('DB_USER', 'root');   // ganti ke user dengan hak minimal (lihat README)
define('DB_PASS', '');

// Session
define('SESSION_IDLE_TIMEOUT', 1800);   // 30 menit tanpa aktivitas -> logout

// Pembatasan login (A07)
define('LOGIN_WINDOW_MIN', 15);
define('LOGIN_MAX_FAIL_EMAIL', 5);
define('LOGIN_MAX_FAIL_IP', 20);

// Upload (A05/A02)
define('UPLOAD_DIR', ROOT_PATH . '/uploads');
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024);   // 2 MB
define('UPLOAD_MAX_PIXELS', 25000000);          // cegah decompression bomb

define('LOG_DIR', ROOT_PATH . '/logs');
