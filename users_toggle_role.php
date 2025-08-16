users_toggle_role.php
<?php
session_start();
require_once "config.php";
header('Content-Type: application/json; charset=utf-8');

function respond($ok, $msg = '', $newRole = null) {
    echo json_encode(['success'=>$ok, 'message'=>$msg, 'new_role'=>$newRole]);
    exit;
}

// Yetki kontrolleri
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    respond(false, 'Oturum geçersiz.');
}
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    respond(false, 'Bu işlem için yetkiniz yok.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Geçersiz istek yöntemi.');
}
if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    respond(false, 'Geçersiz CSRF anahtarı.');
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    respond(false, 'Geçersiz kullanıcı.');
}

// Kendini rol düşürmeyi engelle (admin → user)
if (isset($_SESSION["user_id"]) && (int)$_SESSION["user_id"] === $id) {
    respond(false, 'Kendi rolünüzü bu ekrandan değiştiremezsiniz.');
}

// Şimdiki rolü çek
$stmt = $conn->prepare("SELECT role FROM users WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

if (!$user) {
    respond(false, 'Kullanıcı bulunamadı.');
}

$current = $user['role'] === 'admin' ? 'admin' : 'user';
$new     = ($current === 'admin') ? 'user' : 'admin';

// Güncelle
$u = $conn->prepare("UPDATE users SET role=? WHERE id=?");
$u->bind_param("si", $new, $id);
if ($u->execute()) {
    $u->close();
    respond(true, 'Rol güncellendi.', $new);
}
$u->close();
respond(false, 'Güncelleme başarısız.');
