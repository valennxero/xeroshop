<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/trx.php';
$admin = require_role(ROLE_ADMIN);   // hanya administrator yang boleh memverifikasi pembayaran
$pdo   = db();
const VER_PATH = 'admin/pembayaran.php';
const BAYAR_STATUSES = ['menunggu_verifikasi', 'diterima', 'ditolak'];

/* ---------- POST: terima / tolak ---------- */
if (is_post()) {
    $do = post_str('do');
    $id = int_or_null($_POST['id'] ?? null);
    if ($id === null || !in_array($do, ['terima', 'tolak'], true)) {
        abort(404);
    }
    $catatan = post_str('catatan');
    if (mb_strlen($catatan) > 255) {
        flash('error', 'Catatan maksimal 255 karakter.');
        redirect(VER_PATH . '?id=' . $id);
    }
    if ($do === 'tolak' && mb_strlen($catatan) < 3) {
        flash('error', 'Alasan penolakan wajib diisi (minimal 3 karakter).');
        redirect(VER_PATH . '?id=' . $id);
    }
    $res = verify_pembayaran($id, $admin['id_user'], $do === 'terima', $catatan);
    if ($res['ok']) {
        flash('success', $do === 'terima' ? 'Pembayaran diterima. Dana masuk, faktur lunas dan PO selesai.' : 'Pembayaran ditolak. Customer dapat mengunggah ulang bukti.');
    } else {
        flash('error', $res['error']);
    }
    redirect(VER_PATH . '?id=' . $id);
}

/* ---------- GET: detail ---------- */
$id = int_or_null($_GET['id'] ?? null);
if ($id !== null) {
    $st = $pdo->prepare('SELECT b.*, p.no_faktur, p.total AS total_faktur, p.status AS status_faktur, p.id_pemesanan,
                                u.nama AS nama_customer, u.email AS email_customer, v.nama AS nama_verifikator
                           FROM pembayaran b
                           JOIN penjualan p ON p.id_penjualan = b.id_penjualan
                           JOIN users u ON u.id_user = p.id_customer
                           LEFT JOIN users v ON v.id_user = b.id_verifikator
                          WHERE b.id_pembayaran = ?');
    $st->execute([$id]);
    $by = $st->fetch();
    if (!$by) {
        abort(404);
    }
    render_header('Verifikasi Pembayaran');
    ?>
    <div class="page-head"><h1>Verifikasi Pembayaran</h1>
      <a class="btn btn-secondary" href="<?= e(url(VER_PATH)) ?>">&larr; Kembali</a></div>
    <section class="card">
      <div class="page-head"><h2 style="margin:0"><?= e($by['no_faktur']) ?></h2><?= status_badge($by['status']) ?></div>
      <div class="form-grid" style="margin-top:12px">
        <div><b>Customer</b><br><?= e($by['nama_customer']) ?><br><span class="muted"><?= e($by['email_customer']) ?></span></div>
        <div><b>Dikirim</b><br><?= e($by['tanggal_bayar']) ?></div>
        <div><b>Total faktur</b><br><?= e(rupiah($by['total_faktur'])) ?></div>
        <div><b>Jumlah dibayar</b><br><?= e(rupiah($by['jumlah_bayar'])) ?>
          <?php if (to_cents($by['jumlah_bayar']) !== to_cents($by['total_faktur'])): ?><br><span class="text-danger">Tidak sama dengan total faktur!</span><?php endif; ?></div>
      </div>
      <?php if ($by['status'] !== 'menunggu_verifikasi'): ?>
        <p class="muted" style="margin-top:12px">Diverifikasi oleh <?= e($by['nama_verifikator'] ?? '-') ?> pada <?= e($by['tanggal_verifikasi']) ?>.
          <?php if ($by['catatan_verifikasi']): ?>Catatan: <?= e($by['catatan_verifikasi']) ?><?php endif; ?></p>
      <?php endif; ?>
      <h3>Bukti pembayaran</h3>
      <?php if ($by['bukti_bayar']): ?>
        <a href="<?= e(url('bukti.php?id=' . (int)$by['id_pembayaran'])) ?>" target="_blank" rel="noopener">
          <img class="bukti" src="<?= e(url('bukti.php?id=' . (int)$by['id_pembayaran'])) ?>" alt="Bukti pembayaran <?= e($by['no_faktur']) ?>"></a>
      <?php else: ?><p class="muted">Tidak ada file.</p><?php endif; ?>
    </section>

    <?php if ($by['status'] === 'menunggu_verifikasi'): ?>
    <section class="card" style="margin-top:20px">
      <h2 style="margin-top:0">Keputusan</h2>
      <form method="post" action="<?= e(url(VER_PATH)) ?>" data-confirm="Terima pembayaran ini? Faktur akan lunas dan PO selesai.">
        <?= csrf_field() ?><input type="hidden" name="do" value="terima"><input type="hidden" name="id" value="<?= (int)$by['id_pembayaran'] ?>">
        <label for="catatan_t">Catatan (opsional)</label>
        <input type="text" id="catatan_t" name="catatan" maxlength="255">
        <button type="submit" class="btn">Terima pembayaran</button>
      </form>
      <hr class="sep">
      <form method="post" action="<?= e(url(VER_PATH)) ?>" data-confirm="Tolak bukti pembayaran ini?">
        <?= csrf_field() ?><input type="hidden" name="do" value="tolak"><input type="hidden" name="id" value="<?= (int)$by['id_pembayaran'] ?>">
        <label for="catatan_r">Alasan penolakan (wajib)</label>
        <input type="text" id="catatan_r" name="catatan" maxlength="255" required>
        <button type="submit" class="btn btn-danger">Tolak</button>
      </form>
    </section>
    <?php endif; ?>
    <?php
    render_footer();
    exit;
}

/* ---------- GET: daftar ---------- */
$fStatus = (string)($_GET['status'] ?? '');
if (!in_array($fStatus, BAYAR_STATUSES, true)) {
    $fStatus = '';
}
$whereSql = $fStatus !== '' ? 'WHERE b.status = ?' : '';
$params   = $fStatus !== '' ? [$fStatus] : [];

$st = $pdo->prepare('SELECT COUNT(*) FROM pembayaran b ' . $whereSql);
$st->execute($params);
[$page, $pages, $offset] = paginate((int)$st->fetchColumn(), 10, page_param());

$st = $pdo->prepare('SELECT b.id_pembayaran, b.jumlah_bayar, b.status, b.tanggal_bayar, p.no_faktur, u.nama
                       FROM pembayaran b JOIN penjualan p ON p.id_penjualan = b.id_penjualan JOIN users u ON u.id_user = p.id_customer '
                    . $whereSql . ' ORDER BY (b.status = \'menunggu_verifikasi\') DESC, b.id_pembayaran DESC LIMIT 10 OFFSET ' . (int)$offset);
$st->execute($params);
$rows = $st->fetchAll();

render_header('Verifikasi Pembayaran');
?>
<div class="page-head"><h1>Verifikasi Pembayaran</h1></div>
<form method="get" class="toolbar" action="<?= e(url(VER_PATH)) ?>">
  <select name="status"><option value="">Semua status</option>
    <?php foreach (BAYAR_STATUSES as $s): ?><option value="<?= e($s) ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $s)) ?></option><?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Filter</button>
</form>
<div class="table-wrap"><table>
  <thead><tr><th>Dikirim</th><th>Faktur</th><th>Customer</th><th class="num">Jumlah</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['tanggal_bayar']) ?></td><td><?= e($r['no_faktur']) ?></td><td><?= e($r['nama']) ?></td>
      <td class="num"><?= e(rupiah($r['jumlah_bayar'])) ?></td><td><?= status_badge($r['status']) ?></td>
      <td class="actions"><a class="btn btn-small <?= $r['status'] === 'menunggu_verifikasi' ? '' : 'btn-secondary' ?>" href="<?= e(url(VER_PATH . '?id=' . (int)$r['id_pembayaran'])) ?>"><?= $r['status'] === 'menunggu_verifikasi' ? 'Periksa' : 'Detail' ?></a></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada pembayaran.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php render_pager($page, $pages, ['status' => $fStatus]); ?>
<?php render_footer();