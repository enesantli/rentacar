admin/yeni_firma.php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/roles.php';
require_min_role('editor');
require_once __DIR__ . '/../includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$uploadDir = __DIR__ . '/../uploads/logos';
$uploadUrl = '/rentacars/uploads/logos';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }

$errors=[]; $success=false;
function t($k){ return trim($_POST[$k] ?? ''); }

if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_token_validate($_POST['csrf_token'] ?? '')) $errors[]="Geçersiz güvenlik anahtarı.";
  $firma_adi=t('firma_adi'); $email=t('email'); $telefon=t('telefon'); $il=t('il'); $ilce=t('ilce');
  $vergi_no=t('vergi_no'); $tc_no=t('tc_no'); $adres=t('adres'); $durum=isset($_POST['durum'])?(int)$_POST['durum']:1;

  if($firma_adi==='') $errors[]="Firma adı zorunludur.";
  if($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]="E-posta adresi geçersiz.";
  if($telefon!=='' && !preg_match('/^[0-9()+\- ]{6,20}$/',$telefon)) $errors[]="Telefon formatı geçersiz.";
  if($vergi_no==='' && $tc_no==='') $errors[]="Vergi No veya TC Kimlik No'dan en az biri girilmelidir.";

  if($vergi_no!==''){
    $chk=$conn->prepare("SELECT id FROM firmalar WHERE vergi_no=? LIMIT 1"); $chk->bind_param('s',$vergi_no); $chk->execute();
    if($chk->get_result()->fetch_assoc()) $errors[]="Bu Vergi No ile kayıtlı firma zaten var.";
  }

  $logo_path=null;
  if(isset($_FILES['logo']) && $_FILES['logo']['error']!==UPLOAD_ERR_NO_FILE){
    if($_FILES['logo']['error']===UPLOAD_ERR_OK){
      $tmp=$_FILES['logo']['tmp_name']; $name=$_FILES['logo']['name']; $size=(int)$_FILES['logo']['size'];
      if($size>2*1024*1024){ $errors[]="Logo dosyası 2MB'den büyük olamaz."; }
      else{
        $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION)); $allowed=['jpg','jpeg','png','webp','gif'];
        if(!in_array($ext,$allowed,true)){ $errors[]="Logo dosya türü geçersiz."; }
        else{
          $safeBase=preg_replace('/[^a-zA-Z0-9-_]/','_',pathinfo($name,PATHINFO_FILENAME));
          $newName=sprintf('firma_tmp_%s_%s.%s',date('YmdHis'),$safeBase,$ext);
          $target=$uploadDir.'/'.$newName;
          if(!move_uploaded_file($tmp,$target)) $errors[]="Logo yüklenemedi."; else $logo_path=$uploadUrl.'/'.$newName;
        }
      }
    } else $errors[]="Logo yükleme hatası (kod: ".(int)$_FILES['logo']['error'].").";
  }

  if(!$errors){
    try{
      $conn->begin_transaction();
      $stmt=$conn->prepare("INSERT INTO firmalar (firma_adi,il,ilce,vergi_no,email,telefon,adres,durum,logo_path,created_at) VALUES (?,?,?,?,?,?,?,?,?,NOW())");
      $stmt->bind_param('sssssssis',$firma_adi,$il,$ilce,$vergi_no,$email,$telefon,$adres,$durum,$logo_path);
      $stmt->execute(); $newId=(int)$conn->insert_id;

      if($logo_path){
        $ext=pathinfo($logo_path,PATHINFO_EXTENSION); $safeBase=preg_replace('/[^a-zA-Z0-9-_]/','_',$firma_adi);
        $newName=sprintf('firma_%d_%s.%s',$newId,$safeBase,$ext); $old=$uploadDir.'/'.basename($logo_path); $new=$uploadDir.'/'.$newName;
        if(is_file($old) && @rename($old,$new)){ $logo_path=$uploadUrl.'/'.$newName; $up=$conn->prepare("UPDATE firmalar SET logo_path=?,updated_at=NOW() WHERE id=?"); $up->bind_param('si',$logo_path,$newId); $up->execute(); }
      }

      $conn->commit(); header("Location: /rentacars/admin/firma_listesi.php?created=1"); exit;
    } catch(Throwable $e){ $conn->rollback(); $errors[]="Kayıt sırasında hata: ".htmlspecialchars($e->getMessage()); }
  }
}
$csrf = csrf_token_generate();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8"><title>Yeni Firma Kaydı</title><meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{--bg:#f6f7fb;--card:#fff;--muted:#6b7280;--primary:#2563eb;--danger:#ef4444;--ok:#059669;--border:#e5e7eb;--shadow:0 6px 18px rgba(0,0,0,.06)}
  *{box-sizing:border-box} body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:var(--bg);margin:0;padding:20px}
  .container{max-width:900px;margin:0 auto}.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
  h1{margin:0 0 8px}.card{background:var(--card);border-radius:16px;box-shadow:var(--shadow);padding:20px}
  label{font-weight:600;display:block;margin-bottom:6px} input,textarea,select{width:100%;padding:12px;border:1px solid var(--border);border-radius:10px;font-size:14px}
  textarea{min-height:100px;resize:vertical}.row{margin-bottom:12px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
  .grid-1{display:grid;grid-template-columns:1fr;gap:16px}.actions{display:flex;gap:10px;align-items:center}
  .btn{border:0;border-radius:12px;padding:12px 16px;cursor:pointer;font-weight:700}.btn-primary{background:var(--primary);color:#fff}.btn-secondary{background:#e5e7eb}
  .btn-danger{background:var(--danger);color:#fff}.alert{padding:12px 16px;border-radius:10px;margin:8px 0;font-weight:600}
  .alert-success{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}.alert-error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
  .stepper{display:flex;gap:8px;margin:8px 0 16px}.step{flex:1;display:flex;align-items:center;gap:8px;background:#f8fafc;border:1px solid var(--border);padding:10px;border-radius:12px}
  .step.active{border-color:#93c5fd;background:#eef2ff}.step .num{width:28px;height:28px;border-radius:999px;display:flex;align-items:center;justify-content:center;background:#e5e7eb;font-weight:800}
  .step.active .num{background:#60a5fa;color:#fff}.note{font-size:12px;color:var(--muted)} .required::after{content:" *";color:#ef4444}
  .logo-preview img{max-height:64px;border-radius:8px;border:1px solid #eee;background:#fafafa}.hidden{display:none}
</style>
</head>
<body>
<div class="container">
  <?php include __DIR__ . '/_navbar.php'; ?>

  <div class="topbar">
    <div><h1>Yeni Firma Kaydı</h1><div class="note">Adım adım form ile yeni firma ekleyin.</div></div>
    <div class="actions"><a class="btn btn-secondary" href="/rentacars/admin/firma_listesi.php">← Firma Listesi</a></div>
  </div>

  <?php if($errors): ?><div class="card alert alert-error"><?php foreach($errors as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?></div><?php endif; ?>

  <div class="card">
    <div class="stepper">
      <div class="step active" data-step="1"><div class="num">1</div><div>Kullanıcı</div></div>
      <div class="step" data-step="2"><div class="num">2</div><div>Vergi / Kimlik</div></div>
      <div class="step" data-step="3"><div class="num">3</div><div>Kayıt</div></div>
    </div>

    <form id="wizardForm" method="post" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">

      <section class="step-pane" data-step="1">
        <div class="grid">
          <div class="row"><label class="required">Firma Adı</label><input type="text" name="firma_adi" required value="<?php echo htmlspecialchars($_POST['firma_adi'] ?? ''); ?>"></div>
          <div class="row"><label>E-posta</label><input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"></div>
          <div class="row"><label>Telefon</label><input type="text" name="telefon" value="<?php echo htmlspecialchars($_POST['telefon'] ?? ''); ?>"></div>
          <div class="row"><label>Durum</label><select name="durum"><option value="1" <?php echo (($_POST['durum']??'1')==='1')?'selected':''; ?>>Aktif</option><option value="0" <?php echo (($_POST['durum']??'')==='0')?'selected':''; ?>>Pasif</option></select></div>
        </div>
        <div class="grid">
          <div class="row"><label>İl</label><input type="text" name="il" value="<?php echo htmlspecialchars($_POST['il'] ?? ''); ?>"></div>
          <div class="row"><label>İlçe</label><input type="text" name="ilce" value="<?php echo htmlspecialchars($_POST['ilce'] ?? ''); ?>"></div>
        </div>
        <div class="grid-1"><div class="row"><label>Adres</label><textarea name="adres"><?php echo htmlspecialchars($_POST['adres'] ?? ''); ?></textarea></div></div>
      </section>

      <section class="step-pane hidden" data-step="2">
        <div class="grid">
          <div class="row"><label>Vergi No</label><input type="text" name="vergi_no" value="<?php echo htmlspecialchars($_POST['vergi_no'] ?? ''); ?>"></div>
          <div class="row"><label>TC Kimlik No (opsiyonel)</label><input type="text" name="tc_no" value="<?php echo htmlspecialchars($_POST['tc_no'] ?? ''); ?>"></div>
        </div>
        <div class="grid-1">
          <div class="row">
            <label>Logo (opsiyonel)</label>
            <div class="logo-preview" id="logoPreview"></div>
            <input type="file" name="logo" id="logoInput" accept=".jpg,.jpeg,.png,.gif,.webp">
            <div class="note">İzin verilen: jpg, jpeg, png, gif, webp — Maks: 2MB</div>
          </div>
        </div>
      </section>

      <section class="step-pane hidden" data-step="3">
        <div class="row"><strong>Özet</strong><div class="note">Kayda geçmeden önce bilgileri kontrol edin.</div></div>
        <div class="grid">
          <div class="row"><label>Firma Adı</label><input type="text" id="ozet_firma_adi" disabled></div>
          <div class="row"><label>E-posta</label><input type="text" id="ozet_email" disabled></div>
          <div class="row"><label>Telefon</label><input type="text" id="ozet_telefon" disabled></div>
          <div class="row"><label>Durum</label><input type="text" id="ozet_durum" disabled></div>
        </div>
        <div class="grid">
          <div class="row"><label>İl / İlçe</label><input type="text" id="ozet_il_ilce" disabled></div>
          <div class="row"><label>Vergi / TC</label><input type="text" id="ozet_vergi_tc" disabled></div>
        </div>
        <div class="grid-1"><div class="row"><label>Adres</label><textarea id="ozet_adres" disabled></textarea></div></div>
      </section>

      <div class="actions" style="margin-top:12px">
        <button type="button" class="btn btn-secondary" id="prevBtn">← Geri</button>
        <div style="flex:1"></div>
        <button type="button" class="btn btn-primary" id="nextBtn">İleri →</button>
        <button type="submit" class="btn btn-primary hidden" id="submitBtn">Kaydet</button>
      </div>
    </form>
  </div>
</div>

<script>
(function(){
  const steps=[...document.querySelectorAll('.step')], panes=[...document.querySelectorAll('.step-pane')];
  const prev=document.getElementById('prevBtn'), next=document.getElementById('nextBtn'), subm=document.getElementById('submitBtn'), form=document.getElementById('wizardForm');
  const logoInput=document.getElementById('logoInput'), logoPreview=document.getElementById('logoPreview'); let step=1; update();
  function showStep(n){step=n;update()} function update(){steps.forEach(s=>s.classList.toggle('active',parseInt(s.dataset.step,10)===step));
    panes.forEach(p=>p.classList.toggle('hidden',parseInt(p.dataset.step,10)!==step)); prev.disabled=(step===1); next.classList.toggle('hidden',step===3); subm.classList.toggle('hidden',step!==3); if(step===3) fillSummary();}
  function validate1(){const f=form.querySelector('[name="firma_adi"]'); if(!f.value.trim()){alert('Firma adı zorunludur.'); f.focus(); return false;}
    const e=form.querySelector('[name="email"]'); if(e.value && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(e.value)){alert('E-posta formatı geçersiz.'); e.focus(); return false;} return true;}
  function validate2(){const v=form.querySelector('[name="vergi_no"]'); const t=form.querySelector('[name="tc_no"]'); if(!v.value.trim()&&!t.value.trim()){alert('Vergi No veya TC Kimlik No’dan en az birini giriniz.'); v.focus(); return false;} return true;}
  prev.addEventListener('click',()=>showStep(step-1)); next.addEventListener('click',()=>{ if(step===1&&!validate1())return; if(step===2&&!validate2())return; showStep(step+1); });
  function fillSummary(){const g=n=>form.querySelector('[name="'+n+'"]')?.value||''; document.getElementById('ozet_firma_adi').value=g('firma_adi'); document.getElementById('ozet_email').value=g('email');
    document.getElementById('ozet_telefon').value=g('telefon'); document.getElementById('ozet_durum').value=g('durum')==='1'?'Aktif':'Pasif'; document.getElementById('ozet_il_ilce').value=[g('il'),g('ilce')].filter(Boolean).join(' / ');
    document.getElementById('ozet_vergi_tc').value=[g('vergi_no'),g('tc_no')].filter(Boolean).join(' | '); document.getElementById('ozet_adres').value=g('adres'); }
  if(logoInput){ logoInput.addEventListener('change',()=>{ logoPreview.innerHTML=''; const f=logoInput.files&&logoInput.files[0]; if(!f)return; const url=URL.createObjectURL(f); const img=new Image(); img.onload=()=>URL.revokeObjectURL(url); img.src=url; logoPreview.appendChild(img); });}
  steps.forEach(s=>s.addEventListener('click',()=>{const n=parseInt(s.dataset.step,10); if(n<step) showStep(n);}));
})();
</script>
</body>
</html>
