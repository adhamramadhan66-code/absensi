<?php
require __DIR__ . '/inc/bootstrap.php';

if ($u = auth_user()) redirect(home_for($u['role']));

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    // Batasi percobaan: 5 kali gagal, tunggu 60 detik.
    $lock = $_SESSION['login_lock'] ?? 0;
    if ($lock > time()) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . ($lock - time()) . ' detik.';
    } else {
        $row = q('SELECT * FROM users WHERE (username = ? OR email = ?) AND aktif = 1', [$username, strtolower($username)])->fetch();
        if ($row && password_verify($password, $row['password_hash'])) {
            // Akun lama belum punya salinan password untuk admin: isi sekarang selagi password aslinya diketahui.
            if ($row['role'] === 'mahasiswa' && empty($row['password_enc'])) {
                q('UPDATE users SET password_enc = ? WHERE id = ?', [pw_encrypt($password), $row['id']]);
            }
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$row['id'];
            unset($_SESSION['login_fail'], $_SESSION['login_lock']);
            redirect(home_for($row['role']));
        }
        $_SESSION['login_fail'] = ($_SESSION['login_fail'] ?? 0) + 1;
        if ($_SESSION['login_fail'] >= 5) { $_SESSION['login_lock'] = time() + 60; $_SESSION['login_fail'] = 0; }
        $error = 'NIM/email atau password salah, atau akun sudah dinonaktifkan.';
    }
}
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Masuk · <?= e(cfg('app_name')) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<script>try{if(localStorage.getItem('tema')==='dark')document.documentElement.setAttribute('data-theme','dark')}catch(e){}</script>
<link rel="icon" type="image/png" href="<?= e(url('assets/favicon.png')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>?v=7">
</head>
<body class="login-page">
<button type="button" class="theme-btn" data-theme-toggle aria-label="Ganti tema"></button>
<main class="login-card">
  <img class="logo" src="<?= e(url('assets/logo.png')) ?>" alt="Tiga Serangkai since 1959" width="640" height="459">
  <h1>Absensi Magang</h1>
  <p class="sub">Masuk dengan NIM atau email</p>
  <?php if ($error): ?><div class="alert bad" style="margin:0 0 16px" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form class="form" method="post" autocomplete="on" id="login-form">
    <?= csrf_field() ?>
    <div class="field"><label for="username">NIM / Email / Username</label>
      <input type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" autocapitalize="none" required autofocus></div>
    <div class="field"><label for="password">Password</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required>
      <label class="check" for="show-pw"><input type="checkbox" id="show-pw" data-show-pw> Tampilkan password</label></div>
    <button class="btn block" type="submit">Masuk</button>
  </form>
  <?php $demo = cfg('akun_demo', []); if ($demo): ?>
  <section class="demo" aria-labelledby="demo-title">
    <h2 id="demo-title">Akun contoh</h2>
    <p>Ketuk salah satu untuk mengisi form otomatis.</p>
    <div class="demo-list">
      <?php foreach ($demo as [$peran, $user, $pass]): ?>
      <button type="button" class="demo-row" data-user="<?= e($user) ?>" data-pass="<?= e($pass) ?>">
        <span class="demo-role <?= e(strtolower($peran)) ?>"><?= e($peran) ?></span>
        <span class="demo-cred">
          <span><small>Username</small><code><?= e($user) ?></code></span>
          <span><small>Password</small><code class="pw-mask" data-pw="<?= e($pass) ?>">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</code></span>
        </span>
      </button>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</main>
<script src="<?= e(url('assets/theme.js')) ?>?v=1"></script>
<script src="<?= e(url('assets/pw.js')) ?>?v=1"></script>
</body>
</html>
