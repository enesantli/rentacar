login_process_example.php
<?php
// ÖRNEK: login form POST -> bu dosya
session_start();
require_once "config.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? ''); // username veya email
    $pass  = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT id, username, email, password_hash, role FROM users WHERE username=? OR email=? LIMIT 1");
    $stmt->bind_param("ss", $login, $login);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($pass, $user['password_hash'])) {
        $_SESSION['loggedin'] = true;
        $_SESSION['user_id']  = (int)$user['id'];
        $_SESSION['role']     = $user['role']; // 'admin' | 'user'
        $_SESSION['username'] = $user['username'];
        header("Location: dashboard.php");
        exit;
    } else {
        $_SESSION['flash'] = "Hatalı kullanıcı adı/e-posta veya parola.";
        header("Location: login.php");
        exit;
    }
} else {
    header("Location: login.php");
    exit;
}
