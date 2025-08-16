admin/firma_sil.php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/roles.php';
require_role('admin');
require_once __DIR__ . '/../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo "Yalnızca POST."; exit; }
if (session_status() === PHP_SESSION_NONE) session_start();
if (!csrf_token_validate($_POST['csrf_token'] ?? '')) { http_response_code(400); echo "Geçersiz güvenlik anahtarı."; exit; }

$firma_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($firma_id <= 0) { http_response_code(400); echo "Geçersiz firma ID."; exit; }

try {
  $conn->begin_transaction();
  $stmt=$conn->prepare("DELETE FROM firmalar WHERE id=?"); $stmt->bind_param('i',$firma_id); $stmt->execute();
  $conn->commit();
  header('Location: /rentacars/admin/firma_listesi.php?deleted=1'); exit;
} catch (Throwable $e) {
  $conn->rollback(); http_response_code(500); echo "Silme sırasında hata: ".htmlspecialchars($e->getMessage()); exit;
}
