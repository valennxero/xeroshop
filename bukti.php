<?php
/**
 * Penyaji bukti pembayaran. File di uploads/bukti TIDAK boleh diakses langsung (diblokir .htaccess);
 * hanya lewat skrip ini setelah cek hak akses: admin, atau customer pemilik faktur (A01).
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$id = int_or_null($_GET['id'] ?? null);
if ($id === null) {
    abort(404);
}
$st = db()->prepare('SELECT b.bukti_bayar, p.id_customer FROM pembayaran b JOIN penjualan p ON p.id_penjualan = b.id_penjualan WHERE b.id_pembayaran = ?');
$st->execute([$id]);
$row = $st->fetch();
if (!$row || !$row['bukti_bayar']) {
    abort(404);
}

$allowed = $user['role'] === ROLE_ADMIN
    || ($user['role'] === ROLE_CUSTOMER && (int)$row['id_customer'] === $user['id_user']);
if (!$allowed) {
    audit('IDOR_BLOCKED', 'bukti.php?id=' . $id);
    abort(404);
}

$name = (string)$row['bukti_bayar'];
if (!preg_match('/^[0-9a-f]{32}\.(jpg|png|webp)$/', $name, $m)) {
    abort(404);
}
$path = UPLOAD_DIR . '/bukti/' . $name;
if (!is_file($path)) {
    abort(404);
}
$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
header('Content-Type: ' . $types[$m[1]]);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="bukti.' . $m[1] . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
exit;