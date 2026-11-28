<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(ROLE_ADMIN);   // master data hanya untuk administrator
$pdo = db();
const SUP_PATH = 'admin/supplier.php';

/* ---------- POST ---------- */
if (is_post()) {
    $do = post_str('do');
    $id = int_or_null($_POST['id'] ?? null);

    if ($do === 'hapus') {
        if ($id === null) {
            abort(404);
        }
        try {
            $st = $pdo->prepare('DELETE FROM supplier WHERE id_supplier = ?');
            $st->execute([$id]);
            if ($st->rowCount() === 0) {
                abort(404);
            }
            audit('DELETE_SUPPLIER', 'id=' . $id);
            flash('success', 'Supplier dihapus.');
        } catch (PDOException $e) {
            if (!is_fk_error($e)) {
                throw $e;
            }
            flash('error', 'Supplier tidak dapat dihapus karena sudah memiliki riwayat pembelian.');
        }
        redirect(SUP_PATH);
    }

    if ($do !== 'simpan') {
        abort(404);
    }

    $nama   = post_str('nama_supplier');
    $hp     = post_str('no_hp');
    $alamat = post_str('alamat');
    $errors = [];
    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 120) {
        $errors[] = 'Nama supplier harus 2-120 karakter.';
    }
    if ($hp !== '' && !preg_match('/^[0-9+\- ]{8,20}$/', $hp)) {
        $errors[] = 'No HP tidak valid.';
    }
    if (mb_strlen($alamat) > 500) {
        $errors[] = 'Alamat maksimal 500 karakter.';
    }
    $back = $id !== null ? SUP_PATH . '?edit=' . $id : SUP_PATH;
    if ($errors) {
        set_old($_POST);
        foreach ($errors as $m) {
            flash('error', $m);
        }
        redirect($back);
    }

    if ($id === null) {
        $pdo->prepare('INSERT INTO supplier (nama_supplier, no_hp, alamat) VALUES (?, ?, ?)')
            ->execute([$nama, $hp !== '' ? $hp : null, $alamat !== '' ? $alamat : null]);
        audit('CREATE_SUPPLIER', $nama);
        flash('success', 'Supplier ditambahkan.');
    } else {
        $st = $pdo->prepare('UPDATE supplier SET nama_supplier = ?, no_hp = ?, alamat = ? WHERE id_supplier = ?');
        $st->execute([$nama, $hp !== '' ? $hp : null, $alamat !== '' ? $alamat : null, $id]);
        audit('UPDATE_SUPPLIER', 'id=' . $id);
        flash('success', 'Supplier diperbarui.');
    }
    clear_old();
    redirect(SUP_PATH);
}

/* ---------- GET ---------- */
$editId = int_or_null($_GET['edit'] ?? null);
$edit   = [];
if ($editId !== null) {
    $st = $pdo->prepare('SELECT * FROM supplier WHERE id_supplier = ?');
    $st->execute([$editId]);
    $edit = $st->fetch();
    if (!$edit) {
        abort(404);
    }
}

$q      = trim((string)($_GET['q'] ?? ''));
$where  = '';
$params = [];
if ($q !== '') {
    $like   = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
    $where  = 'WHERE s.nama_supplier LIKE ? OR s.no_hp LIKE ?';
    $params = [$like, $like];
}
$st = $pdo->prepare('SELECT COUNT(*) FROM supplier s ' . $where);
$st->execute($params);
[$page, $pages, $offset] = paginate((int)$st->fetchColumn(), 10, page_param());

$st = $pdo->prepare('SELECT s.id_supplier, s.nama_supplier, s.no_hp, s.alamat, COUNT(p.id_pembelian) AS jml
                       FROM supplier s LEFT JOIN pembelian p ON p.id_supplier = s.id_supplier ' . $where
                    . ' GROUP BY s.id_supplier, s.nama_supplier, s.no_hp, s.alamat ORDER BY s.nama_supplier LIMIT 10 OFFSET ' . (int)$offset);
$st->execute($params);
$rows = $st->fetchAll();

render_header('Supplier');
?>
<div class="page-head"><h1>Supplier</h1></div>
<section class="card">
  <h2 style="margin-top:0"><?= $editId ? 'Edit supplier' : 'Tambah supplier' ?></h2>
  <form method="post" action="<?= e(url(SUP_PATH)) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="simpan">
    <?php if ($editId): ?><input type="hidden" name="id" value="<?= (int)$editId ?>"><?php endif; ?>
    <div class="form-grid">
      <div><label for="nama_supplier">Nama supplier</label>
        <input type="text" id="nama_supplier" name="nama_supplier" maxlength="120" required value="<?= field('nama_supplier', $edit) ?>"></div>
      <div><label for="no_hp">No HP</label>
        <input type="text" id="no_hp" name="no_hp" maxlength="20" value="<?= field('no_hp', $edit) ?>"></div>
      <div class="full"><label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" maxlength="500"><?= field('alamat', $edit) ?></textarea></div>
    </div>
    <button type="submit" class="btn">Simpan</button>
    <?php if ($editId): ?><a class="btn btn-secondary" href="<?= e(url(SUP_PATH)) ?>">Batal</a><?php endif; ?>
  </form>
</section>

<h2>Daftar supplier</h2>
<form method="get" class="toolbar" action="<?= e(url(SUP_PATH)) ?>">
  <input type="text" name="q" placeholder="Cari nama / no HP" value="<?= e($q) ?>" maxlength="100">
  <button class="btn" type="submit">Cari</button>
</form>
<div class="table-wrap"><table>
  <thead><tr><th>Nama</th><th>No HP</th><th>Alamat</th><th class="num">Jml pembelian</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['nama_supplier']) ?></td><td><?= e($r['no_hp']) ?></td><td><?= e($r['alamat']) ?></td><td class="num"><?= (int)$r['jml'] ?></td>
      <td class="actions">
        <a class="btn btn-small btn-secondary" href="<?= e(url(SUP_PATH . '?edit=' . (int)$r['id_supplier'])) ?>">Edit</a>
        <?php delete_form(SUP_PATH, (int)$r['id_supplier'], 'Hapus supplier ' . $r['nama_supplier'] . '?'); ?>
      </td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada supplier.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php render_pager($page, $pages, ['q' => $q]); ?>
<?php clear_old(); render_footer();