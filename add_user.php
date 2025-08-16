add_user.php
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

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$errors = [];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Geçersiz istek. Lütfen tekrar deneyin.";
    }

    $username = trim($_POST["username"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $role     = trim($_POST["role"] ?? "user");
    $password = $_POST["password"] ?? "";

    if ($username === "") $errors[] = "Kullanıcı adı zorunlu.";
    if ($email === "") $errors[] = "Email zorunlu.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Geçerli bir email giriniz.";
    if ($password === "" || strlen($password) < 6) $errors[] = "Parola en az 6 karakter olmalı.";
    if (!in_array($role, ["admin","user"], true)) $role = "user";

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username=? OR email=? LIMIT 1");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) $errors[] = "Bu kullanıcı adı veya e-posta zaten kayıtlı.";
        $stmt->close();
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?,?,?,?)");
        $stmt->bind_param("ssss", $username, $email, $hash, $role);
        if ($stmt->execute()) {
            $_SESSION['flash'] = "Kullanıcı başarıyla eklendi.";
            header("Location: users.php");
            exit;
        } else {
            $errors[] = "Kayıt sırasında hata oluştu.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Yeni Kullanıcı Ekle</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f4f4f4; }
        .container { width:95%; max-width:600px; margin:24px auto; background:#fff; padding:18px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,.1); }
        .top-menu a { text-decoration:none; padding:8px 12px; background:#007bff; color:#fff; border-radius:6px; }
        .field { margin-bottom:12px; display:flex; flex-direction:column; }
        label { margin-bottom:6px; font-weight:bold; }
        input, select { padding:10px; border:1px solid #ddd; border-radius:6px; }
        .btn { padding:10px 12px; border:none; background:#198754; color:#fff; border-radius:6px; cursor:pointer; }
        .errors { background:#ffe6e6; border:1px solid #ffb3b3; color:#842029; padding:10px; border-radius:6px; margin-bottom:12px; }
    </style>
</head>
<body>
<div class="container">
    <div class="top-menu" style="margin-bottom:12px;"><a href="users.php">← Kullanıcılara Dön</a></div>
    <h2>Yeni Kullanıcı Ekle</h2>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <ul>
                <?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <div class="field">
            <label for="username">Kullanıcı Adı</label>
            <input id="username" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="field">
            <label for="role">Rol</label>
            <select id="role" name="role">
                <option value="user"  <?= (($_POST['role'] ?? '')==='user')?'selected':''; ?>>user</option>
                <option value="admin" <?= (($_POST['role'] ?? '')==='admin')?'selected':''; ?>>admin</option>
            </select>
        </div>
        <div class="field">
            <label for="password">Parola</label>
            <input id="password" name="password" type="password" required>
        </div>
        <button class="btn" type="submit">Kaydet</button>
    </form>
</div>
</body>
</html>
