<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(ROLE_ADMIN);
$pdo = db();
const BRG_PATH = 'admin/barang.php';
 
$kategori = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();
$validKat = array_map('intval', array_column($kategori, 'id_kategori'));
 
/* ======================= POST ======================= */
if (is_post()) {
    $do = post_str('do');
    $id = int_or_null($_POST['id'] ?? null);
 
    if ($do === 'hapus') {
        if ($id === null) {
            abort(404);
        }
        $st = $pdo->prepare('SELECT gambar, kode_barang FROM barang WHERE id_barang = ?');
        $st->execute([$id]);
        $target = $st->fetch();
        if (!$target) {
            abort(404);
        }
        try {
            $pdo->prepare('DELETE FROM barang WHERE id_barang = ?')->execute([$id]);
            delete_upload('barang', $target['gambar']);
            audit('DELETE_BARANG', 'id=' . $id . ' ' . $target['kode_barang']);
            flash('success', 'Barang dihapus.');
        } catch (PDOException $e) {
            if (!is_fk_error($e)) {
                throw $e;
            }
            flash('error', 'Barang tidak dapat dihapus karena sudah dipakai di transaksi. Nonaktifkan saja.');
        }
        redirect(BRG_PATH);
    }
 
    if ($do !== 'simpan') {
        abort(404);
    }
 
    $existing = null;
    if ($id !== null) {
        $st = $pdo->prepare('SELECT * FROM barang WHERE id_barang = ?');
        $st->execute([$id]);
        $existing = $st->fetch();
        if (!$existing) {
            abort(404);
        }
    }
 
    $idKat = int_or_null($_POST['id_kategori'] ?? null);
    $kode  = strtoupper(post_str('kode_barang'));
    $nama  = post_str('nama_barang');
    $desk  = post_str('deskripsi');
    $hBeli = parse_money(post_str('harga_beli'));
    $hJual = parse_money(post_str('harga_jual'));
    $stok  = filter_var(post_str('stok'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
    $aktif = isset($_POST['is_active']) ? 1 : 0;
 
    $errors = [];
    if ($idKat === null || !in_array($idKat, $validKat, true)) {
        $errors[] = 'Kategori tidak valid.';
    }
    if (!preg_match('/^[A-Z0-9_-]{2,30}$/', $kode)) {
        $errors[] = 'Kode barang 2-30 karakter: huruf, angka, minus, atau underscore.';
    }
    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 150) {
        $errors[] = 'Nama barang harus 2-150 karakter.';
    }
    if (mb_strlen($desk) > 2000) {
        $errors[] = 'Deskripsi maksimal 2000 karakter.';
    }
    if ($hBeli === null || $hJual === null) {
        $errors[] = 'Harga harus berupa angka (tanpa pemisah ribuan), contoh 85000.';
    }
    if ($stok === false) {
        $errors[] = 'Stok harus bilangan bulat 0 atau lebih.';
    }
 
    $back = $id !== null ? BRG_PATH . '?aksi=form&id=' . $id : BRG_PATH . '?aksi=form';
    $gambar = null;
    if (!$errors) {
        try {
            $gambar = save_image_upload($_FILES['gambar'] ?? [], 'barang');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
    if ($errors) {
        set_old($_POST);
        foreach ($errors as $m) {
            flash('error', $m);
        }
        redirect($back);
    }
 
    try {
        if ($existing === null) {
            $st = $pdo->prepare('INSERT INTO barang (id_kategori, kode_barang, nama_barang, deskripsi, harga_beli, harga_jual, stok, gambar, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([$idKat, $kode, $nama, $desk !== '' ? $desk : null, $hBeli, $hJual, $stok, $gambar, $aktif]);
            audit('CREATE_BARANG', 'id=' . $pdo->lastInsertId() . ' ' . $kode);
            flash('success', 'Barang ditambahkan.');
        } else {
            $sets   = ['id_kategori = ?', 'kode_barang = ?', 'nama_barang = ?', 'deskripsi = ?', 'harga_beli = ?', 'harga_jual = ?', 'stok = ?', 'is_active = ?'];
            $params = [$idKat, $kode, $nama, $desk !== '' ? $desk : null, $hBeli, $hJual, $stok, $aktif];
            if ($gambar !== null) {
                $sets[] = 'gambar = ?';
                $params[] = $gambar;
            }
            $params[] = $id;
            $pdo->prepare('UPDATE barang SET ' . implode(', ', $sets) . ' WHERE id_barang = ?')->execute($params);
            if ($gambar !== null) {
                delete_upload('barang', $existing['gambar']);
            }
            audit('UPDATE_BARANG', 'id=' . $id);
            flash('success', 'Barang diperbarui.');
        }
    } catch (PDOException $e) {
        delete_upload('barang', $gambar);
        if (!is_dup_error($e)) {
            throw $e;
        }
        set_old($_POST);
        flash('error', 'Kode barang sudah dipakai.');
        redirect($back);
    }
    clear_old();
    redirect(BRG_PATH);
}
 
/* ======================= GET: form ======================= */
if (($_GET['aksi'] ?? '') === 'form') {
    $id  = int_or_null($_GET['id'] ?? null);
    $row = [];
    if ($id !== null) {
        $st = $pdo->prepare('SELECT * FROM barang WHERE id_barang = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) {
            abort(404);
        }
    }
    render_header($id ? 'Edit Barang' : 'Tambah Barang');
    ?>
    <div class="page-head"><h1><?= $id ? 'Edit Barang' : 'Tambah Barang' ?></h1>
      <a class="btn btn-secondary" href="<?= e(url(BRG_PATH)) ?>">&larr; Kembali</a></div>
    <section class="card">
    <form method="post" action="<?= e(url(BRG_PATH)) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="simpan">
      <?php if ($id): ?><input type="hidden" name="id" value="<?= (int)$id ?>"><?php endif; ?>
      <div class="form-grid">
        <div><label for="kode_barang">Kode barang</label>
          <input type="text" id="kode_barang" name="kode_barang" maxlength="30" required value="<?= field('kode_barang', $row) ?>"></div>
        <div><label for="id_kategori">Kategori</label>
          <select id="id_kategori" name="id_kategori" required>
            <?php $selK = (string)field('id_kategori', $row); foreach ($kategori as $k): ?>
              <option value="<?= (int)$k['id_kategori'] ?>" <?= $selK === (string)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
          </select></div>
        <div class="full"><label for="nama_barang">Nama barang</label>
          <input type="text" id="nama_barang" name="nama_barang" maxlength="150" required value="<?= field('nama_barang', $row) ?>"></div>
        <div class="full"><label for="deskripsi">Deskripsi</label>
          <textarea id="deskripsi" name="deskripsi" maxlength="2000"><?= field('deskripsi', $row) ?></textarea></div>
        <div><label for="harga_beli">Harga beli (Rp)</label>
          <input type="text" inputmode="decimal" id="harga_beli" name="harga_beli" required value="<?= field('harga_beli', $row, '0') ?>"></div>
        <div><label for="harga_jual">Harga jual (Rp)</label>
          <input type="text" inputmode="decimal" id="harga_jual" name="harga_jual" required value="<?= field('harga_jual', $row, '0') ?>"></div>
        <div><label for="stok">Stok</label>
          <input type="number" id="stok" name="stok" min="0" max="1000000" required value="<?= field('stok', $row, '0') ?>"></div>
        <div><label for="gambar">Gambar (JPG/PNG/WEBP, maks 2 MB)</label>
          <input type="file" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
          <?php if (!empty($row['gambar'])): ?>
            <img class="thumb-lg" src="<?= e(upload_url('barang', $row['gambar'])) ?>" alt="Gambar saat ini">
          <?php endif; ?></div>
      </div>
      <label class="check"><input type="checkbox" name="is_active" value="1" <?= field_checked('is_active', $row) ? 'checked' : '' ?>> Barang aktif (tampil di katalog)</label>
      <button type="submit" class="btn">Simpan</button>
    </form>
    </section>
    <?php
    clear_old();
    render_footer();
    exit;
}
 
/* ======================= GET: daftar ======================= */
$q      = trim((string)($_GET['q'] ?? ''));
$fKat   = int_or_null($_GET['kategori'] ?? null);
$where  = [];
$params = [];
if ($q !== '') {
    $like     = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
    $where[]  = '(b.nama_barang LIKE ? OR b.kode_barang LIKE ?)';
    array_push($params, $like, $like);
}
if ($fKat !== null) {
    $where[]  = 'b.id_kategori = ?';
    $params[] = $fKat;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
 
$st = $pdo->prepare('SELECT COUNT(*) FROM barang b ' . $whereSql);
$st->execute($params);
[$page, $pages, $offset] = paginate((int)$st->fetchColumn(), 10, page_param());
 
$st = $pdo->prepare('SELECT b.id_barang, b.kode_barang, b.nama_barang, b.harga_jual, b.stok, b.gambar, b.is_active, k.nama_kategori
                       FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori ' . $whereSql
                    . ' ORDER BY b.id_barang DESC LIMIT 10 OFFSET ' . (int)$offset);
$st->execute($params);
$rows = $st->fetchAll();
 
render_header('Barang');
?>
<div class="page-head"><h1>Barang</h1>
  <a class="btn" href="<?= e(url(BRG_PATH . '?aksi=form')) ?>">+ Tambah Barang</a></div>
<form method="get" class="toolbar" action="<?= e(url(BRG_PATH)) ?>">
  <input type="text" name="q" placeholder="Cari nama / kode" value="<?= e($q) ?>" maxlength="100">
  <select name="kategori"><option value="">Semua kategori</option>
    <?php foreach ($kategori as $k): ?>
      <option value="<?= (int)$k['id_kategori'] ?>" <?= $fKat === (int)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Cari</button>
</form>
<div class="table-wrap"><table>
  <thead><tr><th>Gambar</th><th>Kode</th><th>Nama</th><th>Kategori</th><th class="num">Harga jual</th><th class="num">Stok</th><th>Status</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php if ($r['gambar']): ?><img class="thumb" src="<?= e(upload_url('barang', $r['gambar'])) ?>" alt="<?= e($r['nama_barang']) ?>"><?php else: ?><span class="muted">-</span><?php endif; ?></td>
      <td><?= e($r['kode_barang']) ?></td><td><?= e($r['nama_barang']) ?></td><td><?= e($r['nama_kategori']) ?></td>
      <td class="num"><?= e(rupiah($r['harga_jual'])) ?></td><td class="num"><?= (int)$r['stok'] ?></td>
      <td><span class="badge <?= (int)$r['is_active'] ? 'badge-on' : 'badge-off' ?>"><?= (int)$r['is_active'] ? 'aktif' : 'nonaktif' ?></span></td>
      <td class="actions">
        <a class="btn btn-small btn-secondary" href="<?= e(url(BRG_PATH . '?aksi=form&id=' . (int)$r['id_barang'])) ?>">Edit</a>
        <?php delete_form(BRG_PATH, (int)$r['id_barang'], 'Hapus barang ' . $r['nama_barang'] . '?'); ?>
      </td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada data.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php render_pager($page, $pages, ['q' => $q, 'kategori' => $fKat ?? '']); ?>
<?php render_footer();
 