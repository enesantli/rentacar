sifre_degistir.php
<?php
// htdocs/rentacars/sifre_degistir.php
session_start();
if (empty($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}
require_once __DIR__ . '/baglan.php';

/* Basit CSRF token */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$mesaj = "";
$tip   = "info";

/* Şifre politikası kontrolü */
function sifre_guc_kontrol($pw) {
    // En az 8 karakter, en az bir harf ve bir rakam
    if (strlen($pw) < 8) return "Şifre en az 8 karakter olmalı.";
    if (!preg_match('/[A-Za-z]/', $pw)) return "Şifre en az bir harf içermeli.";
    if (!preg_match('/\d/', $pw)) return "Şifre en az bir rakam içermeli.";
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $_SESSION['csrf_token']) {
        $mesaj = "Güvenlik doğrulaması başarısız.";
        $tip = "error";
    } else {
        $mevcut = $_POST['mevcut'] ?? '';
        $yeni1  = $_POST['yeni1'] ?? '';
        $yeni2  = $_POST['yeni2'] ?? '';

        if ($yeni1 !== $yeni2) {
            $mesaj = "Yeni şifreler eşleşmiyor.";
            $tip = "error";
        } else {
            $kontrol = sifre_guc_kontrol($yeni1);
            if ($kontrol !== true) {
                $mesaj = $kontrol;
                $tip = "error";
            } else {
                // Mevcut şifre doğru mu?
                $stmt = $baglan->prepare("SELECT id, password_hash FROM admins WHERE id = ?");
                $stmt->bind_param("i", $_SESSION['admin_id']);
                $stmt->execute();
                $admin = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$admin || !password_verify($mevcut, $admin['password_hash'])) {
                    $mesaj = "Mevcut şifre hatalı.";
                    $tip = "error";
                } else {
                    // Aynı şifre olmasın
                    if (password_verify($yeni1, $admin['password_hash'])) {
                        $mesaj = "Yeni şifre mevcut şifre ile aynı olamaz.";
                        $tip = "error";
                    } else {
                        $hash = password_hash($yeni1, PASSWORD_BCRYPT);
                        $stmt = $baglan->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
                        $stmt->bind_param("si", $hash, $_SESSION['admin_id']);
                        if ($stmt->execute()) {
                            $mesaj = "Şifreniz başarıyla güncellendi.";
                            $tip = "success";
                        } else {
                            $mesaj = "Güncelleme sırasında hata oluştu: " . $stmt->error;
                            $tip = "error";
                        }
                        $stmt->close();
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Şifre Değiştir | RentACars</title>
<link rel="stylesheet" href="style.css">
<style>
  body { background:#f8fafc; margin:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu; }
  .wrap { max-width:720px; margin:32px auto; padding:0 16px; }
  .header { display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; }
  .title { font-size:20px; font-weight:700; }
  .toolbar { display:flex; gap:8px; }
  .btn { padding:10px 12px; border:none; border-radius:10px; cursor:pointer; }
  .btn-primary { background:#2563eb; color:#fff; }
  .btn-outline { background:#fff; color:#2563eb; border:1px solid #2563eb; }
  .card { background:#fff; border:1px solid #e5e7eb; border-radius:14px; padding:16px; }
  .form { display:grid; gap:12px; }
  .form label { font-weight:600; }
  .form input { padding:10px; border:1px solid #e5e7eb; border-radius:8px; }
  .alert { padding:10px 12px; border-radius:10px; margin-bottom:12px; }
  .alert.info { background:#eef2ff; color:#1e40af; border:1px solid #c7d2fe; }
  .alert.success { background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; }
  .alert.error { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; }
  .hint { font-size:12px; color:#6b7280; }
</style>
</head>
<body>
  <div class="wrap">
    <div class="header">
      <div class="title">Şifre Değiştir</div>
      <div class="toolbar">
        <a class="btn btn-outline" href="dashboard.php">Dashboard</a>
        <a class="btn btn-outline" href="araclar.php">Araçlar</a>
        <a class="btn btn-primary" href="logout.php">Çıkış</a>
      </div>
    </div>

    <?php if ($mesaj): ?>
      <div class="alert <?php echo htmlspecialchars($tip); ?>"><?php echo htmlspecialchars($mesaj); ?></div>
    <?php else: ?>
      <div class="alert info">Güçlü bir şifre belirleyin: en az 8 karakter, bir harf ve bir rakam içermeli.</div>
    <?php endif; ?>

    <div class="card">
      <form class="form" method="POST" action="sifre_degistir.php" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
        <div>
          <label>Mevcut Şifre</label>
          <input type="password" name="mevcut" required>
        </div>
        <div>
          <label>Yeni Şifre</label>
          <input type="password" name="yeni1" required>
          <div class="hint">En az 8 karakter, harf ve rakam içermeli.</div>
        </div>
        <div>
          <label>Yeni Şifre (Tekrar)</label>
          <input type="password" name="yeni2" required>
        </div>
        <button class="btn btn-primary" type="submit">Şifreyi Güncelle</button>
      </form>
    </div>
  </div>
</body>
</html>
