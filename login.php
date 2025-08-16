login.php
<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/password_utils.php';

if (!isset($_SESSION)) session_start();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = (string)($_POST['password'] ?? '');

  // Basit örnek: users tablosu
  $stmt = $pdo->prepare("SELECT id, username, password_hash, role, company_id FROM users WHERE username = :u LIMIT 1");
  $stmt->execute([':u' => $username]);
  $u = $stmt->fetch();

  if ($u && verify_password($password, $u['password_hash'])) {
    $_SESSION['user_id']    = (int)$u['id'];
    $_SESSION['username']   = $u['username'];
    $_SESSION['role']       = $u['role'];
    $_SESSION['company_id'] = (string)$u['company_id'];
    $_SESSION['session_id'] = session_id();

    header('Location: reports.php'); exit;
  } else {
    $error = 'Kullanıcı adı veya şifre hatalı';
  }
}
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <title>Giriş</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="min-height:100vh">
  <div class="container" style="max-width:420px">
    <div class="card shadow-sm">
      <div class="card-body">
        <h1 class="h4 mb-3">Giriş Yap</h1>
        <?php if ($error): ?>
          <div class="alert alert-danger py-2"><?=$error?></div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
          <div class="mb-3">
            <label class="form-label">Kullanıcı adı</label>
            <input class="form-control" name="username" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Şifre</label>
            <input class="form-control" name="password" type="password" required>
          </div>
          <button class="btn btn-primary w-100">Giriş</button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
