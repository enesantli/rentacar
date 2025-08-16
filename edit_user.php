edit_user.php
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

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    $_SESSION['flash'] = "Geçersiz kullanıcı.";
    header("Location: users.php");
    exit;
}

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$errors = [];
// Kullanıcıyı getir
$stmt = $conn->prepare("SELECT id, username, email, role FROM users WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    $_SESSION['flash'] = "Kullanıcı bulunamadı.";
    header("Location: users.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Geçersiz istek. Lütfen tekrar deneyin.";
    }

    $username = trim($_POST["username"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $role     = trim($_POST["role"] ?? "user");
    $password = $_POST["password"] ?? ""; // boş ise değiştirme

    if ($username === "") $errors[] = "Kullanıcı adı zorunlu.";
    if ($email === "") $errors[] = "Email zorunlu.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Geçerli bir email giriniz.";
    if (!in_array($role, ["admin","user"], true)) $role = "user";

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE (username=? OR email=?) AND id<>? LIMIT 1");
        $stmt->bind_param("ssi", $username, $email, $id);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) $errors[] = "Bu kullanıcı adı veya e-posta başka bir kayıtta kullanılıyor.";
        $stmt->close();
    }

    if (empty($errors)) {
        if ($password !== "") {
            if (strlen($password) < 6) {
                $errors[] = "Parola en az 6 karakter olmalı.";
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("UPDATE users SET username=?, email=?, role=?, password_hash=? WHERE id=?");
                $stmt->bind_param("ssssi", $username, $email, $role, $hash, $id);
            }
        } else {
            $stmt = $conn->prepare("UPDATE users SET username=?, email=?, role=? WHERE id=?");
            $stmt->bind_param("sssi", $username, $email, $role, $id);
        }

        if (empty($errors)) {
            if ($stmt->execute()) {
                $_SESSION['flash'] = "Kullanıcı güncellendi.";
                header("Location: users.php");
                exit;
            } else {
                $errors[] = "Güncelleme sırasında hata oluştu.";
            }
            $stmt->close();
        }
    }

    // Hatalarda formu doldurulmuş şekilde göstermek için $user'ı güncelle
    $user['username'] = $username;
    $user['email']    = $email;
    $user['role']     = $role;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kullanıcı Düzenle</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f4f4f4; }
        .container { width:95%; max-width:600px; margin:24px auto; background:#fff; padding:18px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,.1); }
        .top-menu a { text-decoration:none; padding:8px 12px; background:#007bff; color:#fff; border-radius:6px; }
        .field { margin-bottom:12px; display:flex; flex-direction:column; }
        label { margin-bottom:6px; font-weight:bold; }
        input, select { padding:10px; border:1px solid #ddd; border-radius:6px; }
        .btn { padding:10px 12px; border:none; background:#198754; color:#fff; border-radius:6px; cursor:pointer; }
        .errors { background:#ffe6e6; border:1px solid #ffb3b3; color:#842029; padding:10px; border-radius:6px; margin-bottom:12px; }
        .muted { color:#888; font-size:12px; }
    </style>
</head>
<body>
<div class="container">
    <div class="top-menu" style="margin-bottom:12px;"><a href="users.php">← Kullanıcılara Dön</a></div>
    <h2>Kullanıcı Düzenle (#<?= (int)$user['id'] ?>)</h2>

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
            <input id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>
        <div class="field">
            <label for="role">Rol</label>
            <select id="role" name="role">
                <option value="user"  <?= ($user['role']==='user')?'selected':''; ?>>user</option>
                <option value="admin" <?= ($user['role']==='admin')?'selected':''; ?>>admin</option>
            </select>
        </div>
        <div class="field">
            <label for="password">Parola (boş bırakılırsa değişmez)</label>
            <input id="password" name="password" type="password" placeholder="Yeni parola (opsiyonel)">
        </div>
        <button class="btn" type="submit">Güncelle</button>
        <div class="muted" style="margin-top:8px;">Not: Parola alanını boş bırakırsanız mevcut parola korunur.</div>
    </form>
</div>
</body>
</html>

