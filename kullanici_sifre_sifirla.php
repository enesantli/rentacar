kullanici_sifre_sifirla.php
<?php
// htdocs/rentacars/kullanici_sifre_sifirla.php
session_start();
require_once __DIR__ . '/baglan.php';
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
if (($_SESSION['admin_role'] ?? 'admin') !== 'admin') { die("Yetkisiz erişim. (Sadece admin)"); }

/* CSRF */
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$csrf = $_SESSION['csrf_token'];

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) { die("Geçersiz istek."); }
$id = (int)$_GET['id'];

$st=$baglan->prepare("SELECT id, username FROM admins WHERE id=?");
$st->bind_param("i",$id); $st->execute(); $u=$st->get_result()->fetch_assoc(); $st->close();
if (!$u) die("Kullanıcı bulunamadı.");

$mesaj=""; $tip="info";

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (($_POST['csrf'] ?? '') !== $csrf) { $mesaj="Güvenlik doğrulaması başarısız."; $tip="error"; }
  else {
    $pw1 = $_POST['pw1'] ?? ''; $pw2 = $_POST['pw2'] ?? '';
    if ($pw1==='' || $pw2==='') { $mesaj="Şifre alanları zorunlu."; $tip="error"; }
    elseif ($pw1!==$pw2) { $mesaj="Şifreler eşleşmiyor."; $tip="error"; }
    elseif (strlen($pw1)<8 || !preg_match('/[A-Za-z]/',$pw1) || !preg_match('/\d/',$pw1)) { $mesaj="Şifre en az 8 karakter, harf ve rakam içermeli."; $tip="error"; }
    else {
      $hash = password_hash($pw1, PASSWORD_BCRYPT);
      $st=$baglan->prepare("UPDATE admins SET password_hash=? WHERE id=?");
      $st->bind_param("si",$hash,$id);
      if ($st->execute()) { header("Location: kullanicilar.php"); exit(); }
      else { $mesaj="Hata: ".$st->error; $tip="error"; }
      $st->close();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Şifre Sıfırla</title>
<link rel="stylesheet" href="style.css">
<style>
  body{background:#f8fafc;margin:0;font-family:system-ui}
  .wrap{max-width:720px;margin:24px auto;padding:0 16px}
  .head{display:flex;justify-content:space-between;align-items:center}
  .btn{padding:10px 12px;border:none;border-radius:10px;cursor:pointer}
  .btn-outline{background:#fff;color:#2563eb;border:1px solid #2563eb}
  .btn-primary{background:#2563eb;color:#fff}
  .card{background:#fff;border:1px solid #eee;border-radius:14px;padding:16px;margin-top:12px}
  .form{display:grid;gap:12px}
  input{padding:10px;border:1px solid #e5e7eb;border-radius:8px}
  .alert{padding:10px 12px;border-radius:10px;margin:10px 0}
  .alert.error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
</style>
</head>
<body>
  <div class="wrap">
    <div class="head">
      <h2>Şifre Sıfırla — <?php echo htmlspecialchars($u['username']); ?></h2>
      <a class="btn btn-outline" href="kullanicilar.php">Geri</a>
    </div>
    <?php if($mesaj): ?><div class="alert error"><?php echo htmlspecialchars($mesaj); ?></div><?php endif; ?>
    <div class="card">
      <form method="post" class="form" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
        <div>
          <label>Yeni Şifre</label>
          <input type="password" name="pw1" required>
        </div>
        <div>
          <label>Yeni Şifre (Tekrar)</label>
          <input type="password" name="pw2" required>
        </div>
        <button class="btn btn-primary" type="submit">Güncelle</button>
      </form>
    </div>
  </div>
</body>
</html>
