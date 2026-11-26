<?php
declare(strict_types=1);
/**
 * Wajib di-include PALING ATAS di setiap halaman:
 *   require_once __DIR__ . '/includes/bootstrap.php';
 */
require_once __DIR__ . '/../config/config.php';
 
/* ---------- Error handling (A02, A10) ---------- */
error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'dev' ? '1' : '0');
ini_set('log_errors', '1');
if (!is_dir(LOG_DIR)) {
    @mkdir(LOG_DIR, 0750, true);
}
ini_set('error_log', LOG_DIR . '/php-error.log');
 
set_exception_handler(function (Throwable $e): void {
    error_log('[EXC] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (APP_ENV === 'dev') {
        echo '<pre>' . htmlspecialchars((string)$e, ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        echo 'Terjadi kesalahan pada server. Silakan coba lagi nanti.';
    }
    exit;
});
 
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/crud.php';
require_once __DIR__ . '/layout.php';
 
/* ---------- Security headers (A02) ---------- */
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
// Jika memakai CDN (Bootstrap/Tailwind/Font), tambahkan domainnya ke script-src/style-src
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; "
     . "style-src 'self' 'unsafe-inline'; script-src 'self'; object-src 'none'; "
     . "base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
 
/* ---------- Session (A07) ---------- */
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');
session_name('XEROSESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
 
// Timeout karena tidak aktif
if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT) {
    $_SESSION = [];
    session_regenerate_id(true);
    flash('error', 'Sesi berakhir karena tidak aktif. Silakan login kembali.');
}
$_SESSION['last_activity'] = time();
 
// Halaman yang sudah login jangan di-cache browser
if (isset($_SESSION['user_id'])) {
    header('Cache-Control: no-store');
}
 
/* ---------- CSRF otomatis untuk semua POST (A01/A06) ---------- */
csrf_enforce();
 