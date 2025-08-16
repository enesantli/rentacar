users_bulk_delete.php
<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php"); exit;
}
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    $_SESSION['flash'] = "Bu işlem için yetkiniz yok.";
    header("Location: users.php"); exit;
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $_SESSION['flash'] = "Geçersiz istek yöntemi.";
    header("Location: users.php"); exit;
}
if (!isset($_POST["csrf_token"]) || !isset($_SESSION["csrf_token"]) || $_POST["csrf_token"] !== $_SESSION["csrf_token"]) {
    $_SESSION['flash'] = "Geçersiz CSRF anahtarı.";
    header("Location: users.php"); exit;
}

$ids = $_POST['ids'] ?? [];
$ids = array_filter(array_map('intval', (array)$ids));

if (empty($ids)) {
    $_SESSION['flash'] = "Silmek için en az bir kullanıcı seçiniz.";
    header("Location: users.php"); exit;
}

// Kendini silmeyi engelle
if (isset($_SESSION["user_id"])) {
    $self = (int)$_SESSION["user_id"];
    $ids = array_values(array_diff($ids, [$self]));
}

if (empty($ids)) {
    $_SESSION['flash'] = "Kendi hesabınızı silemezsiniz.";
    header("Location: users.php"); exit;
}

$in = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));

$sql = "DELETE FROM users WHERE id IN ($in)";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$ids);

if ($stmt->execute()) {
    $_SESSION['flash'] = "Seçili kullanıcı(lar) silindi.";
} else {
    $_SESSION['flash'] = "Toplu silme sırasında bir hata oluştu.";
}
$stmt->close();

header("Location: users.php");
exit;
