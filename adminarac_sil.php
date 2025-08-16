admin/arac_sil.php
<?php
// admin/arac_sil.php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo "Yalnızca POST."; exit; }
if (session_status() === PHP_SESSION_NONE) session_start();
if (!csrf_token_validate($_POST['csrf_token'] ?? '')) { http_response_code(400); echo "Geçersiz CSRF."; exit; }

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) { http_response_code(400); echo "Geçersiz ID."; exit; }

// Görselleri diskte de temizleyelim
$uploadDir = __DIR__ . '/../uploads/vehicles';
try {
  $conn->begin_transaction();

  // Görsel dosya adlarını çek
  $s = $conn->prepare("SELECT file_name FROM arac_resimleri WHERE arac_id=?");
  $s->bind_param('i', $id);
  $s->execute();
  $res = $s->get_result();
  $files = [];
  while ($row = $res->fetch_assoc()) $files[] = $row['file_name'];

  // Önce görselleri sil (DB)
  $delImgs = $conn->prepare("DELETE FROM arac_resimleri WHERE arac_id=?");
  $delImgs->bind_param('i', $id);
  $delImgs->execute();

  // Sonra aracı sil
  $delCar = $conn->prepare("DELETE FROM araclar WHERE id=?");
  $delCar->bind_param('i', $id);
  $delCar->execute();

  $conn->commit();

  // Diskten dosyaları kaldır
  foreach ($files as $fn) {
    $p = $uploadDir . '/' . $fn;
    if (is_file($p)) @unlink($p);
  }

  header('Location: /rentacars/admin/arac_listesi.php?deleted=1');
  exit;
} catch (Throwable $e) {
  $conn->rollback();
  http_response_code(500);
  echo "Silme hatası: " . htmlspecialchars($e->getMessage());
  exit;
}
