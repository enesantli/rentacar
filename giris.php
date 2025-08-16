giris.php
<?php
// === DEV BYPASS (isteğe bağlı) ===
// URL'ye ?dev=go eklersen (örn: http://localhost/rentacars/giris.php?dev=go)
// oturum açıp rezervasyonlar yerine dashboard'a yönlendirir.
if (isset($_GET['dev']) && $_GET['dev'] === 'go') {
    session_start();
    $_SESSION['user_id'] = 1;
    $_SESSION['user']    = 'admin';
    $_SESSION['rol']     = 'admin';
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Yönetici Girişi</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box} body{margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial;background:#f5f6fb}
    .wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
    .card{width:100%;max-width:460px;background:#fff;border-radius:16px;box-shadow:0 10px 30px rgba(20,20,43,.06);padding:24px 24px 28px}
    .title{font-weight:600;font-size:20px;margin:4px 0 12px;color:#111827}
    .alert{padding:12px 14px;border-radius:10px;margin-bottom:12px;font-size:14px}
    .alert-error{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
    label{display:block;font-size:13px;margin:10px 0 6px;color:#374151}
    input[type="text"],input[type="password"]{width:100%;height:44px;border:1px solid #e5e7eb;border-radius:10px;padding:0 12px;background:#f9fafb}
    .btn{display:inline-block;width:100%;height:44px;border-radius:10px;border:none;cursor:pointer;margin-top:14px;background:#2563eb;color:#fff;font-weight:600}
    .muted{margin-top:10px;font-size:12px;color:#6b7280}
    .muted code{background:#f3f4f6;padding:2px 6px;border-radius:6px}
  </style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="title">Yönetici Girişi</div>

    <?php if (isset($_GET['err'])): ?>
      <?php
        $err = $_GET['err'];
        $msg = 'Bilinmeyen hata.';
        if ($err === 'empty')   $msg = 'Kullanıcı adı/e-posta ve şifre zorunludur.';
        if ($err === 'creds')   $msg = 'Hatalı kullanıcı adı/e-posta veya şifre.';
        if ($err === 'inactive')$msg = 'Hesabınız pasif. Lütfen yönetici ile iletişime geçiniz.';
        if ($err === 'db')      $msg = 'Sunucu hatası. Daha sonra tekrar deneyin.';
      ?>
      <div class="alert alert-error"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" autocomplete="off">
      <label for="username">Kullanıcı adı veya E-posta</label>
      <input id="username" name="username" type="text" placeholder="admin" required>

      <label for="password">Şifre</label>
      <input id="password" name="password" type="password" placeholder="******" required>

      <button class="btn" type="submit">Giriş yap</button>
    </form>

    <div class="muted">
      Örnek: <code>admin / admin123</code> veya <code>admin@example.com / admin123</code>
    </div>
  </div>
</div>
</body>
</html>
