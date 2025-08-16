admin/firma_duzenle.php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/roles.php';
require_min_role('editor');
require_once __DIR__ . '/../includes/csrf.php';

function input($key,$default=''){ return trim($_POST[$key] ?? $_GET[$key] ?? $default); }

$uploadDir = __DIR__ . '/../uploads/logos';
$uploadUrl = '/rentacars/uploads/logos';
if (!is_dir($uploadDir)) @mkdir($uploadDir,0777,true);

$firma_id = (int) input('id',0);
if($firma_id<=0){ http_response_code(400); echo "Geçersiz firma ID."; exit; }

$stmt=$conn->prepare("SELECT id,firma_adi,il,ilce,vergi_no,email,telefon,adres,durum,logo_path FROM firmalar WHERE id=?");
$stmt->bind_param('i',$firma_id); $stmt->execute(); $firma=$stmt->get_result()->fetch_assoc();
if(!$firma){ http_response_code(404); echo "Firma bulunamadı."; exit; }

$errors=[]; $success=false;

if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_token_validate($_POST['csrf_token'] ?? '')) $errors[]="Geçersiz güvenlik anahtarı.";
  $firma_adi=trim($_POST['firma_adi']??''); $il=trim($_POST['il']??''); $ilce=trim($_POST['ilce']??'');
  $vergi_no=trim($_POST['vergi_no']??''); $email=trim($_POST['email']??''); $telefon=trim($_POST['telefon']??'');
  $adres=trim($_POST['adres']??''); $durum=isset($_POST['durum'])?(int)$_POST['durum']:1;
  if($firma_adi==='') $errors[]="Firma adı zorunludur."; if($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]="E-posta adresi geçersiz.";

  $logo_path=$firma['logo_path'];
  if(isset($_FILES['logo']) && $_FILES['logo']['error']!==UPLOAD_ERR_NO_FILE){
    if($_FILES['logo']['error']===UPLOAD_ERR_OK){
      $tmp=$_FILES['logo']['tmp_name']; $name=$_FILES['logo']['name']; $size=(int)$_FILES['logo']['size'];
      if($size>2*1024*1024){ $errors[]="Logo dosyası 2MB'den büyük olamaz."; }
      else{
        $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION)); $allowed=['jpg','jpeg','png','webp','gif'];
        if(!in_array($ext,$allowed,true)){ $errors[]="Logo dosya türü geçersiz."; }
        else{
          $safeBase=preg_replace('/[^a-zA-Z0-9-_]/','_',pathinfo($name,PATHINFO_FILENAME));
          $newName=sprintf('firma_%d_%s.%s',$firma_id,$safeBase,$ext); $target=$uploadDir.'/'.$newName;
          if(!move_uploaded_file($tmp,$target)) $errors[]="Logo yüklenemedi."; else $logo_path=$uploadUrl.'/'.$newName;
        }
      }
    } else $errors[]="Logo yükleme hatası (kod: ".(int)$_FILES['logo']['error'].").";
  }

  if(!$errors){
    $u=$conn->prepare("UPDATE firmalar SET firma_adi=?,il=?,ilce=?,vergi_no=?,email=?,telefon=?,adres=?,durum=?,logo_path=?,updated_at=NOW() WHERE id=?");
    $u->bind_param('sssssssssi',$firma_adi,$il,$ilce,$vergi_no,$email,$telefon,$adres,$durum,$logo_path,$firma_id);
    $u->execute(); $success=true;

    $stmt=$conn->prepare("SELECT id,firma_adi,il,ilce,vergi_no,email,telefon,adres,durum,logo_path FROM firmalar WHERE id=?");
    $stmt->bind_param('i',$firma_id); $stmt->execute(); $firma=$stmt->get_result()->fetch_assoc();
  }
}
$csrf = csrf_token_generate();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8"><title>Firma Düzenle</title><meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:#f6f7fb;margin:0;padding:20px}
  .container{max-width:960px;margin:0 auto}.card{background:#fff;border-radius:16px;box-shadow:0 6px 18px rgba(0,0,0,.06);padding:24px}
  h1{margin:0 0 16px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.grid-1{display:grid;grid-template-columns:1fr;gap:16px}
  label{font-weight:600;margin-bottom:6px;display:block} input,textarea,select{width:100%;padding:12px;border:1px solid #e5e7eb;border-radius:10px}
  textarea{min-height:100px;resize:vertical}.row{margin-bottom:12px}.actions{display:flex;gap:12px;margin-top:12px;align-items:center}
  .btn{border:0;border-radius:12px;padding:12px 16px;cursor:pointer;font-weight:700}.btn-primary{background:#2563eb;color:#fff}.btn-secondary{background:#e5e7eb}
  .alert{padding:12px 16px;border-radius:10px;margin:8px 0;font-weight:600}.alert-success{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
  .alert-error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}.logo-preview{display:flex;align-items:center;gap:12px}
  img.logo{max-height:64px;border-radius:8px;border:1px solid #eee;background:#fafafa}.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
  .link{color:#2563eb;text-decoration:none;font-weight:600}.required::after{content:" *";color:#ef4444}
</style>
</head>
<body>
<div class="container">
  <?php include __DIR__ . '/_navbar.php'; ?>

  <div class="topbar">
    <h1>Firma Düzenle</h1>
    <a class="link" href="/rentacars/admin/firma_listesi.php">← Firma Listesi</a>
  </div>

  <div class="card">
    <?php if($success): ?><div class="alert alert-success">Firma bilgileri güncellendi.</div><?php endif; ?>
    <?php if($errors): ?><div class="alert alert-error"><?php foreach($errors as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
      <div class="grid">
        <div class="row"><label class="required">Firma Adı</label><input type="text" name="firma_adi" value="<?php echo htmlspecialchars($firma['firma_adi']??''); ?>" required></div>
        <div class="row"><label>Vergi No</label><input type="text" name="vergi_no" value="<?php echo htmlspecialchars($firma['vergi_no']??''); ?>"></div>
        <div class="row"><label>İl</label><input type="text" name="il" value="<?php echo htmlspecialchars($firma['il']??''); ?>"></div>
        <div class="row"><label>İlçe</label><input type="text" name="ilce" value="<?php echo htmlspecialchars($firma['ilce']??''); ?>"></div>
        <div class="row"><label>E-posta</label><input type="email" name="email" value="<?php echo htmlspecialchars($firma['email']??''); ?>"></div>
        <div class="row"><label>Telefon</label><input type="text" name="telefon" value="<?php echo htmlspecialchars($firma['telefon']??''); ?>"></div>
      </div>

      <div class="grid-1">
        <div class="row"><label>Adres</label><textarea name="adres"><?php echo htmlspecialchars($firma['adres']??''); ?></textarea></div>
        <div class="row"><label>Durum</label><select name="durum"><option value="1" <?php echo ((int)$firma['durum']===1?'selected':''); ?>>Aktif</option><option value="0" <?php echo ((int)$firma['durum']===0?'selected':''); ?>>Pasif</option></select></div>
        <div class="row">
          <label>Logo (opsiyonel)</label>
          <div class="logo-preview"><?php if(!empty($firma['logo_path'])): ?><img class="logo" src="<?php echo htmlspecialchars($firma['logo_path']); ?>" alt="Logo"><?php else: ?><span>Yüklü logo yok</span><?php endif; ?></div>
          <input type="file" name="logo" accept=".jpg,.jpeg,.png,.gif,.webp"><small>İzin verilen: jpg, jpeg, png, gif, webp — Maks: 2MB</small>
        </div>
      </div>

      <div class="actions">
        <button class="btn btn-primary" type="submit">Kaydet</button>
        <a class="btn btn-secondary" href="/rentacars/admin/firma_listesi.php">İptal</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>
