kullanici_ekle.php
<?php
// htdocs/rentacars/kullanici_ekle.php
session_start();
require_once __DIR__ . '/baglan.php';
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
if (($_SESSION['admin_role'] ?? 'admin') !== 'admin') { die("Yetkisiz erişim. (Sadece admin)"); }

/* CSRF */
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$csrf = $_SESSION['csrf_token'];

$mesaj = ""; $tip="info";

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (($_POST['csrf'] ?? '') !== $csrf) { $mesaj="Güvenlik doğrulaması başarısız."; $tip="error"; }
  else {
    $u   = trim($_POST['username'] ?? '');
    $r   = trim($_POST['role'] ?? 'editor');
    $pw1 = $_POST['pw1'] ?? '';
    $pw2 = $_POST['pw2'] ?? '';

    if ($u==='' || $pw1==='' || $pw2==='') { $mesaj="Tüm alanlar zorunlu."; $tip="error"; }
    elseif ($pw1 !== $pw2) { $mesaj="Şifreler eşleşmiyor."; $tip="error"; }
    elseif (strlen($pw1) < 8 || !preg_match('/[A-Za-z]/',$pw1) || !preg_match('/\d/',$pw1)) {
      $mesaj="Şifre en az 8 karakter, bir harf ve rakam içermeli."; $tip="error";
    } else {
      // kullanıcı adı benzersiz mi?
      $st=$baglan->prepare("SELECT id FROM admins WHERE username=?");
      $st->bind_param("s",$u); $st->execute();
      if ($st->get_result()->fetch_assoc()) { $mesaj="Bu kullanıcı adı zaten mevcut."; $tip="error"; }
      else {
        if ($r!=='admin' && $r!=='editor') $r='editor';
        $hash = password_hash($pw1, PASSWORD_BCRYPT);
        $st=$baglan->prepare("INSERT INTO admins (username, password_hash, role) VALUES (?,?,?)");
        $st->bind_param("sss",$u,$hash,$r);
        if ($st->execute()) { header("Location: kullanicilar.php"); exit(); }
        else { $mesaj="Hata: ".$st->error; $tip="error"; }
      }
      $st->close();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Kullanıcı Ekle</title>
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
  input,select{padding:10px;border:1px solid #e5e7eb;border-radius:8px}
  .alert{padding:10px 12px;border-radius:10px;margin:10px 0}
  .alert.info{background:#eef2ff;color:#1e40af;border:1px solid #c7d2fe}
  .alert.error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
</style>
</head>
<body>
  <div class="wrap">
    <div class="head">
      <h2>Kullanıcı Ekle</h2>
      <a class="btn btn-outline" href="kullanicilar.php">Geri</a>
    </div>

    <?php if($mesaj): ?><div class="alert <?php echo htmlspecialchars($tip); ?>"><?php echo htmlspecialchars($mesaj); ?></div><?php endif; ?>

    <div class="card">
      <form method="post" class="form" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
        <div>
          <label>Kullanıcı Adı</label>
          <input name="username" required>
        </div>
        <div>
          <label>Rol</label>
          <select name="role">
            <option value="editor">editor</option>
            <option value="admin">admin</option>
          </select>
        </div>
        <div>
          <label>Şifre</label>
          <input type="password" name="pw1" required>
        </div>
        <div>
          <label>Şifre (Tekrar)</label>
          <input type="password" name="pw2" required>
        </div>
        <button class="btn btn-primary" type="submit">Kaydet</button>
      </form>
    </div>
  </div>
</body>
</html>
