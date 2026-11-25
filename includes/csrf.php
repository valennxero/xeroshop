<?php
declare(strict_types=1);

/** Token CSRF per sesi (A01/A06). Setiap form POST wajib: <?= csrf_field() ?> */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $sent);
}

/** Dipanggil otomatis dari bootstrap.php untuk SEMUA request POST. */
function csrf_enforce(): void
{
    if (is_post() && !csrf_valid()) {
        audit('CSRF_FAIL', ($_SERVER['REQUEST_URI'] ?? ''));
        abort(419, 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
