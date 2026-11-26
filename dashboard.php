<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$pdo = db();

/** $alert: null = kartu biasa; angka = abu-abu jika 0, merah jika > 0 (perlu perhatian). */
function stat_card(string $label, string $value, ?int $alert = null): void
{
  $cls = $alert === null ? '' : ($alert > 0 ? ' stat-alert' : ' stat-zero');
  echo '<div class="stat' . $cls . '"><div class="stat-value">' . e($value) . '</div><div class="stat-label">' . e($label) . '</div></div>';
}

$lowStock = [];
if (in_array($user['role'], [ROLE_ADMIN, ROLE_PEGAWAI], true)) {
  $stmt = $pdo->prepare('SELECT kode_barang, nama_barang, stok FROM barang WHERE is_active = 1 AND stok <= ? ORDER BY stok ASC LIMIT 5');
  $stmt->execute([10]);
  $lowStock = $stmt->fetchAll();
}

render_header('Dashboard');
?>
<h1>Dashboard</h1>
<p class="muted">Selamat datang, <b><?= e($user['nama']) ?></b>. Anda login sebagai <span
    class="badge"><?= e($user['role']) ?></span>.</p>

<?php if ($user['role'] === ROLE_ADMIN):
  $roles = $pdo->query('SELECT r.nama_role, COUNT(u.id_user) AS jml FROM roles r LEFT JOIN users u ON u.id_role = r.id_role GROUP BY r.id_role, r.nama_role ORDER BY r.id_role')->fetchAll();
  $jmlBarang = (int) $pdo->query('SELECT COUNT(*) FROM barang WHERE is_active = 1')->fetchColumn();
  $omzet = (float) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM penjualan WHERE status = 'dibayar'")->fetchColumn();
  $poMenunggu = (int) $pdo->query("SELECT COUNT(*) FROM pemesanan WHERE status = 'menunggu'")->fetchColumn();
  $verifAdmin = (int) $pdo->query("SELECT COUNT(*) FROM pembayaran WHERE status = 'menunggu_verifikasi'")->fetchColumn();
  ?>
  <div class="stats">
    <?php foreach ($roles as $r) {
      stat_card('User ' . $r['nama_role'], (string) $r['jml']);
    } ?>
    <?php stat_card('Pembayaran perlu verifikasi', (string) $verifAdmin, $verifAdmin); ?>
    <?php stat_card('PO menunggu', (string) $poMenunggu, $poMenunggu); ?>
    <?php stat_card('Barang aktif', (string) $jmlBarang); ?>
    <?php stat_card('Omzet (lunas)', rupiah($omzet)); ?>
  </div>

<?php elseif ($user['role'] === ROLE_PEGAWAI):
  $poMenunggu = (int) $pdo->query("SELECT COUNT(*) FROM pemesanan WHERE status = 'menunggu'")->fetchColumn();
  $belumBayar = (int) $pdo->query("SELECT COUNT(*) FROM penjualan WHERE status = 'belum_bayar'")->fetchColumn();
  ?>
  <div class="stats">
    <?php stat_card('PO menunggu persetujuan', (string) $poMenunggu); ?>
    <?php stat_card('Penjualan belum bayar', (string) $belumBayar); ?>
  </div>

<?php else:
  $stmt = $pdo->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(status = ?), 0) AS menunggu FROM pemesanan WHERE id_customer = ?');
  $stmt->execute(['menunggu', $user['id_user']]);
  $sum = $stmt->fetch();
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM penjualan WHERE id_customer = ? AND status = 'belum_bayar'");
  $stmt->execute([$user['id_user']]);
  $tagihan = (int) $stmt->fetchColumn();
  $stmt = $pdo->prepare('SELECT no_pemesanan, tanggal, status, total FROM pemesanan WHERE id_customer = ? ORDER BY tanggal DESC LIMIT 5');
  $stmt->execute([$user['id_user']]);
  $recent = $stmt->fetchAll();
  ?>
  <div class="stats">
    <?php stat_card('Total pesanan saya', (string) $sum['total']); ?>
    <?php stat_card('Menunggu persetujuan', (string) $sum['menunggu']); ?>
    <?php stat_card('Tagihan belum dibayar', (string) $tagihan); ?>
  </div>
  <h2>Pesanan terbaru</h2>
  <?php if (!$recent): ?>
    <p class="muted">Belum ada pesanan.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>No. PO</th>
            <th>Tanggal</th>
            <th>Status</th>
            <th class="num">Total</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recent as $p): ?>
            <tr>
              <td><?= e($p['no_pemesanan']) ?></td>
              <td><?= e($p['tanggal']) ?></td>
              <td><span class="badge"><?= e($p['status']) ?></span></td>
              <td class="num"><?= e(rupiah($p['total'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php if ($lowStock): ?>
  <h2>Stok menipis</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kode</th>
          <th>Barang</th>
          <th class="num">Stok</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lowStock as $b): ?>
          <tr>
            <td><?= e($b['kode_barang']) ?></td>
            <td><?= e($b['nama_barang']) ?></td>
            <td class="num"><?= (int) $b['stok'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php render_footer();