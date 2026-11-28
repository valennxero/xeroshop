<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();   // semua role boleh mengubah profil miliknya sendiri
$pdo  = db();

/* Hanya kolom ini yang bisa diubah dari halaman ini. email, role, status aktif TIDAK pernah dibaca dari input (A01/A06). */
if (is_post()) {
    $do = post_str('do');

    /* ---------- ubah data profil ---------- */
    if ($do === 'profil') {
        $nama   = post_str('nama');
        $hp     = post_str('no_hp');
        $alamat = post_str('alamat');
        $hapus  = isset($_POST['hapus_foto']);
        $errors = [];
        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            $errors[] = 'Nama harus 2-100 karakter.';
        }
        if ($hp !== '' && !preg_match('/^[0-9+\- ]{8,20}$/', $hp)) {
            $errors[] = 'No HP tidak valid.';
        }
        if (mb_strlen($alamat) > 500) {
            $errors[] = 'Alamat maksimal 500 karakter.';
        }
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
            redirect('profil.php');
        }

        $st = $pdo->prepare('SELECT foto_profil FROM users WHERE id_user = ?');
        $st->execute([$user['id_user']]);
        $oldFoto = $st->fetchColumn();
        $oldFoto = $oldFoto === false ? null : $oldFoto;

        $sets   = ['nama = ?', 'no_hp = ?', 'alamat = ?'];
        $params = [$nama, $hp !== '' ? $hp : null, $alamat !== '' ? $alamat : null];
        if ($foto !== null) {
            $sets[]   = 'foto_profil = ?';
            $params[] = $foto;
        } elseif ($hapus) {
            $sets[]   = 'foto_profil = NULL';
        }
        $params[] = $user['id_user'];
        $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id_user = ?')->execute($params);
        if ($foto !== null || $hapus) {
            delete_upload('profil', $oldFoto);
        }
        audit('UPDATE_PROFIL', 'id=' . $user['id_user']);
        clear_old();
        flash('success', 'Profil diperbarui.');
        redirect('profil.php');
    }

    /* ---------- ganti password ---------- */
    if ($do === 'password') {
        $lama = (string)($_POST['password_lama'] ?? '');
        $baru = (string)($_POST['password_baru'] ?? '');
        $konf = (string)($_POST['password_konfirmasi'] ?? '');
        $ip   = client_ip();

        if (login_is_blocked($user['email'], $ip)) {   // pakai pembatasan yang sama dengan login (A07)
            audit('PASSWORD_CHANGE_BLOCKED', $user['email']);
            flash('error', 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . LOGIN_WINDOW_MIN . ' menit.');
            redirect('profil.php');
        }
        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id_user = ?');
        $st->execute([$user['id_user']]);
        $hash = (string)$st->fetchColumn();

        if ($lama === '' || strlen($lama) > 1024 || !password_verify($lama, $hash)) {
            login_record($user['email'], $ip, false);
            audit('PASSWORD_CHANGE_FAIL', $user['email']);
            flash('error', 'Password lama salah.');
            redirect('profil.php');
        }
        $err = password_error($baru);
        if ($err !== null) {
            flash('error', $err);
            redirect('profil.php');
        }
        if ($baru !== $konf) {
            flash('error', 'Konfirmasi password baru tidak cocok.');
            redirect('profil.php');
        }
        if (hash_equals($lama, $baru)) {
            flash('error', 'Password baru harus berbeda dari password lama.');
            redirect('profil.php');
        }
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id_user = ?')
            ->execute([password_hash($baru, PASSWORD_DEFAULT), $user['id_user']]);
        session_regenerate_id(true);   // sesi baru setelah kredensial berubah
        audit('PASSWORD_CHANGE', 'id=' . $user['id_user']);
        flash('success', 'Password berhasil diganti.');
        redirect('profil.php');
    }

    abort(404);
}

$st = $pdo->prepare('SELECT u.nama, u.email, u.no_hp, u.alamat, u.foto_profil, u.created_at, r.nama_role
                       FROM users u JOIN roles r ON r.id_role = u.id_role WHERE u.id_user = ?');
$st->execute([$user['id_user']]);
$row = $st->fetch();

render_header('Profil Saya');
?>
<div class="page-head"><h1>Profil Saya</h1></div>

<section class="card">
  <h2 style="margin-top:0">Data diri</h2>
  <form method="post" action="<?= e(url('profil.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="profil">
    <div class="form-grid">
      <div><label for="email">Email</label>
        <input type="text" id="email" value="<?= e($row['email']) ?>" readonly>
        <small class="muted">Email dan role tidak dapat diubah dari sini.</small></div>
      <div><label for="role">Role</label>
        <input type="text" id="role" value="<?= e($row['nama_role']) ?>" readonly></div>
      <div><label for="nama">Nama</label>
        <input type="text" id="nama" name="nama" maxlength="100" required value="<?= field('nama', $row) ?>"></div>
      <div><label for="no_hp">No HP</label>
        <input type="text" id="no_hp" name="no_hp" maxlength="20" value="<?= field('no_hp', $row) ?>"></div>
      <div class="full"><label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" maxlength="500"><?= field('alamat', $row) ?></textarea></div>
      <div class="full"><label for="foto_profil">Foto profil (JPG/PNG/WEBP, maks 2 MB)</label>
        <input type="file" id="foto_profil" name="foto_profil" accept="image/jpeg,image/png,image/webp">
        <?php if (!empty($row['foto_profil'])): ?>
          <div><img class="thumb-lg" src="<?= e(upload_url('profil', $row['foto_profil'])) ?>" alt="Foto profil saat ini"></div>
          <label class="check"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto profil</label>
        <?php endif; ?></div>
    </div>
    <button type="submit" class="btn">Simpan profil</button>
  </form>
</section>

<section class="card" style="margin-top:20px">
  <h2 style="margin-top:0">Ganti password</h2>
  <form method="post" action="<?= e(url('profil.php')) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="password">
    <div class="form-grid">
      <div class="full"><label for="password_lama">Password lama</label>
        <input type="password" id="password_lama" name="password_lama" maxlength="1024" required autocomplete="current-password"></div>
      <div><label for="password_baru">Password baru</label>
        <input type="password" id="password_baru" name="password_baru" maxlength="72" required autocomplete="new-password">
        <small class="muted">8-72 karakter, kombinasi huruf dan angka.</small></div>
      <div><label for="password_konfirmasi">Konfirmasi password baru</label>
        <input type="password" id="password_konfirmasi" name="password_konfirmasi" maxlength="72" required autocomplete="new-password"></div>
    </div>
    <button type="submit" class="btn">Ganti password</button>
  </form>
</section>
<?php clear_old(); render_footer();