dashboard.php
<?php
session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: giris.php');
    exit;
}
$username = $_SESSION['username'] ?? 'kullanıcı';
$msg = isset($_GET['msg']) ? (string)$_GET['msg'] : '';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <title>Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <style>
    body{margin:0;background:#0f172a;color:#e5e7eb;font-family:system-ui,Segoe UI,Roboto,Arial}
    .box{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
    .card{background:#111827;border-radius:16px;padding:28px 32px;box-shadow:0 10px 30px rgba(0,0,0,.35);max-width:560px}
    .btn{display:inline-block;margin-top:12px;background:#2563eb;color:#fff;padding:10px 14px;border-radius:10px;text-decoration:none}
    .btn-sec{display:inline-block;margin-top:12px;background:#374151;color:#e5e7eb;padding:10px 14px;border-radius:10px;text-decoration:none;margin-left:8px}
    .alert-ok{margin-top:8px;background:#16a34a1a;border:1px solid #16a34a55;color:#86efac;padding:8px 10px;border-radius:10px}
  </style>
</head>
<body>
  <div class="box">
    <div class="card">
      <h2>Hoş geldin, <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?> 👋</h2>
      <p>Giriş başarılı. Burası örnek dashboard.</p>

      <?php if ($msg === 'password_changed'): ?>
        <div class="alert-ok">Şifreniz başarıyla güncellendi.</div>
      <?php endif; ?>

      <div>
        <a class="btn" href="change_password.php">Şifre Değiştir</a>
        <a class="btn-sec" href="logout.php">Çıkış Yap</a>
      </div>
    </div>
  </div>
</body>
</html>
