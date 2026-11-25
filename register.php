<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

if (is_post()) {
    $result = register_customer($_POST);   // role selalu customer, tidak dibaca dari input
    if ($result['ok']) {
        clear_old();
        flash('success', 'Registrasi berhasil. Silakan login.');
        redirect('login.php');
    }
    set_old($_POST);
    foreach ($result['errors'] as $err) {
        flash('error', $err);
    }
    redirect('register.php');
}

render_header('Register');
?>
<section class="card auth-card">
  <div class="auth-logo"><img src="<?= e(url('assets/logobrand.jpg')) ?>" alt="<?= e(APP_NAME) ?>"></div>
  <h1>Daftar Akun</h1>
  <form method="post" action="<?= e(url('register.php')) ?>">
    <?= csrf_field() ?>
    <label for="nama">Nama lengkap</label>
    <input type="text" id="nama" name="nama" value="<?= old('nama') ?>" maxlength="100" required autofocus>
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= old('email') ?>" maxlength="150" required>
    <label for="no_hp">No HP (opsional)</label>
    <input type="text" id="no_hp" name="no_hp" value="<?= old('no_hp') ?>" maxlength="20">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" maxlength="72" required autocomplete="new-password">
    <small class="muted">Minimal 8 karakter, kombinasi huruf dan angka.</small>
    <label for="password_confirm">Konfirmasi password</label>
    <input type="password" id="password_confirm" name="password_confirm" maxlength="72" required autocomplete="new-password">
    <button type="submit" class="btn btn-block">Daftar</button>
  </form>
  <p class="muted">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Login</a></p>
</section>
<?php
clear_old();
render_footer();
