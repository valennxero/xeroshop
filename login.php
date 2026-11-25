<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

if (is_post()) {
    $email = (string)($_POST['email'] ?? '');
    $result = attempt_login($email, (string)($_POST['password'] ?? ''));
    if ($result['ok']) {
        clear_old();
        redirect('dashboard.php');
    }
    set_old(['email' => $email]);
    flash('error', $result['error']);
    redirect('login.php');   // Post/Redirect/Get
}

render_header('Login');
?>
<section class="card auth-card">
  <div class="auth-logo"><img src="<?= e(url('assets/logobrand.jpg')) ?>" alt="<?= e(APP_NAME) ?>"></div>
  <h1>Masuk</h1>
  <form method="post" action="<?= e(url('login.php')) ?>" autocomplete="on">
    <?= csrf_field() ?>
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= old('email') ?>" maxlength="150" required autofocus>
    <label for="password">Password</label>
    <input type="password" id="password" name="password" maxlength="1024" required autocomplete="current-password">
    <button type="submit" class="btn btn-block">Login</button>
  </form>
  <p class="muted">Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar sebagai customer</a></p>
</section>
<?php
clear_old();
render_footer();
