admin/_navbar.php
<?php
// admin/_navbar.php
require_once __DIR__ . '/../includes/roles.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$username = $_SESSION['username'] ?? 'kullanıcı';
$role     = current_role();
?>
<style>
  .nav {display:flex;align-items:center;justify-content:space-between;background:#111827;color:#fff;
        padding:10px 16px; border-radius:12px; margin-bottom:16px}
  .nav a {color:#fff;text-decoration:none;margin-right:12px;font-weight:600}
  .nav .left, .nav .right {display:flex;align-items:center}
  .nav .tag {background:#374151;border:1px solid #4b5563;border-radius:999px;padding:4px 10px;margin-left:8px;font-size:12px}
  .nav .btn {background:#2563eb;border-radius:10px;padding:8px 12px;margin-left:8px}
  .nav .btn.gray {background:#4b5563}
  .nav .sep {width:1px;height:20px;background:#374151;margin:0 10px}
</style>

<div class="nav">
  <div class="left">
    <a href="/rentacars/admin">Dashboard</a>
    <a href="/rentacars/admin/firma_listesi.php">Firmalar</a>
    <a href="/rentacars/admin/arac_listesi.php">Araçlar</a>

    <?php if (role_at_least('editor')): ?>
      <a href="/rentacars/admin/yeni_firma.php">Yeni Firma</a>
    <?php endif; ?>

    <div class="sep"></div>

    <?php if (role_is('admin')): ?>
      <a class="btn gray" href="/rentacars/admin/kullanici_listesi.php" title="(Opsiyonel) Sonra ekleriz">Kullanıcılar</a>
    <?php endif; ?>
  </div>

  <div class="right">
    <span><?= htmlspecialchars($username) ?></span>
    <span class="tag"><?= htmlspecialchars($role) ?></span>
    <a class="btn" href="/rentacars/logout.php">Çıkış</a>
  </div>
</div>
