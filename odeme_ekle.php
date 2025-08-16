odeme_ekle.php
<?php
// htdocs/rentacars/odeme_ekle.php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
require_once __DIR__ . "/baglan.php";

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));
$csrf=$_SESSION['csrf_token'];
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$rez_id = isset($_GET['rez_id']) && ctype_digit($_GET['rez_id']) ? (int)$_GET['rez_id'] : 0;
if (!$rez_id) die("Geçersiz rezervasyon.");
$st=$baglan->prepare("SELECT r.*, a.marka, a.model FROM rezervasyonlar r JOIN araclar a ON a.id=r.arac_id WHERE r.id=?");
$st->bind_param("i",$rez_id); $st->execute(); $rez=$st->get_result()->fetch_assoc(); $st->close();
if(!$rez) die("Rezervasyon bulunamadı.");

$err="";
if($_SERVER['REQUEST_METHOD']==='POST'){
  if (($_POST['csrf']??'')!==$csrf) $err="Güvenlik doğrulaması başarısız.";
  else{
    $tutar = (float)($_POST['tutar']??0);
    $tarih = trim($_POST['tarih']??'');
    $tip   = $_POST['tip']??'odeme';
    $acik  = trim($_POST['aciklama']??'');
    if ($tutar<=0 || $tarih==='') $err="Tutar ve tarih zorunludur.";
    elseif(!in_array($tip,['kapora','odeme','iade'],true)) $err="Geçersiz tip.";
    else{
      $ins=$baglan->prepare("INSERT INTO odemeler(rezervasyon_id,tutar,tarih,tip,aciklama) VALUES (?,?,?,?,?)");
      $ins->bind_param("idsss",$rez_id,$tutar,$tarih,$tip,$acik);
      if($ins->execute()){
        header("Location: rezervasyon_duzenle.php?id=".$rez_id."&msg=".urlencode("Ödeme kaydedildi.")); exit();
      } else { $err="Hata: ".$ins->error; }
      $ins->close();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Ödeme Ekle</title>
<style>
  body{background:#f8fafc;margin:0;font-family:system-ui}
  .wrap{max-width:720px;margin:24px auto;padding:0 16px}
  .card{background:#fff;border:1px solid #eee;border-radius:14px;padding:16px}
  .row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  input,select,textarea{padding:10px;border:1px solid #e5e7eb;border-radius:8px;width:100%}
  .btn{padding:10px 12px;border:none;border-radius:10px;cursor:pointer}
  .btn-primary{background:#2563eb;color:#fff}
  .btn-outline{background:#fff;border:1px solid #2563eb;color:#2563eb}
  .alert{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:8px;border-radius:10px;margin:10px 0}
  .muted{color:#6b7280;font-size:12px}
</style>
</head>
<body>
  <div class="wrap">
    <h2>Ödeme Ekle — #<?php echo (int)$rez['id'];?> • <?php echo h($rez['musteri_adsoyad']); ?> • <?php echo h($rez['marka'].' '.$rez['model']); ?></h2>
    <?php if($err): ?><div class="alert"><?php echo h($err); ?></div><?php endif; ?>
    <div class="card">
      <form method="post">
        <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
        <div class="row">
          <div>
            <label>Tutar (₺)</label>
            <input type="number" step="0.01" name="tutar" required autofocus>
          </div>
          <div>
            <label>Tarih</label>
            <input type="date" name="tarih" value="<?php echo date('Y-m-d'); ?>" required>
          </div>
          <div>
            <label>Tip</label>
            <select name="tip">
              <option value="odeme">Ödeme</option>
              <option value="kapora">Kapora</option>
              <option value="iade">İade</option>
            </select>
          </div>
          <div>
            <label>Açıklama</label>
            <input name="aciklama" placeholder="opsiyonel">
          </div>
        </div>
        <div style="margin-top:12px">
          <button class="btn btn-primary" type="submit">Kaydet</button>
          <a class="btn btn-outline" href="rezervasyon_duzenle.php?id=<?php echo (int)$rez_id; ?>">Geri</a>
        </div>
        <p class="muted">Not: “İade” kayıtları bakiyeden düşülür.</p>
      </form>
    </div>
  </div>
</body>
</html>
