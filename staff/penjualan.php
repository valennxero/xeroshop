<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/trx.php';
$staff = require_role(ROLE_ADMIN, ROLE_PEGAWAI);
$pdo   = db();
const PJ_PATH = 'staff/penjualan.php';
const PJ_STATUSES = ['belum_bayar', 'dibayar', 'batal'];
const PJ_MAX_LINES = 30;

/* ======================= POST ======================= */
if (is_post()) {
    $do = post_str('do');

    /* ---- batalkan faktur (khusus administrator) ---- */
    if ($do === 'batal') {
        if ($staff['role'] !== ROLE_ADMIN) {
            audit('ACCESS_DENIED', 'batal faktur oleh ' . $staff['role']);
            abort(403, 'Hanya administrator yang dapat membatalkan faktur.');
        }
        $id = int_or_null($_POST['id'] ?? null);
        if ($id === null) {
            abort(404);
        }
        $res = cancel_penjualan($id, $staff['id_user']);
        flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Faktur dibatalkan dan stok dikembalikan.' : $res['error']);
        redirect(PJ_PATH . '?id=' . $id);
    }

    /* ---- simpan penjualan langsung ---- */
    if ($do !== 'simpan') {
        abort(404);
    }
    $idCust  = int_or_null($_POST['id_customer'] ?? null);
    $catatan = post_str('catatan');
    $errors  = [];
    if ($idCust === null) {
        $errors[] = 'Pilih customer.';
    }
    if (mb_strlen($catatan) > 150) {
        $errors[] = 'Catatan maksimal 150 karakter.';
    }

    $ib = $_POST['item_barang'] ?? [];
    $iq = $_POST['item_qty'] ?? [];
    $lines = [];
    if (!is_array($ib) || !is_array($iq)) {
        $errors[] = 'Data barang tidak valid.';
    } elseif (count($ib) > PJ_MAX_LINES || count($iq) > PJ_MAX_LINES) {
        $errors[] = 'Maksimal ' . PJ_MAX_LINES . ' baris barang.';
    } else {
        $n = 0;
        for ($i = 0; $i < PJ_MAX_LINES; $i++) {
            $b = isset($ib[$i]) && is_scalar($ib[$i]) ? trim((string)$ib[$i]) : '';
            $q = isset($iq[$i]) && is_scalar($iq[$i]) ? trim((string)$iq[$i]) : '';
            if ($b === '' && $q === '') {
                continue;
            }
            $n++;
            $idB = int_or_null($b);
            $qty = filter_var($q, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
            if ($idB === null) {
                $errors[] = "Baris $n: pilih barang.";
            } elseif ($qty === false) {
                $errors[] = "Baris $n: jumlah harus bilangan bulat 1-100000.";
            } else {
                $lines[] = [$idB, (int)$qty];
            }
        }
        if ($n === 0) {
            $errors[] = 'Tambahkan minimal satu barang.';
        }
    }

    if (!$errors) {
        $res = create_penjualan_langsung((int)$idCust, $staff['id_user'], $lines, $catatan);   // harga dari DB
        if ($res['ok']) {
            clear_old();
            flash('success', 'Penjualan ' . $res['no'] . ' tersimpan (dibayar tunai). Stok sudah dikurangi.');
            redirect(PJ_PATH . '?id=' . (int)$res['id']);
        }
        $errors[] = $res['error'];
    }
    set_old($_POST);
    foreach ($errors as $m) {
        flash('error', $m);
    }
    redirect(PJ_PATH . '?aksi=form');
}

/* ======================= GET: form penjualan langsung ======================= */
if (($_GET['aksi'] ?? '') === 'form') {
    $customers = $pdo->query("SELECT u.id_user, u.nama, u.email FROM users u JOIN roles r ON r.id_role = u.id_role
                               WHERE r.nama_role = 'customer' AND u.is_active = 1 ORDER BY u.nama")->fetchAll();
    $barang = $pdo->query('SELECT id_barang, kode_barang, nama_barang, harga_jual, stok FROM barang WHERE is_active = 1 AND stok > 0 ORDER BY nama_barang')->fetchAll();
    $old = $_SESSION['old'] ?? [];
    $oB  = is_array($old['item_barang'] ?? null) ? array_values($old['item_barang']) : [];
    $oQ  = is_array($old['item_qty'] ?? null) ? array_values($old['item_qty']) : [];
    $rowCount = max(3, min(PJ_MAX_LINES, count($oB)));
    $selCust  = (string)field('id_customer');

    render_header('Penjualan Langsung');
    ?>
    <div class="page-head"><h1>Penjualan Langsung (Tunai)</h1>
      <a class="btn btn-secondary" href="<?= e(url(PJ_PATH)) ?>">&larr; Kembali</a></div>
    <?php if (!$customers): ?>
      <p class="empty">Belum ada customer aktif. Customer mendaftar lewat halaman register, atau admin menambahkannya di Kelola User.</p>
    <?php elseif (!$barang): ?>
      <p class="empty">Tidak ada barang aktif yang stoknya tersedia.</p>
    <?php else: ?>
    <section class="card">
    <p class="muted">Untuk pembeli yang membayar langsung di tempat. Harga diambil dari data barang, pembayaran tunai langsung dicatat lunas, dan stok dikurangi saat disimpan.</p>
    <form method="post" action="<?= e(url(PJ_PATH)) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="simpan">
      <div class="form-grid">
        <div><label for="id_customer">Customer</label>
          <select id="id_customer" name="id_customer" required>
            <option value="">- pilih customer -</option>
            <?php foreach ($customers as $c): ?>
              <option value="<?= (int)$c['id_user'] ?>" <?= $selCust === (string)$c['id_user'] ? 'selected' : '' ?>><?= e($c['nama'] . ' (' . $c['email'] . ')') ?></option>
            <?php endforeach; ?>
          </select></div>
        <div><label for="catatan">Catatan (opsional)</label>
          <input type="text" id="catatan" name="catatan" maxlength="150" value="<?= field('catatan') ?>"></div>
      </div>
      <h2>Barang</h2>
      <div class="table-wrap"><table class="lines">
        <thead><tr><th>Barang</th><th class="col-qty">Jumlah</th><th class="col-x"></th></tr></thead>
        <tbody id="lines-body">
        <?php for ($i = 0; $i < $rowCount; $i++): $sb = (string)($oB[$i] ?? ''); ?>
          <tr>
            <td><select name="item_barang[]">
                <option value="">- pilih barang -</option>
                <?php foreach ($barang as $b): ?>
                  <option value="<?= (int)$b['id_barang'] ?>" <?= $sb === (string)$b['id_barang'] ? 'selected' : '' ?>><?= e($b['kode_barang'] . ' - ' . $b['nama_barang'] . ' (' . rupiah($b['harga_jual']) . ', stok ' . $b['stok'] . ')') ?></option>
                <?php endforeach; ?>
              </select></td>
            <td class="col-qty"><input type="number" name="item_qty[]" min="1" max="100000" value="<?= e(is_scalar($oQ[$i] ?? '') ? (string)($oQ[$i] ?? '') : '') ?>"></td>
            <td class="col-x"><button type="button" class="btn btn-small btn-secondary" data-remove-row="1" aria-label="Hapus baris">&times;</button></td>
          </tr>
        <?php endfor; ?>
        </tbody>
      </table></div>
      <button type="button" class="btn btn-secondary" data-add-row="#lines-body" data-max="<?= PJ_MAX_LINES ?>">+ Tambah baris</button>
      <p class="muted">Total dihitung otomatis oleh server.</p>
      <button type="submit" class="btn">Simpan penjualan</button>
    </form>
    </section>
    <?php endif; ?>
    <?php
    clear_old();
    render_footer();
    exit;
}

/* ======================= GET: detail ======================= */
$id = int_or_null($_GET['id'] ?? null);
if ($id !== null) {
    $st = $pdo->prepare('SELECT p.*, c.nama AS nama_customer, c.email AS email_customer, g.nama AS nama_pegawai, m.no_pemesanan
                           FROM penjualan p JOIN users c ON c.id_user = p.id_customer
                           LEFT JOIN users g ON g.id_user = p.id_pegawai
                           LEFT JOIN pemesanan m ON m.id_pemesanan = p.id_pemesanan WHERE p.id_penjualan = ?');
    $st->execute([$id]);
    $pj = $st->fetch();
    if (!$pj) {
        abort(404);
    }
    $st = $pdo->prepare('SELECT d.jumlah, d.harga_satuan, d.subtotal, b.kode_barang, b.nama_barang
                           FROM detail_penjualan d JOIN barang b ON b.id_barang = d.id_barang WHERE d.id_penjualan = ? ORDER BY b.nama_barang');
    $st->execute([$id]);
    $items = $st->fetchAll();
    $st = $pdo->prepare('SELECT id_pembayaran, metode, jumlah_bayar, status, tanggal_bayar, catatan_verifikasi FROM pembayaran WHERE id_penjualan = ? ORDER BY id_pembayaran DESC');
    $st->execute([$id]);
    $bayar = $st->fetchAll();

    render_header('Detail Penjualan');
    ?>
    <div class="page-head"><h1>Detail Penjualan</h1>
      <a class="btn btn-secondary" href="<?= e(url(PJ_PATH)) ?>">&larr; Kembali</a></div>
    <section class="card">
      <div class="page-head"><h2 style="margin:0"><?= e($pj['no_faktur']) ?></h2><?= status_badge($pj['status']) ?></div>
      <p class="muted">Tanggal: <?= e($pj['tanggal']) ?> &middot; Customer: <b><?= e($pj['nama_customer']) ?></b> (<?= e($pj['email_customer']) ?>)
        &middot; Diproses: <?= e($pj['nama_pegawai'] ?? '-') ?></p>
      <p class="muted">Sumber:
        <?php if ($pj['id_pemesanan'] !== null): ?>
          <a href="<?= e(url('staff/pemesanan.php?id=' . (int)$pj['id_pemesanan'])) ?>"><?= e($pj['no_pemesanan']) ?></a> (dari pemesanan)
        <?php else: ?>Penjualan langsung<?php endif; ?></p>
      <div class="table-wrap"><table>
        <thead><tr><th>Kode</th><th>Barang</th><th class="num">Harga</th><th class="num">Jumlah</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i): ?>
          <tr><td><?= e($i['kode_barang']) ?></td><td><?= e($i['nama_barang']) ?></td><td class="num"><?= e(rupiah($i['harga_satuan'])) ?></td>
            <td class="num"><?= (int)$i['jumlah'] ?></td><td class="num"><?= e(rupiah($i['subtotal'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="4" class="num">Total</th><th class="num"><?= e(rupiah($pj['total'])) ?></th></tr></tfoot>
      </table></div>
    </section>

    <h2>Pembayaran</h2>
    <?php if (!$bayar): ?>
      <p class="muted">Belum ada pembayaran untuk faktur ini.</p>
    <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Tanggal</th><th>Metode</th><th class="num">Jumlah</th><th>Status</th><th>Catatan</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($bayar as $b): ?>
        <tr><td><?= e($b['tanggal_bayar']) ?></td><td><?= e($b['metode']) ?></td><td class="num"><?= e(rupiah($b['jumlah_bayar'])) ?></td>
          <td><?= status_badge($b['status']) ?></td><td><?= e($b['catatan_verifikasi']) ?></td>
          <td class="actions"><?php if ($staff['role'] === ROLE_ADMIN): ?>
            <a class="btn btn-small <?= $b['status'] === 'menunggu_verifikasi' ? '' : 'btn-secondary' ?>" href="<?= e(url('admin/pembayaran.php?id=' . (int)$b['id_pembayaran'])) ?>"><?= $b['status'] === 'menunggu_verifikasi' ? 'Periksa' : 'Detail' ?></a>
          <?php endif; ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>

    <?php if ($staff['role'] === ROLE_ADMIN && $pj['status'] === 'belum_bayar'): ?>
      <form method="post" action="<?= e(url(PJ_PATH)) ?>" data-confirm="Batalkan faktur ini? Stok akan dikembalikan.">
        <?= csrf_field() ?><input type="hidden" name="do" value="batal"><input type="hidden" name="id" value="<?= (int)$pj['id_penjualan'] ?>">
        <button type="submit" class="btn btn-danger">Batalkan faktur</button>
      </form>
    <?php endif; ?>
    <?php
    render_footer();
    exit;
}

/* ======================= GET: daftar ======================= */
$q       = trim((string)($_GET['q'] ?? ''));
$fStatus = (string)($_GET['status'] ?? '');
$fSumber = (string)($_GET['sumber'] ?? '');
$dari    = date_param(trim((string)($_GET['dari'] ?? '')));
$sampai  = date_param(trim((string)($_GET['sampai'] ?? '')));
if (!in_array($fStatus, PJ_STATUSES, true)) {
    $fStatus = '';
}
if (!in_array($fSumber, ['po', 'langsung'], true)) {
    $fSumber = '';
}
$where  = [];
$params = [];
if ($q !== '') {
    $like    = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
    $where[] = '(p.no_faktur LIKE ? OR c.nama LIKE ?)';
    array_push($params, $like, $like);
}
if ($fStatus !== '') {
    $where[]  = 'p.status = ?';
    $params[] = $fStatus;
}
if ($fSumber === 'po') {
    $where[] = 'p.id_pemesanan IS NOT NULL';
} elseif ($fSumber === 'langsung') {
    $where[] = 'p.id_pemesanan IS NULL';
}
if ($dari !== null) {
    $where[]  = 'p.tanggal >= ?';
    $params[] = $dari . ' 00:00:00';
}
if ($sampai !== null) {
    $where[]  = 'p.tanggal < DATE_ADD(?, INTERVAL 1 DAY)';
    $params[] = $sampai;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare('SELECT COUNT(*) FROM penjualan p JOIN users c ON c.id_user = p.id_customer ' . $whereSql);
$st->execute($params);
[$page, $pages, $offset] = paginate((int)$st->fetchColumn(), 10, page_param());

$st = $pdo->prepare('SELECT p.id_penjualan, p.no_faktur, p.tanggal, p.status, p.total, p.id_pemesanan, c.nama AS nama_customer,
                            (SELECT b.status FROM pembayaran b WHERE b.id_penjualan = p.id_penjualan ORDER BY b.id_pembayaran DESC LIMIT 1) AS bayar_terakhir
                       FROM penjualan p JOIN users c ON c.id_user = p.id_customer ' . $whereSql
                    . ' ORDER BY p.id_penjualan DESC LIMIT 10 OFFSET ' . (int)$offset);
$st->execute($params);
$rows = $st->fetchAll();

render_header('Penjualan');
?>
<div class="page-head"><h1>Penjualan</h1>
  <a class="btn" href="<?= e(url(PJ_PATH . '?aksi=form')) ?>">+ Penjualan Langsung</a></div>
<form method="get" class="toolbar" action="<?= e(url(PJ_PATH)) ?>">
  <input type="text" name="q" placeholder="Cari faktur / customer" value="<?= e($q) ?>" maxlength="100">
  <select name="status"><option value="">Semua status</option>
    <?php foreach (PJ_STATUSES as $s): ?><option value="<?= e($s) ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $s)) ?></option><?php endforeach; ?>
  </select>
  <select name="sumber"><option value="">Semua sumber</option>
    <option value="po" <?= $fSumber === 'po' ? 'selected' : '' ?>>Dari PO</option>
    <option value="langsung" <?= $fSumber === 'langsung' ? 'selected' : '' ?>>Langsung</option></select>
  <label class="inline-label">Dari <input type="date" name="dari" value="<?= e((string)$dari) ?>"></label>
  <label class="inline-label">Sampai <input type="date" name="sampai" value="<?= e((string)$sampai) ?>"></label>
  <button class="btn" type="submit">Filter</button>
</form>
<div class="table-wrap"><table>
  <thead><tr><th>Faktur</th><th>Tanggal</th><th>Customer</th><th>Sumber</th><th class="num">Total</th><th>Status</th><th>Bukti bayar</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['no_faktur']) ?></td><td><?= e($r['tanggal']) ?></td><td><?= e($r['nama_customer']) ?></td>
      <td><?= $r['id_pemesanan'] !== null ? 'PO' : 'Langsung' ?></td><td class="num"><?= e(rupiah($r['total'])) ?></td>
      <td><?= status_badge($r['status']) ?></td><td><?= $r['bayar_terakhir'] ? status_badge($r['bayar_terakhir']) : '<span class="muted">-</span>' ?></td>
      <td class="actions"><a class="btn btn-small btn-secondary" href="<?= e(url(PJ_PATH . '?id=' . (int)$r['id_penjualan'])) ?>">Detail</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada data penjualan.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php render_pager($page, $pages, ['q' => $q, 'status' => $fStatus, 'sumber' => $fSumber, 'dari' => (string)$dari, 'sampai' => (string)$sampai]); ?>
<?php render_footer();