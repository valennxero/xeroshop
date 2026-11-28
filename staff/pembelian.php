<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/trx.php';
$staff = require_role(ROLE_ADMIN, ROLE_PEGAWAI);
$pdo   = db();
const PB_PATH = 'staff/pembelian.php';
const PB_MAX_LINES = 30;

$suppliers = $pdo->query('SELECT id_supplier, nama_supplier FROM supplier ORDER BY nama_supplier')->fetchAll();
$validSup  = array_map('intval', array_column($suppliers, 'id_supplier'));

/* ======================= POST: simpan pembelian ======================= */
if (is_post()) {
    if (post_str('do') !== 'simpan') {
        abort(404);
    }
    $idSup   = int_or_null($_POST['id_supplier'] ?? null);
    $catatan = post_str('catatan');
    $errors  = [];

    if ($idSup === null || !in_array($idSup, $validSup, true)) {
        $errors[] = 'Pilih supplier yang valid.';
    }
    if (mb_strlen($catatan) > 255) {
        $errors[] = 'Catatan maksimal 255 karakter.';
    }

    $ib = $_POST['item_barang'] ?? [];
    $iq = $_POST['item_qty'] ?? [];
    $ih = $_POST['item_harga'] ?? [];
    $lines = [];
    if (!is_array($ib) || !is_array($iq) || !is_array($ih)) {
        $errors[] = 'Data barang tidak valid.';
    } elseif (count($ib) > PB_MAX_LINES || count($iq) > PB_MAX_LINES || count($ih) > PB_MAX_LINES) {
        $errors[] = 'Maksimal ' . PB_MAX_LINES . ' baris barang per pembelian.';
    } else {
        $n = 0;
        for ($i = 0; $i < PB_MAX_LINES; $i++) {
            $b = isset($ib[$i]) && is_scalar($ib[$i]) ? trim((string)$ib[$i]) : '';
            $q = isset($iq[$i]) && is_scalar($iq[$i]) ? trim((string)$iq[$i]) : '';
            $h = isset($ih[$i]) && is_scalar($ih[$i]) ? trim((string)$ih[$i]) : '';
            if ($b === '' && $q === '' && $h === '') {
                continue;   // baris kosong diabaikan
            }
            $n++;
            $idB   = int_or_null($b);
            $qty   = filter_var($q, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
            $harga = parse_money($h);
            if ($idB === null) {
                $errors[] = "Baris $n: pilih barang.";
            } elseif ($qty === false) {
                $errors[] = "Baris $n: jumlah harus bilangan bulat 1-100000.";
            } elseif ($harga === null || $harga <= 0) {
                $errors[] = "Baris $n: harga beli harus angka lebih dari 0 (tanpa pemisah ribuan).";
            } else {
                $lines[] = [$idB, (int)$qty, to_cents($harga)];
            }
        }
        if ($n === 0) {
            $errors[] = 'Tambahkan minimal satu barang.';
        }
    }

    if (!$errors) {
        $res = create_pembelian((int)$idSup, $staff['id_user'], $lines, $catatan);
        if ($res['ok']) {
            clear_old();
            flash('success', 'Pembelian ' . $res['no'] . ' tersimpan. Stok barang sudah bertambah.');
            redirect(PB_PATH . '?id=' . (int)$res['id']);
        }
        $errors[] = $res['error'];
    }
    set_old($_POST);
    foreach ($errors as $m) {
        flash('error', $m);
    }
    redirect(PB_PATH . '?aksi=form');
}

/* ======================= GET: form ======================= */
if (($_GET['aksi'] ?? '') === 'form') {
    $barang = $pdo->query('SELECT id_barang, kode_barang, nama_barang, stok FROM barang ORDER BY nama_barang')->fetchAll();
    $old = $_SESSION['old'] ?? [];
    $oB  = is_array($old['item_barang'] ?? null) ? array_values($old['item_barang']) : [];
    $oQ  = is_array($old['item_qty'] ?? null) ? array_values($old['item_qty']) : [];
    $oH  = is_array($old['item_harga'] ?? null) ? array_values($old['item_harga']) : [];
    $rowCount = max(3, min(PB_MAX_LINES, count($oB)));
    $selSup = (string)field('id_supplier');

    render_header('Pembelian Baru');
    ?>
    <div class="page-head"><h1>Pembelian Baru (Restock)</h1>
      <a class="btn btn-secondary" href="<?= e(url(PB_PATH)) ?>">&larr; Kembali</a></div>
    <?php if (!$suppliers): ?>
      <p class="empty">Belum ada supplier.
        <?php if ($staff['role'] === ROLE_ADMIN): ?><a href="<?= e(url('admin/supplier.php')) ?>">Tambah supplier</a> terlebih dahulu.<?php else: ?>Minta administrator menambahkan supplier.<?php endif; ?></p>
    <?php elseif (!$barang): ?>
      <p class="empty">Belum ada barang. Tambahkan barang di menu Barang terlebih dahulu.</p>
    <?php else: ?>
    <section class="card">
    <form method="post" action="<?= e(url(PB_PATH)) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="simpan">
      <div class="form-grid">
        <div><label for="id_supplier">Supplier</label>
          <select id="id_supplier" name="id_supplier" required>
            <option value="">- pilih supplier -</option>
            <?php foreach ($suppliers as $s): ?>
              <option value="<?= (int)$s['id_supplier'] ?>" <?= $selSup === (string)$s['id_supplier'] ? 'selected' : '' ?>><?= e($s['nama_supplier']) ?></option>
            <?php endforeach; ?>
          </select></div>
        <div><label for="catatan">Catatan (opsional)</label>
          <input type="text" id="catatan" name="catatan" maxlength="255" value="<?= field('catatan') ?>"></div>
      </div>

      <h2>Barang yang dibeli</h2>
      <div class="table-wrap"><table class="lines">
        <thead><tr><th>Barang</th><th class="col-qty">Jumlah</th><th class="col-harga">Harga beli / unit (Rp)</th><th class="col-x"></th></tr></thead>
        <tbody id="lines-body">
        <?php for ($i = 0; $i < $rowCount; $i++): $sb = (string)($oB[$i] ?? ''); ?>
          <tr>
            <td><select name="item_barang[]">
                <option value="">- pilih barang -</option>
                <?php foreach ($barang as $b): ?>
                  <option value="<?= (int)$b['id_barang'] ?>" <?= $sb === (string)$b['id_barang'] ? 'selected' : '' ?>><?= e($b['kode_barang'] . ' - ' . $b['nama_barang'] . ' (stok ' . $b['stok'] . ')') ?></option>
                <?php endforeach; ?>
              </select></td>
            <td class="col-qty"><input type="number" name="item_qty[]" min="1" max="100000" value="<?= e(is_scalar($oQ[$i] ?? '') ? (string)($oQ[$i] ?? '') : '') ?>"></td>
            <td class="col-harga"><input type="text" inputmode="decimal" name="item_harga[]" value="<?= e(is_scalar($oH[$i] ?? '') ? (string)($oH[$i] ?? '') : '') ?>"></td>
            <td class="col-x"><button type="button" class="btn btn-small btn-secondary" data-remove-row="1" aria-label="Hapus baris">&times;</button></td>
          </tr>
        <?php endfor; ?>
        </tbody>
      </table></div>
      <button type="button" class="btn btn-secondary" data-add-row="#lines-body" data-max="<?= PB_MAX_LINES ?>">+ Tambah baris</button>
      <p class="muted">Harga tanpa pemisah ribuan, contoh 60000. Total dihitung otomatis oleh server. Stok bertambah saat disimpan dan pembelian tidak dapat diubah setelahnya.</p>
      <button type="submit" class="btn">Simpan pembelian</button>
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
    $st = $pdo->prepare('SELECT p.*, s.nama_supplier, u.nama AS nama_pegawai
                           FROM pembelian p JOIN supplier s ON s.id_supplier = p.id_supplier
                           LEFT JOIN users u ON u.id_user = p.id_pegawai WHERE p.id_pembelian = ?');
    $st->execute([$id]);
    $pb = $st->fetch();
    if (!$pb) {
        abort(404);
    }
    $st = $pdo->prepare('SELECT d.jumlah, d.harga_beli, d.subtotal, b.kode_barang, b.nama_barang
                           FROM detail_pembelian d JOIN barang b ON b.id_barang = d.id_barang
                          WHERE d.id_pembelian = ? ORDER BY d.id_detail');
    $st->execute([$id]);
    $items = $st->fetchAll();
    render_header('Detail Pembelian');
    ?>
    <div class="page-head"><h1>Detail Pembelian</h1>
      <a class="btn btn-secondary" href="<?= e(url(PB_PATH)) ?>">&larr; Kembali</a></div>
    <section class="card">
      <h2 style="margin-top:0"><?= e($pb['no_pembelian']) ?></h2>
      <p class="muted">Tanggal: <?= e($pb['tanggal']) ?> &middot; Supplier: <b><?= e($pb['nama_supplier']) ?></b> &middot; Dicatat oleh: <?= e($pb['nama_pegawai'] ?? '-') ?></p>
      <?php if (!empty($pb['catatan'])): ?><p><b>Catatan:</b> <?= e($pb['catatan']) ?></p><?php endif; ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Kode</th><th>Barang</th><th class="num">Harga beli</th><th class="num">Jumlah</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i): ?>
          <tr><td><?= e($i['kode_barang']) ?></td><td><?= e($i['nama_barang']) ?></td><td class="num"><?= e(rupiah($i['harga_beli'])) ?></td>
            <td class="num"><?= (int)$i['jumlah'] ?></td><td class="num"><?= e(rupiah($i['subtotal'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="4" class="num">Total</th><th class="num"><?= e(rupiah($pb['total'])) ?></th></tr></tfoot>
      </table></div>
    </section>
    <?php
    render_footer();
    exit;
}

/* ======================= GET: daftar ======================= */
$q      = trim((string)($_GET['q'] ?? ''));
$fSup   = int_or_null($_GET['supplier'] ?? null);
$where  = [];
$params = [];
if ($q !== '') {
    $like    = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
    $where[] = '(p.no_pembelian LIKE ? OR s.nama_supplier LIKE ?)';
    array_push($params, $like, $like);
}
if ($fSup !== null) {
    $where[]  = 'p.id_supplier = ?';
    $params[] = $fSup;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare('SELECT COUNT(*) FROM pembelian p JOIN supplier s ON s.id_supplier = p.id_supplier ' . $whereSql);
$st->execute($params);
[$page, $pages, $offset] = paginate((int)$st->fetchColumn(), 10, page_param());

$st = $pdo->prepare('SELECT p.id_pembelian, p.no_pembelian, p.tanggal, p.total, s.nama_supplier, u.nama AS nama_pegawai
                       FROM pembelian p JOIN supplier s ON s.id_supplier = p.id_supplier
                       LEFT JOIN users u ON u.id_user = p.id_pegawai ' . $whereSql
                    . ' ORDER BY p.id_pembelian DESC LIMIT 10 OFFSET ' . (int)$offset);
$st->execute($params);
$rows = $st->fetchAll();

render_header('Pembelian');
?>
<div class="page-head"><h1>Pembelian (Restock)</h1>
  <a class="btn" href="<?= e(url(PB_PATH . '?aksi=form')) ?>">+ Pembelian Baru</a></div>
<form method="get" class="toolbar" action="<?= e(url(PB_PATH)) ?>">
  <input type="text" name="q" placeholder="Cari no. pembelian / supplier" value="<?= e($q) ?>" maxlength="100">
  <select name="supplier"><option value="">Semua supplier</option>
    <?php foreach ($suppliers as $s): ?>
      <option value="<?= (int)$s['id_supplier'] ?>" <?= $fSup === (int)$s['id_supplier'] ? 'selected' : '' ?>><?= e($s['nama_supplier']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Cari</button>
</form>
<div class="table-wrap"><table>
  <thead><tr><th>No. Pembelian</th><th>Tanggal</th><th>Supplier</th><th>Dicatat oleh</th><th class="num">Total</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['no_pembelian']) ?></td><td><?= e($r['tanggal']) ?></td><td><?= e($r['nama_supplier']) ?></td><td><?= e($r['nama_pegawai'] ?? '-') ?></td>
      <td class="num"><?= e(rupiah($r['total'])) ?></td>
      <td class="actions"><a class="btn btn-small btn-secondary" href="<?= e(url(PB_PATH . '?id=' . (int)$r['id_pembelian'])) ?>">Detail</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada pembelian.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php render_pager($page, $pages, ['q' => $q, 'supplier' => $fSup ?? '']); ?>
<?php render_footer();