delete_user.php
<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    $_SESSION['flash'] = "Bu işlem için yetkiniz yok.";
    header("Location: users.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $_SESSION['flash'] = "Geçersiz istek yöntemi.";
    header("Location: users.php");
    exit;
}

// CSRF
if (!isset($_POST["csrf_token"]) || !isset($_SESSION["csrf_token"]) || $_POST["csrf_token"] !== $_SESSION["csrf_token"]) {
    $_SESSION['flash'] = "Geçersiz CSRF anahtarı.";
    header("Location: users.php");
    exit;
}

$id = isset($_POST["id"]) ? (int)$_POST["id"] : 0;
if ($id <= 0) {
    $_SESSION['flash'] = "Geçersiz kullanıcı.";
    header("Location: users.php");
    exit;
}

// Kendini silmeyi engelle (önerilir)
if (isset($_SESSION["user_id"]) && (int)$_SESSION["user_id"] === $id) {
    $_SESSION['flash'] = "Kendi hesabınızı silemezsiniz.";
    header("Location: users.php");
    exit;
}

$stmt = $conn->prepare("DELETE FROM users WHERE id=?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    $_SESSION['flash'] = "Kullanıcı silindi.";
} else {
    $_SESSION['flash'] = "Silme sırasında bir hata oluştu.";
}
$stmt->close();

header("Location: users.php");
exit;
