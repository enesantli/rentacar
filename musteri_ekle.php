musteri_ekle.php
<?php
// htdocs/rentacars/musteri_ekle.php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
require_once __DIR__ . "/baglan.php";

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));
$csrf=$_SESSION['csrf_token'];

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$err="";
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (($_POST['csrf']??'') !== $csrf) { $err="Güvenlik doğrulaması başarısız."; }
  else {
    $adsoyad=trim($_POST['adsoyad']??'');
    $tel=trim($_POST['tel']??'');
    $email=trim($_POST['email']??'');
    $adres=trim($_POST['adres']??'');
    $notlar=trim($_POST['notlar']??'');

    if ($adsoyad==='') $err="Ad Soyad zorunludur.";
    else {
      $st=$baglan->prepare("INSERT INTO musteriler(adsoyad,tel,email,adres,notlar) VALUES (?,?,?,?,?)");
      $st->bind_param("sssss",$adsoyad,$tel,$email,$adres,$notlar);
      if ($st->execute()) { header("Location: musteriler.php"); exit(); }
      else $err="Hata: ".$st->error;
      $st->close();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Yeni Müşteri</title>
<link rel="stylesheet" href="style.css">
<style>
  body{background:#f8fafc;margin:0;font-family:system-ui}
  .wrap{max-width:900px;margin:24px auto;padding:0 16px}
  .btn{padding:10px 12px;border:none;border-radius:10px;cursor:pointer}
  .btn-outline{background:#fff;color:#2563eb;border:1px solid #2563eb}
  .btn-primary{background:#2563eb;color:#fff}
  .card{background:#fff;border:1px solid #eee;border-radius:14px;padding:16px;margin-top:12px}
  .form{display:grid;grid-template-columns:repeat(2,minmax(200px,1fr));gap:12px}
  .form input,.form textarea{padding:10px;border:1px solid #e5e7eb;border-radius:8px}
  .full{grid-column:1/-1}
  .alert{padding:10px;border-radius:10px;background:#fef2f2;color:#991b1b;border:1px solid #fecaca;margin:10px 0}
</style>
</head>
<body>
  <div class="wrap">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <h2>Yeni Müşteri</h2>
      <a class="btn btn-outline" href="musteriler.php">Geri</a>
    </div>

    <?php if($err): ?><div class="alert"><?php echo h($err); ?></div><?php endif; ?>

    <div class="card">
      <form method="post" class="form" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
        <div class="full">
          <label>Ad Soyad</label>
          <input name="adsoyad" required>
        </div>
        <div>
          <label>Telefon</label>
          <input name="tel">
        </div>
        <div>
          <label>Email</label>
          <input type="email" name="email">
        </div>
        <div class="full">
          <label>Adres</label>
          <input name="adres">
        </div>
        <div class="full">
          <label>Notlar</label>
          <textarea name="notlar" rows="3"></textarea>
        </div>
        <div class="full">
          <button class="btn btn-primary" type="submit">Kaydet</button>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
