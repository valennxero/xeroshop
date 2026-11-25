<?php
declare(strict_types=1);

const ROLE_ADMIN    = 'administrator';
const ROLE_PEGAWAI  = 'pegawai';
const ROLE_CUSTOMER = 'customer';

// Hash dummy: dipakai agar waktu respons sama saat email tidak ditemukan (cegah user enumeration via timing)
const DUMMY_HASH = '$2y$10$.kl5Yhj3GV2AOdVEyN7uSOzIRVx7fUnkHRNbZGkvG2vUg1ncqULJS';

/* ================== Throttle login (A07) ================== */
function login_is_blocked(string $email, string $ip): bool
{
    $sql = 'SELECT
              COALESCE(SUM(email = ?), 0) AS by_email,
              COALESCE(SUM(ip_address = ?), 0) AS by_ip
            FROM login_attempts
            WHERE success = 0 AND attempted_at > (NOW() - INTERVAL ' . (int)LOGIN_WINDOW_MIN . ' MINUTE)';
    $stmt = db()->prepare($sql);
    $stmt->execute([$email, $ip]);
    $row = $stmt->fetch();
    return ((int)($row['by_email'] ?? 0)) >= LOGIN_MAX_FAIL_EMAIL
        || ((int)($row['by_ip'] ?? 0)) >= LOGIN_MAX_FAIL_IP;
}

function login_record(string $email, string $ip, bool $success): void
{
    $stmt = db()->prepare('INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, ?)');
    $stmt->execute([substr($email, 0, 150), $ip, $success ? 1 : 0]);
}

/* ================== Login / Logout ================== */
/** @return array{ok:bool, error:?string} */
function attempt_login(string $email, string $password): array
{
    $email = strtolower(trim($email));
    $ip    = client_ip();
    $generic = 'Email atau password salah.';   // pesan sama untuk semua kegagalan

    if ($email === '' || $password === '' || strlen($password) > 1024) {
        return ['ok' => false, 'error' => $generic];
    }

    if (login_is_blocked($email, $ip)) {
        audit('LOGIN_BLOCKED', $email);
        return ['ok' => false, 'error' => 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . LOGIN_WINDOW_MIN . ' menit.'];
    }

    $stmt = db()->prepare(
        'SELECT u.id_user, u.password_hash, u.is_active, r.nama_role
           FROM users u JOIN roles r ON r.id_role = u.id_role
          WHERE u.email = ? LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    $hash = $user['password_hash'] ?? DUMMY_HASH;
    $pwOk = password_verify($password, $hash);

    if (!$user || !$pwOk || (int)$user['is_active'] !== 1) {
        login_record($email, $ip, false);
        audit('LOGIN_FAIL', $email, $user ? (int)$user['id_user'] : null);
        return ['ok' => false, 'error' => $generic];
    }

    // Sukses: ganti session ID (cegah session fixation)
    session_regenerate_id(true);
    $_SESSION['user_id']       = (int)$user['id_user'];
    $_SESSION['last_activity'] = time();
    unset($_SESSION['csrf_token']);   // token baru setelah login

    // Upgrade hash otomatis jika algoritma/cost default berubah
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $up = db()->prepare('UPDATE users SET password_hash = ? WHERE id_user = ?');
        $up->execute([password_hash($password, PASSWORD_DEFAULT), (int)$user['id_user']]);
    }

    login_record($email, $ip, true);
    audit('LOGIN_OK', $email, (int)$user['id_user']);
    return ['ok' => true, 'error' => null];
}

function logout_user(): void
{
    audit('LOGOUT');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600, 'path' => $p['path'], 'domain' => $p['domain'],
            'secure' => $p['secure'], 'httponly' => true, 'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

/* ================== Register (selalu role customer) ================== */
/** @return array{ok:bool, errors:string[]} */
function register_customer(array $in): array
{
    $errors = [];
    $nama  = trim((string)($in['nama'] ?? ''));
    $email = strtolower(trim((string)($in['email'] ?? '')));
    $hp    = trim((string)($in['no_hp'] ?? ''));
    $pw    = (string)($in['password'] ?? '');
    $pw2   = (string)($in['password_confirm'] ?? '');

    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
        $errors[] = 'Nama harus 2-100 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Format email tidak valid.';
    }
    if ($hp !== '' && !preg_match('/^[0-9+\- ]{8,20}$/', $hp)) {
        $errors[] = 'No HP tidak valid.';
    }
    // bcrypt hanya memakai 72 byte pertama, jadi batasi panjang
    if (strlen($pw) < 8 || strlen($pw) > 72 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        $errors[] = 'Password 8-72 karakter dan harus mengandung huruf serta angka.';
    }
    if ($pw !== $pw2) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }
    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }

    // Role TIDAK pernah diambil dari input user (cegah mass assignment / privilege escalation, A06/A01)
    $role = db()->prepare('SELECT id_role FROM roles WHERE nama_role = ?');
    $role->execute([ROLE_CUSTOMER]);
    $idRole = (int)$role->fetchColumn();

    try {
        $stmt = db()->prepare(
            'INSERT INTO users (id_role, nama, email, password_hash, no_hp) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$idRole, $nama, $email, password_hash($pw, PASSWORD_DEFAULT), $hp !== '' ? $hp : null]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {   // duplicate email
            return ['ok' => false, 'errors' => ['Email sudah terdaftar.']];
        }
        throw $e;
    }

    audit('REGISTER', $email, (int)db()->lastInsertId());
    return ['ok' => true, 'errors' => []];
}

/* ================== Status login & kontrol akses (A01) ================== */
/**
 * User aktif dari DB (dicek ulang tiap request, jadi perubahan role/nonaktif langsung berlaku).
 * @return array{id_user:int, nama:string, email:string, role:string, foto_profil:?string}|null
 */
function current_user(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id)) {
        return $cache = null;
    }
    $stmt = db()->prepare(
        'SELECT u.id_user, u.nama, u.email, u.foto_profil, u.is_active, r.nama_role AS role
           FROM users u JOIN roles r ON r.id_role = u.id_role
          WHERE u.id_user = ?'
    );
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    if (!$u || (int)$u['is_active'] !== 1) {
        unset($_SESSION['user_id']);
        return $cache = null;
    }
    $u['id_user'] = (int)$u['id_user'];
    unset($u['is_active']);
    return $cache = $u;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): array
{
    $u = current_user();
    if ($u === null) {
        flash('error', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
    return $u;
}

/** Contoh: require_role(ROLE_ADMIN)  atau  require_role(ROLE_ADMIN, ROLE_PEGAWAI) */
function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        audit('ACCESS_DENIED', ($_SERVER['REQUEST_URI'] ?? '') . ' role=' . $u['role']);
        abort(403, 'Anda tidak berhak mengakses halaman ini.');
    }
    return $u;
}

/**
 * Cegah IDOR: customer hanya boleh mengakses data miliknya sendiri.
 * Admin & pegawai boleh melihat semua. Panggil setelah data diambil dari DB.
 */
function require_owner_or_staff(int $ownerUserId): void
{
    $u = require_login();
    if (in_array($u['role'], [ROLE_ADMIN, ROLE_PEGAWAI], true)) {
        return;
    }
    if ($u['id_user'] !== $ownerUserId) {
        audit('IDOR_BLOCKED', ($_SERVER['REQUEST_URI'] ?? ''));
        abort(404);   // 404 agar keberadaan data tidak terkonfirmasi
    }
}
