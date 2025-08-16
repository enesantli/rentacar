admin_reset.php
<?php
// htdocs/rentacars/admin_reset.php  (EMAILSİZ, UYUMLU SÜRÜM)
require_once __DIR__ . "/baglan.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* Tablo yoksa en sade haliyle oluştur (email YOK) */
$baglan->query("
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(80) UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) DEFAULT 'admin',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

/* İşlem */
$msg = $err = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $pass     = (string)($_POST['password'] ?? '');

  if ($username === '' || $pass === '') {
    $err = "Kullanıcı adı ve yeni şifre zorunlu.";
  } else {
    // kullanıcı var mı?
    $st = $baglan->prepare("SELECT id FROM admins WHERE username=? LIMIT 1");
    $st->bind_param("s", $username);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();

    $hash = password_hash($pass, PASSWORD_DEFAULT);

    if ($row) {
      $u = $baglan->prepare("UPDATE admins SET password_hash=? WHERE id=?");
      $u->bind_param("si", $hash, $row['id']);
      $u->execute(); $u->close();
      $msg = "Parola güncellendi: {$username}";
    } else {
      $ins = $baglan->prepare("INSERT INTO admins(username,password_hash,role) VALUES (?,?,'admin')");
      $ins->bind_param("ss", $username, $hash);
      $ins->execute(); $ins->close();
      $msg = "Yeni admin oluşturuldu: {$username}";
    }
  }
}

/* Liste */
$admins = [];
$res = $baglan->query("SELECT id, username, role, created_at FROM admins ORDER BY id ASC");
while($r = $res->fetch_assoc()) $admins[] = $r;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Admin Parola Sıfırlama | RentACars</title>
<style>
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto;background:#f8fafc;margin:0;padding:24px}
  .wrap{max-width:720px;margin:0 auto}
  .card{background:#fff;border:1px solid #eee;border-radius:12px;padding:16px;margin-bottom:16px}
  .row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
  input{padding:10px;border:1px solid #e5e7eb;border-radius:8px;width:100%}
  button{padding:10px 12px;border:none;border-radius:8px;background:#2563eb;color:#fff;cursor:pointer}
  table{width:100%;border-collapse:collapse}
  th,td{padding:8px;border-bottom:1px solid #eee;text-align:left}
  .msg{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:8px;border-radius:8px;margin-bottom:10px}
  .err{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:8px;border-radius:8px;margin-bottom:10px}
  .muted{color:#6b7280;font-size:12px}
</style>
</head>
<body>
<div class="wrap">
  <h2>Admin Parola Sıfırlama / Oluşturma</h2>

  <?php if($msg): ?><div class="msg"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <?php if($err): ?><div class="err"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

  <div class="card">
    <form method="post" autocomplete="off">
      <div class="row">
        <div>
          <label>Kullanıcı adı</label>
          <input name="username" list="userlist" placeholder="örn: admin" required>
          <datalist id="userlist">
            <?php foreach($admins as $a): ?>
              <option value="<?php echo htmlspecialchars($a['username']); ?>">
            <?php endforeach; ?>
          </datalist>
        </div>
        <div>
          <label>Yeni şifre</label>
          <input name="password" type="text" placeholder="örn: admin123" required>
        </div>
      </div>
      <div style="margin-top:10px">
        <button type="submit">Kaydet</button>
        <a href="login.php" style="margin-left:8px">Girişe dön</a>
      </div>
      <p class="muted">Not: İşiniz bitince bu dosyayı güvenlik için silin.</p>
    </form>
  </div>

  <div class="card">
    <h3>Mevcut Adminler</h3>
    <?php if(empty($admins)): ?>
      <p>Henüz admin yok.</p>
    <?php else: ?>
      <table>
        <thead><tr><th>ID</th><th>Kullanıcı</th><th>Rol</th><th>Oluşturulma</th></tr></thead>
        <tbody>
          <?php foreach($admins as $a): ?>
            <tr>
              <td><?php echo (int)$a['id']; ?></td>
              <td><?php echo htmlspecialchars($a['username']); ?></td>
              <td><?php echo htmlspecialchars($a['role']); ?></td>
              <td><?php echo htmlspecialchars($a['created_at']); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
