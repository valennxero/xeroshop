<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/trx.php';
$user = require_role(ROLE_CUSTOMER);
$pdo  = db();
const BYR_PATH = 'customer/pembayaran.php';

/* ---------- POST: unggah bukti bayar ---------- */
if (is_post()) {
    if (post_str('do') !== 'upload') {
        abort(404);
    }
    $idPj = int_or_null($_POST['id_penjualan'] ?? null);
    if ($idPj === null) {
        abort(404);
    }
    $back = BYR_PATH . '?id=' . $idPj;

    try {
        $file = save_image_upload($_FILES['bukti'] ?? [], 'bukti');
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
        redirect($back);
    }
    if ($file === null) {
        flash('error', 'Pilih foto bukti pembayaran terlebih dahulu.');
        redirect($back);
    }

    $res = submit_bukti_bayar($idPj, $user['id_user'], $file);
    if (!$res['ok']) {
        delete_upload('bukti', $file);   // file tidak jadi dipakai
        flash('error', $res['error']);
        redirect($res['error'] === 'Tagihan tidak ditemukan.' ? BYR_PATH : $back);
    }
    flash('success', 'Bukti pembayaran terkirim. Mohon tunggu verifikasi admin.');
    redirect($back);
}

/* ---------- GET: detail tagihan ---------- */
$id = int_or_null($_GET['id'] ?? null);
if ($id !== null) {
    $st = $pdo->prepare('SELECT id_penjualan, id_pemesanan, id_customer, no_faktur, tanggal, status, total FROM penjualan WHERE id_penjualan = ?');
    $st->execute([$id]);
    $pj = $st->fetch();
    if (!$pj) {
        abort(404);
    }
    require_owner_or_staff((int)$pj['id_customer']);   // faktur milik orang lain => 404

    $st = $pdo->prepare('SELECT d.jumlah, d.harga_satuan, d.subtotal, b.nama_barang
                           FROM detail_penjualan d JOIN barang b ON b.id_barang = d.id_barang
                          WHERE d.id_penjualan = ? ORDER BY b.nama_barang');
    $st->execute([$id]);
    $items = $st->fetchAll();

    $st = $pdo->prepare('SELECT id_pembayaran, metode, bukti_bayar, jumlah_bayar, status, tanggal_bayar, catatan_verifikasi, tanggal_verifikasi
                           FROM pembayaran WHERE id_penjualan = ? ORDER BY id_pembayaran DESC');
    $st->execute([$id]);
    $bayar = $st->fetchAll();
    $pending = false;
    foreach ($bayar as $b) {
        if ($b['status'] === 'menunggu_verifikasi') {
            $pending = true;
        }
    }

    render_header('Pembayaran');
    ?>
    <div class="page-head"><h1>Pembayaran</h1>
      <a class="btn btn-secondary" href="<?= e(url(BYR_PATH)) ?>">&larr; Daftar tagihan</a></div>

    <section class="card">
      <div class="page-head"><h2 style="margin:0"><?= e($pj['no_faktur']) ?></h2><?= status_badge($pj['status']) ?></div>
      <p class="muted">Tanggal: <?= e($pj['tanggal']) ?></p>
      <div class="table-wrap"><table>
        <thead><tr><th>Barang</th><th class="num">Harga</th><th class="num">Jumlah</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i): ?>
          <tr><td><?= e($i['nama_barang']) ?></td><td class="num"><?= e(rupiah($i['harga_satuan'])) ?></td>
            <td class="num"><?= (int)$i['jumlah'] ?></td><td class="num"><?= e(rupiah($i['subtotal'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="3" class="num">Total tagihan</th><th class="num"><?= e(rupiah($pj['total'])) ?></th></tr></tfoot>
      </table></div>
    </section>

    <?php if ($pj['status'] === 'belum_bayar'): ?>
    <section class="card" style="margin-top:20px">
      <h2 style="margin-top:0">Bayar dengan QR Code</h2>
      <div class="pay-grid">
        <div class="qr-box">
          <img src="<?= e(url('assets/qrcodepayment.png')) ?>" alt="QR Code pembayaran" class="qr">
          <div class="price"><?= e(rupiah($pj['total'])) ?></div>
          <small class="muted">Bayar tepat sesuai nominal tagihan.</small>
        </div>
        <div>
          <ol class="steps">
            <li>Scan QR Code di samping dengan aplikasi pembayaran Anda.</li>
            <li>Bayar sesuai total tagihan.</li>
            <li>Foto atau screenshot bukti pembayaran, lalu unggah di bawah.</li>
            <li>Admin akan memeriksa bukti Anda. Setelah disetujui, tagihan berstatus <b>dibayar</b>.</li>
          </ol>
          <?php if ($pending): ?>
            <div class="alert alert-success">Bukti pembayaran Anda sedang menunggu verifikasi admin.</div>
          <?php else: ?>
            <form method="post" action="<?= e(url(BYR_PATH)) ?>" enctype="multipart/form-data">
              <?= csrf_field() ?>
              <input type="hidden" name="do" value="upload">
              <input type="hidden" name="id_penjualan" value="<?= (int)$pj['id_penjualan'] ?>">
              <label for="bukti">Foto bukti pembayaran (JPG/PNG/WEBP, maks 2 MB)</label>
              <input type="file" id="bukti" name="bukti" accept="image/jpeg,image/png,image/webp" required>
              <button type="submit" class="btn">Kirim bukti</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </section>
    <?php elseif ($pj['status'] === 'dibayar'): ?>
      <div class="alert alert-success" style="margin-top:20px">Pembayaran sudah diterima. Terima kasih!</div>
    <?php endif; ?>

    <?php if ($bayar): ?>
    <h2>Riwayat pembayaran</h2>
    <div class="table-wrap"><table>
      <thead><tr><th>Tanggal kirim</th><th class="num">Jumlah</th><th>Status</th><th>Catatan admin</th><th>Bukti</th></tr></thead>
      <tbody>
      <?php foreach ($bayar as $b): ?>
        <tr><td><?= e($b['tanggal_bayar']) ?></td><td class="num"><?= e(rupiah($b['jumlah_bayar'])) ?></td>
          <td><?= status_badge($b['status']) ?></td><td><?= e($b['catatan_verifikasi']) ?></td>
          <td><?php if ($b['bukti_bayar']): ?><a href="<?= e(url('bukti.php?id=' . (int)$b['id_pembayaran'])) ?>" target="_blank" rel="noopener">Lihat</a><?php else: ?><span class="muted"><?= e($b['metode']) ?></span><?php endif; ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
    <?php
    render_footer();
    exit;
}

/* ---------- GET: daftar tagihan ---------- */
$st = $pdo->prepare('SELECT COUNT(*) FROM penjualan WHERE id_customer = ?');
$st->execute([$user['id_user']]);
[$page, $pages, $offset] = paginate((int)$st->fetchColumn(), 10, page_param());

$st = $pdo->prepare('SELECT p.id_penjualan, p.no_faktur, p.tanggal, p.status, p.total,
                            (SELECT b.status FROM pembayaran b WHERE b.id_penjualan = p.id_penjualan ORDER BY b.id_pembayaran DESC LIMIT 1) AS bayar_terakhir
                       FROM penjualan p WHERE p.id_customer = ? ORDER BY p.id_penjualan DESC LIMIT 10 OFFSET ' . (int)$offset);
$st->execute([$user['id_user']]);
$rows = $st->fetchAll();

render_header('Tagihan');
?>
<div class="page-head"><h1>Tagihan Saya</h1></div>
<div class="table-wrap"><table>
  <thead><tr><th>No. Faktur</th><th>Tanggal</th><th class="num">Total</th><th>Status</th><th>Pembayaran terakhir</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['no_faktur']) ?></td><td><?= e($r['tanggal']) ?></td><td class="num"><?= e(rupiah($r['total'])) ?></td>
      <td><?= status_badge($r['status']) ?></td><td><?= $r['bayar_terakhir'] ? status_badge($r['bayar_terakhir']) : '<span class="muted">-</span>' ?></td>
      <td class="actions"><a class="btn btn-small <?= $r['status'] === 'belum_bayar' ? '' : 'btn-secondary' ?>" href="<?= e(url(BYR_PATH . '?id=' . (int)$r['id_penjualan'])) ?>"><?= $r['status'] === 'belum_bayar' ? 'Bayar' : 'Detail' ?></a></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada tagihan. Tagihan muncul setelah PO Anda disetujui.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php render_pager($page, $pages, []); ?>
<?php render_footer();