arac_sil.php
<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}
require_once "baglan.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Geçersiz istek.");
}
if (!isset($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf_token'] ?? '')) {
    die("Güvenlik doğrulaması başarısız.");
}
if (!isset($_POST['id']) || !ctype_digit($_POST['id'])) {
    die("Geçersiz ID.");
}
$id = (int)$_POST['id'];

/* Önce resim adını al */
$stmt = $baglan->prepare("SELECT resim FROM araclar WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$res) {
    die("Kayıt bulunamadı.");
}

/* Kaydı sil */
$stmt = $baglan->prepare("DELETE FROM araclar WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    // Eski resmi sil
    if (!empty($res['resim']) && file_exists(__DIR__."/uploads/".$res['resim'])) {
        @unlink(__DIR__."/uploads/".$res['resim']);
    }
    header("Location: araclar.php");
    exit();
} else {
    echo "Hata: " . $stmt->error;
}
$stmt->close();
