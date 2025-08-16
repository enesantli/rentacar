kullanici_duzenle.php
<?php
// htdocs/rentacars/kullanici_duzenle.php
session_start();
require_once __DIR__ . '/baglan.php';
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
if (($_SESSION['admin_role'] ?? 'admin') !== 'admin') { die("Yetkisiz erişim. (Sadece admin)"); }

/* CSRF */
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$csrf = $_SESSION['csrf_token'];

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) { die("Geçersiz istek."); }
$id = (int)$_GET['id'];

$st = $baglan->prepare("SELECT id, username, role, created_at FROM admins WHERE id=?");
$st->bind_param("i",$id); $st->execute();
$u = $st->get_result()->fetch_assoc(); $st->close();
if (!$u) die("Kullanıcı bulunamadı.");

$mesaj=""; $tip="info";

if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (($_POST['csrf'] ?? '') !== $csrf) { $mesaj="Güvenlik doğrulaması başarısız."; $tip="error"; }
  else {
    $username = trim($_POST['username'] ?? '');
    $role     = trim($_POST['role'] ?? '');
    if ($username==='') { $mesaj="Kullanıcı adı gerekli."; $tip="error"; }
    else {
      if ($role!=='admin' && $role!=='editor') $role='editor';

      // Aynı kullanıcı adı başka id’de var mı?
      $st=$baglan->prepare("SELECT id FROM admins WHERE username=? AND id<>?");
      $st->bind_param("si",$username,$id); $st->execute();
      if ($st->get_result()->fetch_assoc()) { $mesaj="Bu kullanıcı adı kullanılıyor."; $tip="error"; }
      else {
        // Son admin’i devre dışı bırakmaya/demote etmeye karşı koruma
        if ($u['role']==='admin' && $role!=='admin') {
          $c = $baglan->query("SELECT COUNT(*) c FROM admins WHERE role='admin'")->fetch_assoc()['c'] ?? 0;
          if ((int)$c <= 1) { $mesaj="Sistemde en az 1 admin kalmalı."; $tip="error"; }
        }
        if ($tip!=='error') {
          $st=$baglan->prepare("UPDATE admins SET username=?, role=? WHERE id=?");
          $st->bind_param("ssi",$username,$role,$id);
          if ($st->execute()) {
            // Eğer kendi kaydını güncellediyse oturum bilgilerini tazele
            if ((int)$_SESSION['admin_id'] === $id) {
              $_SESSION['admin_username'] = $username;
              $_SESSION['admin_role']     = $role;
            }
            header("Location: kullanicilar.php");
            exit();
          } else { $mesaj="Hata: ".$st->error; $tip="error"; }
          $st->close();
        }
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
<title>Kullanıcı Düzenle</title>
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
      <h2>Kullanıcı Düzenle</h2>
      <a class="btn btn-outline" href="kullanicilar.php">Geri</a>
    </div>

    <?php if($mesaj): ?><div class="alert <?php echo htmlspecialchars($tip); ?>"><?php echo htmlspecialchars($mesaj); ?></div><?php endif; ?>

    <div class="card">
      <form method="post" class="form" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
        <div>
          <label>Kullanıcı Adı</label>
          <input name="username" value="<?php echo htmlspecialchars($u['username']); ?>" required>
        </div>
        <div>
          <label>Rol</label>
          <select name="role">
            <option value="editor" <?php if($u['role']==='editor') echo 'selected'; ?>>editor</option>
            <option value="admin"  <?php if($u['role']==='admin')  echo 'selected'; ?>>admin</option>
          </select>
        </div>
        <button class="btn btn-primary" type="submit">Kaydet</button>
      </form>
    </div>
  </div>
</body>
</html>
