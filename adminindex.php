admin/index.php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/roles.php'; // viewer ve üstü yeter

if (session_status() === PHP_SESSION_NONE) session_start();

$firmasay = $conn->query("SELECT COUNT(*) c FROM firmalar")->fetch_assoc()['c'] ?? 0;
$aracsay  = $conn->query("SELECT COUNT(*) c FROM araclar")->fetch_assoc()['c'] ?? 0;
$aktif    = $conn->query("SELECT COUNT(*) c FROM araclar WHERE durum=1")->fetch_assoc()['c'] ?? 0;
$pasif    = $conn->query("SELECT COUNT(*) c FROM araclar WHERE durum=0")->fetch_assoc()['c'] ?? 0;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8"><title>Admin Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{--bg:#f6f7fb;--card:#fff;--muted:#6b7280;--border:#e5e7eb;--shadow:0 6px 18px rgba(0,0,0,.06)}
  *{box-sizing:border-box} body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:var(--bg);margin:0;padding:20px}
  .container{max-width:1200px;margin:0 auto}.card{background:var(--card);border-radius:16px;box-shadow:var(--shadow);padding:20px}
  .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px}.stat{border:1px solid var(--border);border-radius:14px;padding:16px}
  .muted{color:var(--muted)}
</style>
</head>
<body>
<div class="container">
  <?php include __DIR__ . '/_navbar.php'; ?>

  <div class="grid">
    <div class="stat"><h3>Toplam Firma</h3><div style="font-size:28px;font-weight:800"><?= (int)$firmasay ?></div></div>
    <div class="stat"><h3>Toplam Araç</h3><div style="font-size:28px;font-weight:800"><?= (int)$aracsay ?></div></div>
    <div class="stat"><h3>Aktif Araç</h3><div style="font-size:28px;font-weight:800"><?= (int)$aktif ?></div></div>
    <div class="stat"><h3>Pasif Araç</h3><div style="font-size:28px;font-weight:800"><?= (int)$pasif ?></div></div>
  </div>

  <div class="card" style="margin-top:16px">
    <h2 style="margin:0 0 8px">Hızlı Erişim</h2>
    <p class="muted">Sık kullanılan sayfalara kısayol:</p>
    <p>
      <a href="/rentacars/admin/firma_listesi.php">Firmalar</a> ·
      <a href="/rentacars/admin/arac_listesi.php">Araçlar</a> ·
      <?php if (role_at_least('editor')): ?><a href="/rentacars/admin/yeni_firma.php">Yeni Firma</a> ·<?php endif; ?>
      <a href="/rentacars/admin/arac_resim_yukle.php">Araç Görselleri</a>
    </p>
  </div>
</div>
</body>
</html>
