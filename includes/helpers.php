<?php
declare(strict_types=1);

/** Escape output HTML (A05 - XSS). Pakai di SEMUA output: <?= e($x) ?> */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Redirect hanya ke path internal (cegah open redirect, A01). */
function redirect(string $path): void
{
    if (preg_match('#^(?:[a-z][a-z0-9+.-]*:|//|\\\\)#i', $path)) {
        $path = 'index.php';
    }
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Hanya REMOTE_ADDR; jangan percaya X-Forwarded-For dari client. */
function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/* ---------- Flash message & old input ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_get(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function set_old(array $data): void
{
    unset($data['password'], $data['password_confirm'], $data['csrf_token']);
    $_SESSION['old'] = $data;
}

function old(string $key, string $default = ''): string
{
    $v = $_SESSION['old'][$key] ?? $default;
    return e(is_scalar($v) ? (string)$v : $default);
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

/* ---------- Respons error ---------- */
function abort(int $code, string $message = ''): void
{
    $titles = [403 => 'Akses ditolak', 404 => 'Tidak ditemukan', 419 => 'Sesi/token tidak valid'];
    http_response_code($code);
    $title = $titles[$code] ?? 'Terjadi kesalahan';
    echo '<!doctype html><meta charset="utf-8"><title>' . e($title) . '</title>';
    echo '<h1>' . $code . ' - ' . e($title) . '</h1>';
    if ($message !== '') {
        echo '<p>' . e($message) . '</p>';
    }
    echo '<p><a href="' . e(url('index.php')) . '">Kembali</a></p>';
    exit;
}

/* ---------- Audit log (A09) ---------- */
function audit(string $aksi, ?string $detail = null, ?int $idUser = null): void
{
    try {
        $idUser ??= $_SESSION['user_id'] ?? null;
        $stmt = db()->prepare(
            'INSERT INTO audit_log (id_user, aksi, detail, ip_address) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$idUser, substr($aksi, 0, 60), $detail !== null ? substr($detail, 0, 255) : null, client_ip()]);
    } catch (Throwable $e) {
        error_log('[AUDIT] gagal menulis log: ' . $e->getMessage());   // logging gagal tidak boleh merusak request
    }
}

/* ---------- Utilitas bisnis ---------- */
function rupiah(float|int|string $n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

/** Nomor dokumen tidak berurutan/tidak mudah ditebak: PO-20261201-A1B2C3 */
function generate_number(string $prefix): string
{
    return strtoupper($prefix) . '-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/** Ambil integer ID dari input, atau null jika tidak valid. */
function int_or_null(mixed $v): ?int
{
    $r = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $r === false ? null : (int)$r;
}
