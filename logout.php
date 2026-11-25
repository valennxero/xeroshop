<?php
require_once __DIR__ . '/includes/bootstrap.php';   // CSRF untuk POST sudah dicek di sini

if (!is_post()) {
    redirect(is_logged_in() ? 'dashboard.php' : 'login.php');   // logout hanya lewat POST
}
if (is_logged_in()) {
    logout_user();
}
redirect('login.php');
