<?php
declare(strict_types=1);

/** Menu per role. Link otomatis aktif jika file tujuan sudah dibuat. */
function nav_items(string $role): array
{
    return match ($role) {
        ROLE_ADMIN => [
            ['Dashboard', 'dashboard.php'],
            ['Kelola User', 'admin/users.php'],
            ['Kategori', 'admin/kategori.php'],
            ['Barang', 'admin/barang.php'],
            ['Supplier', 'admin/supplier.php'],
            ['Pembelian', 'staff/pembelian.php'],
            ['Pemesanan (PO)', 'staff/pemesanan.php'],
            ['Penjualan', 'staff/penjualan.php'],
            ['Verifikasi Bayar', 'admin/pembayaran.php'],
            ['Laporan', 'admin/laporan.php'],
        ],
        ROLE_PEGAWAI => [
            ['Dashboard', 'dashboard.php'],
            ['Pemesanan (PO)', 'staff/pemesanan.php'],
            ['Penjualan', 'staff/penjualan.php'],
            ['Pembelian', 'staff/pembelian.php'],
        ],
        default => [
            ['Dashboard', 'dashboard.php'],
            ['Katalog', 'customer/katalog.php'],
            ['Keranjang' . (($n = array_sum(array_map('intval', (array)($_SESSION['cart'] ?? [])))) > 0 ? ' (' . $n . ')' : ''), 'customer/keranjang.php'],
            ['Pesanan Saya', 'customer/pesanan.php'],
            ['Tagihan', 'customer/pembayaran.php'],
            ['Profil', 'profil.php'],
        ],
    };
}

function render_header(string $title): void
{
    $u = current_user();
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
  <script src="<?= e(url('assets/app.js')) ?>" defer></script>
</head>
<body>
<header class="topbar">
  <a class="brand" href="<?= e(url('index.php')) ?>">
    <img src="<?= e(url('assets/logobrand.jpg')) ?>" alt="<?= e(APP_NAME) ?>" class="logo">
    <span><?= e(APP_NAME) ?></span>
  </a>
  <?php if ($u): ?>
  <nav class="nav">
    <?php foreach (nav_items($u['role']) as [$label, $path]): ?>
      <?php if (is_file(ROOT_PATH . '/' . $path)): ?>
        <a href="<?= e(url($path)) ?>" class="<?= basename($path) === $current ? 'active' : '' ?>"><?= e($label) ?></a>
      <?php else: ?>
        <span class="disabled" title="Belum tersedia"><?= e($label) ?></span>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
  <div class="userbox">
    <a class="usr" href="<?= e(url('profil.php')) ?>" title="Profil saya">
      <?php if (!empty($u['foto_profil'])): ?><img class="avatar" src="<?= e(upload_url('profil', $u['foto_profil'])) ?>" alt="">
      <?php else: ?><span class="avatar avatar-init"><?= e(mb_strtoupper(mb_substr($u['nama'], 0, 1))) ?></span><?php endif; ?>
      <span><?= e($u['nama']) ?></span></a> <small class="badge"><?= e($u['role']) ?></small>
    <form method="post" action="<?= e(url('logout.php')) ?>" class="inline">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-small">Logout</button>
    </form>
  </div>
  <?php endif; ?>
</header>
<main class="container">
  <?php foreach (flash_get() as $f): ?>
    <div class="alert alert-<?= $f['type'] === 'success' ? 'success' : 'error' ?>"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
<?php
}

function render_footer(): void
{
    ?>
</main>
<footer class="footer">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &middot; Project UAS Keamanan Aplikasi (OWASP Top 10)</footer>
</body>
</html>
<?php
}