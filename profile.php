profile.php
<?php
require_once __DIR__.'/auth.php';
require_login();
$me = current_user();
$pdo = db();
$flash = ""; $err = "";

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_verify($_POST['csrf'] ?? '')) $err="Oturum doğrulaması (CSRF) başarısız.";
  else {
    $cur = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $rep = (string)($_POST['new_password2'] ?? '');
    if ($new !== $rep) $err="Yeni şifreler eşleşmiyor.";
    elseif (strlen($new) < 8) $err="Yeni şifre en az 8 karakter olmalı.";
    else {
      $st=$pdo->prepare("SELECT password_hash FROM users WHERE id=:id");
      $st->execute([':id'=>$me['id']]);
      $row=$st->fetch();
      if (!$row || !password_verify($cur, $row['password_hash'])) $err="Mevcut şifre hatalı.";
      else {
        $up=$pdo->prepare("UPDATE users SET password_hash=:h WHERE id=:id");
        $up->execute([':h'=>password_hash($new, PASSWORD_DEFAULT), ':id'=>$me['id']]);
        $flash="Şifreniz güncellendi.";
      }
    }
  }
}
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Profil • RentACars</title>
<style>
:root{--card:#111827;--text:#f8fafc;--muted:#94a3b8;--accent:#22c55e}
*{box-sizing:border-box}body{margin:0;background:#0b1020;color:var(--text);font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif}
.container{max-width:600px;margin:32px auto;padding:0 16px}
.card{background:var(--card);border:1px solid rgba(255,255,255,.06);border-radius:16px;padding:16px}
h1{margin:0 0 12px}.muted{color:var(--muted);font-size:12px}
input{width:100%;padding:12px;border-radius:10px;border:1px solid rgba(255,255,255,.12);background:#0b1224;color:#f8fafc}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 12px;border-radius:10px;border:none;background:var(--accent);color:#052e12;cursor:pointer}
.flash{background:#0b1224;border:1px solid rgba(34,197,94,.35);color:#22c55e;padding:10px 12px;border-radius:10px;margin:12px 0}
.err{background:rgba(239,68,68,.15);color:#fecaca;border:1px solid rgba(239,68,68,.35);padding:10px;border-radius:10px;margin:12px 0}
a{color:#cbd5e1;text-decoration:none}
</style>
</head>
<body>
<div class="container">
  <div style="display:flex;gap:8px;align-items:center;justify-content:space-between;margin-bottom:8px">
    <h1>Profil</h1>
    <div style="display:flex;gap:8px">
      <a class="btn" style="background:transparent;border:1px solid rgba(255,255,255,.12);color:#fff" href="/rentacars/reports.php">← Raporlar</a>
      <a class="btn" style="background:transparent;border:1px solid rgba(255,255,255,.12);color:#fff" href="/rentacars/logout.php">Çıkış</a>
    </div>
  </div>
  <p class="muted">Kullanıcı: <strong><?php echo h($me['username']); ?></strong> (<?php echo h($me['role']); ?>)</p>
  <?php if($flash): ?><div class="flash"><?php echo h($flash); ?></div><?php endif; ?>
  <?php if($err): ?><div class="err"><?php echo h($err); ?></div><?php endif; ?>

  <div class="card">
    <h3 style="margin-top:0">Şifre Değiştir</h3>
    <form method="post" style="display:grid;gap:10px">
      <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
      <div>
        <label>Mevcut şifre</label>
        <input type="password" name="current_password" required>
      </div>
      <div>
        <label>Yeni şifre (min 8)</label>
        <input type="password" name="new_password" required>
      </div>
      <div>
        <label>Yeni şifre (tekrar)</label>
        <input type="password" name="new_password2" required>
      </div>
      <div><button class="btn" type="submit">Güncelle</button>
        <a class="muted" style="margin-left:8px" href="/rentacars/reports.php">İptal</a></div>
    </form>
  </div>
</div>
</body>
</html>
