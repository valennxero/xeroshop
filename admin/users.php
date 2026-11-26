<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_role(ROLE_ADMIN);
$pdo   = db();
const USERS_PATH = 'admin/users.php';
 
$roles = $pdo->query('SELECT id_role, nama_role FROM roles ORDER BY id_role')->fetchAll();
$validRoleIds = array_map('intval', array_column($roles, 'id_role'));
 
/* ======================= POST: simpan / hapus ======================= */
if (is_post()) {
    $do = post_str('do');
    $id = int_or_null($_POST['id'] ?? null);
 
    if ($do === 'hapus') {
        if ($id === null) {
            abort(404);
        }
        if ($id === $admin['id_user']) {
            flash('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
            redirect(USERS_PATH);
        }
        $st = $pdo->prepare('SELECT foto_profil, email FROM users WHERE id_user = ?');
        $st->execute([$id]);
        $target = $st->fetch();
        if (!$target) {
            abort(404);
        }
        try {
            $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$id]);
            delete_upload('profil', $target['foto_profil']);
            audit('DELETE_USER', 'id=' . $id . ' ' . $target['email']);
            flash('success', 'User dihapus.');
        } catch (PDOException $e) {
            if (!is_fk_error($e)) {
                throw $e;
            }
            flash('error', 'User tidak dapat dihapus karena sudah memiliki transaksi. Nonaktifkan saja akunnya.');
        }
        redirect(USERS_PATH);
    }
 
    if ($do !== 'simpan') {
        abort(404);
    }
 
    // ---- simpan (tambah/ubah) ----
    $existing = null;
    if ($id !== null) {
        $st = $pdo->prepare('SELECT * FROM users WHERE id_user = ?');
        $st->execute([$id]);
        $existing = $st->fetch();
        if (!$existing) {
            abort(404);
        }
    }
 
    $nama   = post_str('nama');
    $email  = strtolower(post_str('email'));
    $hp     = post_str('no_hp');
    $alamat = post_str('alamat');
    $idRole = int_or_null($_POST['id_role'] ?? null);
    $active = isset($_POST['is_active']) ? 1 : 0;
    $pw     = (string)($_POST['password'] ?? '');
 
    // Admin tidak boleh menurunkan/menonaktifkan dirinya sendiri (cegah terkunci)
    if ($existing && $id === $admin['id_user']) {
        $idRole = (int)$existing['id_role'];
        $active = 1;
    }
 
    $errors = [];
    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
        $errors[] = 'Nama harus 2-100 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Format email tidak valid.';
    }
    if ($hp !== '' && !preg_match('/^[0-9+\- ]{8,20}$/', $hp)) {
        $errors[] = 'No HP tidak valid.';
    }
    if (mb_strlen($alamat) > 500) {
        $errors[] = 'Alamat maksimal 500 karakter.';
    }
    if ($idRole === null || !in_array($idRole, $validRoleIds, true)) {
        $errors[] = 'Role tidak valid.';
    }
    if ($existing === null || $pw !== '') {
        $pwErr = password_error($pw);
        if ($pwErr !== null) {
            $errors[] = $pwErr;
        }
    }
 
    $back = $id !== null ? USERS_PATH . '?aksi=form&id=' . $id : USERS_PATH . '?aksi=form';
    $foto = null;
    if (!$errors) {
        try {
            $foto = save_image_upload($_FILES['foto_profil'] ?? [], 'profil');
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
            $st = $pdo->prepare('INSERT INTO users (id_role, nama, email, password_hash, no_hp, alamat, foto_profil, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([$idRole, $nama, $email, password_hash($pw, PASSWORD_DEFAULT), $hp !== '' ? $hp : null, $alamat !== '' ? $alamat : null, $foto, $active]);
            audit('CREATE_USER', 'id=' . $pdo->lastInsertId() . ' ' . $email);
            flash('success', 'User ditambahkan.');
        } else {
            $sets   = ['nama = ?', 'email = ?', 'no_hp = ?', 'alamat = ?', 'id_role = ?', 'is_active = ?'];
            $params = [$nama, $email, $hp !== '' ? $hp : null, $alamat !== '' ? $alamat : null, $idRole, $active];
            if ($pw !== '') {
                $sets[] = 'password_hash = ?';
                $params[] = password_hash($pw, PASSWORD_DEFAULT);
            }
            if ($foto !== null) {
                $sets[] = 'foto_profil = ?';
                $params[] = $foto;
            }
            $params[] = $id;
            $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id_user = ?')->execute($params);
            if ($foto !== null) {
                delete_upload('profil', $existing['foto_profil']);
            }
            audit('UPDATE_USER', 'id=' . $id . ($pw !== '' ? ' (password diubah)' : ''));
            flash('success', 'User diperbarui.');
        }
    } catch (PDOException $e) {
        delete_upload('profil', $foto);   // batalkan file yang baru terunggah
        if (!is_dup_error($e)) {
            throw $e;
        }
        set_old($_POST);
        flash('error', 'Email sudah dipakai user lain.');
        redirect($back);
    }
    clear_old();
    redirect(USERS_PATH);
}
 
/* ======================= GET: form ======================= */
if (($_GET['aksi'] ?? '') === 'form') {
    $id  = int_or_null($_GET['id'] ?? null);
    $row = [];
    if ($id !== null) {
        $st = $pdo->prepare('SELECT * FROM users WHERE id_user = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) {
            abort(404);
        }
    }
    $isSelf = $id !== null && $id === $admin['id_user'];
    render_header($id ? 'Edit User' : 'Tambah User');
    ?>
    <div class="page-head"><h1><?= $id ? 'Edit User' : 'Tambah User' ?></h1>
      <a class="btn btn-secondary" href="<?= e(url(USERS_PATH)) ?>">&larr; Kembali</a></div>
    <section class="card">
    <form method="post" action="<?= e(url(USERS_PATH)) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="simpan">
      <?php if ($id): ?><input type="hidden" name="id" value="<?= (int)$id ?>"><?php endif; ?>
      <div class="form-grid">
        <div><label for="nama">Nama</label>
          <input type="text" id="nama" name="nama" maxlength="100" required value="<?= field('nama', $row) ?>"></div>
        <div><label for="email">Email</label>
          <input type="email" id="email" name="email" maxlength="150" required value="<?= field('email', $row) ?>"></div>
        <div><label for="id_role">Role</label>
          <select id="id_role" name="id_role" <?= $isSelf ? 'disabled' : 'required' ?>>
            <?php $selRole = (string)field('id_role', $row); foreach ($roles as $r): ?>
              <option value="<?= (int)$r['id_role'] ?>" <?= $selRole === (string)$r['id_role'] ? 'selected' : '' ?>><?= e($r['nama_role']) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if ($isSelf): ?><small class="muted">Role akun sendiri tidak dapat diubah.</small><?php endif; ?></div>
        <div><label for="no_hp">No HP</label>
          <input type="text" id="no_hp" name="no_hp" maxlength="20" value="<?= field('no_hp', $row) ?>"></div>
        <div class="full"><label for="alamat">Alamat</label>
          <textarea id="alamat" name="alamat" maxlength="500"><?= field('alamat', $row) ?></textarea></div>
        <div><label for="password">Password <?= $id ? '(kosongkan jika tidak diubah)' : '' ?></label>
          <input type="password" id="password" name="password" maxlength="72" autocomplete="new-password" <?= $id ? '' : 'required' ?>>
          <small class="muted">8-72 karakter, huruf dan angka.</small></div>
        <div><label for="foto_profil">Foto profil (JPG/PNG/WEBP, maks 2 MB)</label>
          <input type="file" id="foto_profil" name="foto_profil" accept="image/jpeg,image/png,image/webp">
          <?php if (!empty($row['foto_profil'])): ?>
            <img class="thumb-lg" src="<?= e(upload_url('profil', $row['foto_profil'])) ?>" alt="Foto profil saat ini">
          <?php endif; ?></div>
      </div>
      <?php if (!$isSelf): ?>
      <label class="check"><input type="checkbox" name="is_active" value="1" <?= field_checked('is_active', $row) ? 'checked' : '' ?>> Akun aktif</label>
      <?php endif; ?>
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
$fRole  = int_or_null($_GET['role'] ?? null);
$where  = [];
$params = [];
if ($q !== '') {
    $like     = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
    $where[]  = '(u.nama LIKE ? OR u.email LIKE ?)';
    array_push($params, $like, $like);
}
if ($fRole !== null) {
    $where[]  = 'u.id_role = ?';
    $params[] = $fRole;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
 
$st = $pdo->prepare('SELECT COUNT(*) FROM users u ' . $whereSql);
$st->execute($params);
[$page, $pages, $offset] = paginate((int)$st->fetchColumn(), 10, page_param());
 
$st = $pdo->prepare('SELECT u.id_user, u.nama, u.email, u.is_active, r.nama_role FROM users u JOIN roles r ON r.id_role = u.id_role '
    . $whereSql . ' ORDER BY u.id_user DESC LIMIT 10 OFFSET ' . (int)$offset);
$st->execute($params);
$rows = $st->fetchAll();
 
render_header('Kelola User');
?>
<div class="page-head"><h1>Kelola User</h1>
  <a class="btn" href="<?= e(url(USERS_PATH . '?aksi=form')) ?>">+ Tambah User</a></div>
<form method="get" class="toolbar" action="<?= e(url(USERS_PATH)) ?>">
  <input type="text" name="q" placeholder="Cari nama / email" value="<?= e($q) ?>" maxlength="100">
  <select name="role"><option value="">Semua role</option>
    <?php foreach ($roles as $r): ?>
      <option value="<?= (int)$r['id_role'] ?>" <?= $fRole === (int)$r['id_role'] ? 'selected' : '' ?>><?= e($r['nama_role']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Cari</button>
</form>
<div class="table-wrap"><table>
  <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['nama']) ?></td><td><?= e($r['email']) ?></td>
      <td><span class="badge"><?= e($r['nama_role']) ?></span></td>
      <td><span class="badge <?= (int)$r['is_active'] ? 'badge-on' : 'badge-off' ?>"><?= (int)$r['is_active'] ? 'aktif' : 'nonaktif' ?></span></td>
      <td class="actions">
        <a class="btn btn-small btn-secondary" href="<?= e(url(USERS_PATH . '?aksi=form&id=' . (int)$r['id_user'])) ?>">Edit</a>
        <?php if ((int)$r['id_user'] !== $admin['id_user']) { delete_form(USERS_PATH, (int)$r['id_user'], 'Hapus user ' . $r['email'] . '?'); } ?>
      </td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty">Tidak ada data.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php render_pager($page, $pages, ['q' => $q, 'role' => $fRole ?? '']); ?>
<?php render_footer();
 