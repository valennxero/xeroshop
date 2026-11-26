<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(ROLE_ADMIN);
$pdo = db();
const KAT_PATH = 'admin/kategori.php';
 
if (is_post()) {
    $do = post_str('do');
    $id = int_or_null($_POST['id'] ?? null);
 
    if ($do === 'hapus') {
        if ($id === null) {
            abort(404);
        }
        try {
            $st = $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ?');
            $st->execute([$id]);
            if ($st->rowCount() === 0) {
                abort(404);
            }
            audit('DELETE_KATEGORI', 'id=' . $id);
            flash('success', 'Kategori dihapus.');
        } catch (PDOException $e) {
            if (!is_fk_error($e)) {
                throw $e;
            }
            flash('error', 'Kategori tidak dapat dihapus karena masih dipakai oleh barang.');
        }
        redirect(KAT_PATH);
    }
 
    if ($do !== 'simpan') {
        abort(404);
    }
 
    $nama = post_str('nama_kategori');
    $desk = post_str('deskripsi');
    $errors = [];
    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
        $errors[] = 'Nama kategori harus 2-100 karakter.';
    }
    if (mb_strlen($desk) > 255) {
        $errors[] = 'Deskripsi maksimal 255 karakter.';
    }
    $back = $id !== null ? KAT_PATH . '?edit=' . $id : KAT_PATH;
    if ($errors) {
        set_old($_POST);
        foreach ($errors as $m) {
            flash('error', $m);
        }
        redirect($back);
    }
 
    try {
        if ($id === null) {
            $pdo->prepare('INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)')
                ->execute([$nama, $desk !== '' ? $desk : null]);
            audit('CREATE_KATEGORI', $nama);
            flash('success', 'Kategori ditambahkan.');
        } else {
            $st = $pdo->prepare('UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id_kategori = ?');
            $st->execute([$nama, $desk !== '' ? $desk : null, $id]);
            audit('UPDATE_KATEGORI', 'id=' . $id);
            flash('success', 'Kategori diperbarui.');
        }
    } catch (PDOException $e) {
        if (!is_dup_error($e)) {
            throw $e;
        }
        set_old($_POST);
        flash('error', 'Nama kategori sudah ada.');
        redirect($back);
    }
    clear_old();
    redirect(KAT_PATH);
}
 
$editId = int_or_null($_GET['edit'] ?? null);
$edit   = [];
if ($editId !== null) {
    $st = $pdo->prepare('SELECT * FROM kategori WHERE id_kategori = ?');
    $st->execute([$editId]);
    $edit = $st->fetch();
    if (!$edit) {
        abort(404);
    }
}
 
$rows = $pdo->query('SELECT k.id_kategori, k.nama_kategori, k.deskripsi, COUNT(b.id_barang) AS jml
                       FROM kategori k LEFT JOIN barang b ON b.id_kategori = k.id_kategori
                      GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi ORDER BY k.nama_kategori')->fetchAll();
 
render_header('Kategori');
?>
<div class="page-head"><h1>Kategori</h1></div>
<section class="card">
  <h2 style="margin-top:0"><?= $editId ? 'Edit kategori' : 'Tambah kategori' ?></h2>
  <form method="post" action="<?= e(url(KAT_PATH)) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="simpan">
    <?php if ($editId): ?><input type="hidden" name="id" value="<?= (int)$editId ?>"><?php endif; ?>
    <div class="form-grid">
      <div><label for="nama_kategori">Nama kategori</label>
        <input type="text" id="nama_kategori" name="nama_kategori" maxlength="100" required value="<?= field('nama_kategori', $edit) ?>"></div>
      <div><label for="deskripsi">Deskripsi (opsional)</label>
        <input type="text" id="deskripsi" name="deskripsi" maxlength="255" value="<?= field('deskripsi', $edit) ?>"></div>
    </div>
    <button type="submit" class="btn">Simpan</button>
    <?php if ($editId): ?><a class="btn btn-secondary" href="<?= e(url(KAT_PATH)) ?>">Batal</a><?php endif; ?>
  </form>
</section>
<h2>Daftar kategori</h2>
<div class="table-wrap"><table>
  <thead><tr><th>Nama</th><th>Deskripsi</th><th class="num">Jumlah barang</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['nama_kategori']) ?></td><td><?= e($r['deskripsi']) ?></td><td class="num"><?= (int)$r['jml'] ?></td>
      <td class="actions">
        <a class="btn btn-small btn-secondary" href="<?= e(url(KAT_PATH . '?edit=' . (int)$r['id_kategori'])) ?>">Edit</a>
        <?php delete_form(KAT_PATH, (int)$r['id_kategori'], 'Hapus kategori ' . $r['nama_kategori'] . '?'); ?>
      </td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="4" class="empty">Belum ada kategori.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php clear_old(); render_footer();
 