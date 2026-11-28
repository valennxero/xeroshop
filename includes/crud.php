<?php
declare(strict_types=1);

/** Ambil string dari POST (trim). Validasi panjang dilakukan terpisah. */
function post_str(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/** Nilai form: pakai input lama (setelah gagal validasi) atau data dari DB. */
function field(string $key, array $row = [], string $default = ''): string
{
    if (isset($_SESSION['old']) && array_key_exists($key, $_SESSION['old'])) {
        $v = $_SESSION['old'][$key];
    } else {
        $v = $row[$key] ?? $default;
    }
    return e(is_scalar($v) ? (string)$v : $default);
}

function field_checked(string $key, array $row = [], bool $default = true): bool
{
    if (isset($_SESSION['old'])) {
        return isset($_SESSION['old'][$key]);
    }
    return array_key_exists($key, $row) ? ((int)$row[$key] === 1) : $default;
}

/** Aturan password sama dengan register. Return pesan error atau null. */
function password_error(string $pw): ?string
{
    if (strlen($pw) < 8 || strlen($pw) > 72 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Password 8-72 karakter dan harus mengandung huruf serta angka.';
    }
    return null;
}

/** Uang: hanya angka dengan titik desimal opsional, contoh 85000 atau 85000.50 */
function parse_money(string $v): ?float
{
    return preg_match('/^\d{1,9}(\.\d{1,2})?$/', $v) ? (float)$v : null;   // maks 999.999.999,99
}

function page_param(): int
{
    $p = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
    return $p === false ? 1 : (int)$p;
}

/** @return array{0:int,1:int,2:int} [halaman, jumlahHalaman, offset] */
function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min($page, $pages);
    return [$page, $pages, ($page - 1) * $perPage];
}

function render_pager(int $page, int $pages, array $query): void
{
    if ($pages <= 1) {
        return;
    }
    $from = max(1, $page - 4);
    $to   = min($pages, $page + 4);
    echo '<nav class="pager" aria-label="Halaman">';
    for ($i = $from; $i <= $to; $i++) {
        $href = '?' . http_build_query(array_merge($query, ['page' => $i]));
        if ($i === $page) {
            echo '<span class="current">' . $i . '</span>';
        } else {
            echo '<a href="' . e($href) . '">' . $i . '</a>';
        }
    }
    echo '</nav>';
}

/** Tombol hapus: POST + CSRF, konfirmasi lewat assets/app.js (CSP melarang inline JS). */
function delete_form(string $path, int $id, string $confirm): void
{
    echo '<form method="post" action="' . e(url($path)) . '" class="inline" data-confirm="' . e($confirm) . '">'
       . csrf_field()
       . '<input type="hidden" name="do" value="hapus">'
       . '<input type="hidden" name="id" value="' . $id . '">'
       . '<button type="submit" class="btn btn-small btn-danger">Hapus</button></form>';
}

function is_fk_error(PDOException $e): bool
{
    return $e->getCode() === '23000' && str_contains($e->getMessage(), '1451');
}

function is_dup_error(PDOException $e): bool
{
    return $e->getCode() === '23000' && str_contains($e->getMessage(), '1062');
}