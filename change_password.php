change_password.php
<?php
/**
 * change_password.php — TAM DOSYA
 * Oturum açık kullanıcı için mevcut şifre doğrulama + yeni şifre belirleme.
 * - Hem USERS hem KULLANICILAR tablosunu destekler ve varsa ikisini de günceller.
 */

session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: giris.php');
    exit;
}

require_once __DIR__ . '/config.php';

// ---------- Helpers ----------
function looks_hashed($hash) {
    if (!is_string($hash)) return false;
    $i = password_get_info($hash);
    if (!empty($i['algo'])) return true;
    if (substr($hash,0,4)==='$2y$' || substr($hash,0,4)==='$2a$' || substr($hash,0,7)==='$argon2') return true;
    return strlen($hash) >= 50 && preg_match('/^[A-Za-z0-9\.\/\$]+$/',$hash);
}
function verify_pass($input, $stored) {
    if (looks_hashed($stored)) return password_verify($input, $stored);
    return function_exists('hash_equals') ? hash_equals($stored, $input) : ($stored === $input);
}
function table_exists(mysqli $db, $name){
    $sql = "SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1";
    $st  = $db->prepare($sql);
    $st->bind_param('s',$name);
    $st->execute();
    $res = $st->get_result();
    return $res && $res->num_rows > 0;
}
function get_user_from_users(mysqli $db, $username){
    $sql = "SELECT id, username, email, password, IFNULL(is_active,1) AS is_active FROM users WHERE username=? OR email=? LIMIT 1";
    $st = $db->prepare($sql);
    $st->bind_param('ss',$username,$username);
    $st->execute();
    $res = $st->get_result();
    return $res ? $res->fetch_assoc() : null;
}
function get_user_from_kullanicilar(mysqli $db, $username){
    // kolon keşfi
    $cols = [];
    $q = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='kullanicilar'";
    if ($rs = $db->query($q)) while($r=$rs->fetch_assoc()) $cols[strtolower($r['COLUMN_NAME'])]=true;
    $idCol = isset($cols['id'])?'id':(isset($cols['user_id'])?'user_id':null);
    $uCol  = isset($cols['kullanici_adi'])?'kullanici_adi':(isset($cols['username'])?'username':(isset($cols['kadi'])?'kadi':null));
    $eCol  = isset($cols['email'])?'email':(isset($cols['eposta'])?'eposta':(isset($cols['mail'])?'mail':null));
    $pCol  = isset($cols['password'])?'password':(isset($cols['sifre'])?'sifre':null);
    $aCol  = isset($cols['is_active'])?'is_active':(isset($cols['aktif'])?'aktif':(isset($cols['status'])?'status':(isset($cols['durum'])?'durum':null)));
    if (!$idCol || !$uCol || !$pCol) return [null,null,null,null,null]; // yeterli kolon yok

    if ($eCol){
        $sql = "SELECT $idCol AS id, $uCol AS username, $eCol AS email, $pCol AS password, ".($aCol?$aCol:"1")." AS is_active
                FROM kullanicilar WHERE $uCol=? OR $eCol=? LIMIT 1";
        $st = $db->prepare($sql);
        $st->bind_param('ss',$username,$username);
    } else {
        $sql = "SELECT $idCol AS id, $uCol AS username, NULL AS email, $pCol AS password, ".($aCol?$aCol:"1")." AS is_active
                FROM kullanicilar WHERE $uCol=? LIMIT 1";
        $st = $db->prepare($sql);
        $st->bind_param('s',$username);
    }
    $st->execute();
    $res = $st->get_result();
    $user = $res ? $res->fetch_assoc() : null;
    return [$user,$idCol,$uCol,$pCol,$aCol?:null];
}

// ---------- Kullanıcıyı belirle ----------
$currentUsername = $_SESSION['username'] ?? '';
if ($currentUsername === '') {
    header('Location: giris.php');
    exit;
}

// POST geldiyse işle
$errors = [];
$okMsg  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = trim($_POST['current_password'] ?? '');
    $new = trim($_POST['new_password'] ?? '');
    $rep = trim($_POST['new_password_confirm'] ?? '');

    if ($old === '' || $new === '' || $rep === '') {
        $errors[] = 'Tüm alanlar zorunludur.';
    }
    if ($new !== $rep) {
        $errors[] = 'Yeni şifre ve tekrarı uyuşmuyor.';
    }
    if (strlen($new) < 6) {
        $errors[] = 'Yeni şifre en az 6 karakter olmalı.';
    }

    // users veya kullanicilar’dan oku
    $fromUsers = null;
    $fromKull  = null; $kCols = [null,null,null,null];
    if (table_exists($mysqli, 'users')) {
        $fromUsers = get_user_from_users($mysqli, $currentUsername);
    }
    if (!$fromUsers && table_exists($mysqli, 'kullanicilar')) {
        [$fromKull,$idCol,$uCol,$pCol,$aCol] = get_user_from_kullanicilar($mysqli, $currentUsername);
        $kCols = [$idCol,$uCol,$pCol,$aCol];
    }

    $record = $fromUsers ?: $fromKull;

    if (!$record) {
        $errors[] = 'Kullanıcı bulunamadı.';
    } elseif ((int)$record['is_active'] === 0) {
        $errors[] = 'Hesabınız pasif.';
    } elseif (!verify_pass($old, (string)$record['password'])) {
        $errors[] = 'Mevcut şifre yanlış.';
    }

    if (!$errors) {
        $newHash = password_hash($new, PASSWORD_DEFAULT);

        // users’ı güncelle (varsa)
        if ($fromUsers) {
            $st = $mysqli->prepare("UPDATE users SET password=? WHERE id=?");
            $st->bind_param('si', $newHash, $fromUsers['id']);
            $st->execute();
        }

        // kullanicilar’ı güncelle (varsa)
        if ($fromKull && $kCols[0] && $kCols[2]) {
            [$idCol, , $pCol, ] = $kCols;
            $sql = "UPDATE kullanicilar SET $pCol=? WHERE $idCol=?";
            $st  = $mysqli->prepare($sql);
            $st->bind_param('si', $newHash, $fromKull['id']);
            $st->execute();
        }

        // Güvenlik: session yenile + mesaj
        session_regenerate_id(true);
        $okMsg = 'Şifreniz başarıyla güncellendi.';
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <title>Şifre Değiştir</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body{margin:0;background:#f5f6fb;font-family:system-ui,Segoe UI,Roboto,Arial}
    .wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
    .card{width:100%;max-width:420px;background:#fff;border-radius:16px;box-shadow:0 10px 30px rgba(20,20,43,.06);padding:22px}
    h2{margin:4px 0 12px}
    label{display:block;font-size:13px;margin:10px 0 6px;color:#374151}
    input{width:100%;height:44px;border:1px solid #e5e7eb;border-radius:10px;padding:0 12px;background:#f9fafb}
    .btn{display:inline-block;width:100%;height:44px;border-radius:10px;border:none;cursor:pointer;margin-top:14px;background:#2563eb;color:#fff;font-weight:600}
    .alert{padding:10px 12px;border-radius:10px;margin-bottom:10px;font-size:14px}
    .alert-err{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
    .alert-ok{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
    .topnav{display:flex;gap:8px;margin-bottom:10px}
    .link{display:inline-block;padding:8px 10px;border-radius:10px;background:#f3f4f6;color:#111827;text-decoration:none;font-size:14px}
  </style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="topnav">
      <a class="link" href="dashboard.php">Dashboard</a>
      <a class="link" href="logout.php">Çıkış</a>
    </div>

    <h2>Şifre Değiştir</h2>

    <?php if ($errors): ?>
      <div class="alert alert-err">
        <?php foreach($errors as $e) echo htmlspecialchars($e, ENT_QUOTES, 'UTF-8') . "<br>"; ?>
      </div>
    <?php elseif ($okMsg): ?>
      <div class="alert alert-ok"><?= htmlspecialchars($okMsg, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <label for="current_password">Mevcut şifre</label>
      <input id="current_password" name="current_password" type="password" required>

      <label for="new_password">Yeni şifre</label>
      <input id="new_password" name="new_password" type="password" required>

      <label for="new_password_confirm">Yeni şifre (tekrar)</label>
      <input id="new_password_confirm" name="new_password_confirm" type="password" required>

      <button class="btn" type="submit">Güncelle</button>
    </form>
  </div>
</div>
</body>
</html>
