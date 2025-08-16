rezervasyon_ekle.php
<?php
/************************************************************
 * rezervasyon_ekle.php  (GÜNCEL SÜRÜM)
 * Yeni rezervasyon ekleme + CSRF + doğrulama + tarih çakışma
 * + Araç/Firma için canlı arama (AJAX) entegrasyonu
 * Yazar: Entegre Admin Paneli — rentacars
 ************************************************************/

session_start();

/* ----------------------------------------------------------
   1) Yetki kontrolü
---------------------------------------------------------- */
if (!isset($_SESSION['user_role'])) {
    header("Location: login.php?next=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}
$canCreate = in_array($_SESSION['user_role'], ['admin','editor']);
if (!$canCreate) {
    http_response_code(403);
    echo "Bu işlemi gerçekleştirmek için yetkiniz yok.";
    exit;
}

/* ----------------------------------------------------------
   2) Veritabanı bağlantısı (PDO)
---------------------------------------------------------- */
$dbHost = "127.0.0.1";
$dbName = "rentacars";
$dbUser = "root";
$dbPass = "";
$dbCharset = "utf8mb4";

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (Throwable $e) {
    http_response_code(500);
    echo "Veritabanı bağlantı hatası: " . htmlspecialchars($e->getMessage());
    exit;
}

/* ----------------------------------------------------------
   3) Yardımcılar
---------------------------------------------------------- */
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function verify_csrf_token($tokenFromRequest): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$tokenFromRequest);
}

$errors = [];
$old    = [
    'musteri_adi'      => '',
    'musteri_soyadi'   => '',
    'telefon'          => '',
    'email'            => '',
    'arac_id'          => '',
    'firma_id'         => '',
    'baslangic_tarihi' => '',
    'bitis_tarihi'     => '',
    'durum'            => 'beklemede',
    'toplam_ucret'     => '',
    'aciklama'         => '',
];

/* ----------------------------------------------------------
   4) POST geldiyse işle
---------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $errors[] = "Güvenlik anahtarı doğrulanamadı (CSRF). Lütfen formu yeniden gönderin.";
    }

    // Alanları al
    $old['musteri_adi']      = trim($_POST['musteri_adi'] ?? '');
    $old['musteri_soyadi']   = trim($_POST['musteri_soyadi'] ?? '');
    $old['telefon']          = trim($_POST['telefon'] ?? '');
    $old['email']            = trim($_POST['email'] ?? '');
    $old['arac_id']          = trim($_POST['arac_id'] ?? '');
    $old['firma_id']         = trim($_POST['firma_id'] ?? '');
    $old['baslangic_tarihi'] = trim($_POST['baslangic_tarihi'] ?? '');
    $old['bitis_tarihi']     = trim($_POST['bitis_tarihi'] ?? '');
    $old['durum']            = trim($_POST['durum'] ?? 'beklemede');
    $old['toplam_ucret']     = trim($_POST['toplam_ucret'] ?? '');
    $old['aciklama']         = trim($_POST['aciklama'] ?? '');

    // Zorunlu alanlar
    if ($old['musteri_adi'] === '')    $errors[] = "Müşteri adı zorunludur.";
    if ($old['musteri_soyadi'] === '') $errors[] = "Müşteri soyadı zorunludur.";
    if ($old['arac_id'] === '' || !ctype_digit($old['arac_id'])) $errors[] = "Geçerli bir Araç seçiniz (canlı aramadan).";
    if ($old['firma_id'] !== '' && !ctype_digit($old['firma_id'])) $errors[] = "Firma ID sayısal olmalıdır.";
    if ($old['baslangic_tarihi'] === '') $errors[] = "Başlangıç tarihi zorunludur.";
    if ($old['bitis_tarihi'] === '')     $errors[] = "Bitiş tarihi zorunludur.";

    // Tarih kontrolü
    if ($old['baslangic_tarihi'] !== '' && $old['bitis_tarihi'] !== '') {
        if (strtotime($old['baslangic_tarihi']) === false || strtotime($old['bitis_tarihi']) === false) {
            $errors[] = "Tarih formatı hatalı.";
        } elseif ($old['bitis_tarihi'] < $old['baslangic_tarihi']) {
            $errors[] = "Bitiş tarihi başlangıç tarihinden önce olamaz.";
        }
    }

    // Ücret kontrol
    if ($old['toplam_ucret'] !== '') {
        $normalized = str_replace(['.', ' '], ['', ''], $old['toplam_ucret']);
        $normalized = str_replace(',', '.', $normalized);
        if (!is_numeric($normalized)) {
            $errors[] = "Toplam ücret sayısal olmalıdır.";
        } else {
            $old['toplam_ucret'] = $normalized;
        }
    } else {
        $old['toplam_ucret'] = null;
    }

    // Tarih çakışma kontrolü: aynı arac_id için kesişen rezervasyon var mı?
    if (!$errors) {
        try {
            $sqlChk = "
                SELECT COUNT(*) FROM rezervasyonlar
                WHERE arac_id = ?
                  AND durum <> 'iptal'
                  AND (baslangic_tarihi <= ? AND bitis_tarihi >= ?)
            ";
            $stmt = $pdo->prepare($sqlChk);
            $stmt->execute([
                (int)$old['arac_id'],
                $old['bitis_tarihi'],
                $old['baslangic_tarihi']
            ]);
            $hasOverlap = (int)$stmt->fetchColumn() > 0;
            if ($hasOverlap) {
                $errors[] = "Seçilen tarih aralığında bu araç için başka bir rezervasyon mevcut.";
            }
        } catch (Throwable $e) {
            $errors[] = "Tarih çakışma kontrolünde hata: " . $e->getMessage();
        }
    }

    // Ekle
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $ins = $pdo->prepare("
                INSERT INTO rezervasyonlar
                (musteri_adi, musteri_soyadi, telefon, email, arac_id, firma_id,
                 baslangic_tarihi, bitis_tarihi, durum, toplam_ucret, aciklama, created_at)
                VALUES
                (:madi, :msoy, :tel, :mail, :arac, :firma,
                 :bsl, :bts, :durum, :ucret, :aciklama, NOW())
            ");
            $ins->bindValue(':madi',  $old['musteri_adi']);
            $ins->bindValue(':msoy',  $old['musteri_soyadi']);
            $ins->bindValue(':tel',   $old['telefon']);
            $ins->bindValue(':mail',  $old['email']);
            $ins->bindValue(':arac',  (int)$old['arac_id'], PDO::PARAM_INT);
            $ins->bindValue(':firma', ($old['firma_id'] === '' ? null : (int)$old['firma_id']), $old['firma_id'] === '' ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $ins->bindValue(':bsl',   $old['baslangic_tarihi']);
            $ins->bindValue(':bts',   $old['bitis_tarihi']);
            $ins->bindValue(':durum', $old['durum']);
            if ($old['toplam_ucret'] === null) {
                $ins->bindValue(':ucret', null, PDO::PARAM_NULL);
            } else {
                $ins->bindValue(':ucret', (float)$old['toplam_ucret']);
            }
            $ins->bindValue(':aciklama', $old['aciklama']);
            $ins->execute();

            $newId = (int)$pdo->lastInsertId();
            $pdo->commit();

            header("Location: rezervasyonlar.php?msg=eklendi&id=".$newId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = "Kayıt sırasında hata oluştu: " . $e->getMessage();
        }
    }
}

$csrf = generate_csrf_token();

?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Yeni Rezervasyon Ekle</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
:root{
    --bg:#0b1220; --panel:#0f172a; --card:#101a2e; --stroke:#223152;
    --text:#e7eefb; --muted:#9db1d4; --acc:#30a46c; --warn:#f5a524; --danger:#e5484d;
    --chip:#1a2540; --input:#0f1a30; --focus:#3b82f6;
}
*{box-sizing:border-box}
body{margin:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,'Helvetica Neue',Arial;
     background:linear-gradient(180deg,#0a1020 0%, #0c1426 100%); color:var(--text)}
.container{max-width:960px; margin:30px auto; padding:0 16px}
.header{display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px}
h1{font-size:22px; margin:0}
.card{background:var(--card); border:1px solid var(--stroke); border-radius:16px; padding:16px; box-shadow:0 10px 30px rgba(0,0,0,.35)}
.grid{display:grid; grid-template-columns: repeat(2, 1fr); gap:12px}
@media (max-width: 720px){ .grid{grid-template-columns: 1fr;} }

.label{font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:#9fb4da}
.input, textarea, select{
    width:100%; min-height:44px; border-radius:10px; border:1px solid var(--stroke);
    background:var(--input); color:var(--text); padding:10px; outline:none; resize:vertical;
}
.input:focus, textarea:focus, select:focus{ border-color: var(--focus); box-shadow:0 0 0 3px rgba(59,130,246,.25); }
textarea{min-height:90px}
.btn{appearance:none; border:none; border-radius:12px; padding:12px 16px; font-weight:700; cursor:pointer}
.btn-primary{background:var(--acc); color:#092613}
.btn-secondary{background:#1f2a44; color:#d2def4}
.btn-danger{background:var(--danger); color:#fff}
.help{color:var(--muted); font-size:12px}
.flash-error{background:#2a0d0d; border:1px solid #6f1d1d; color:#f7c0c0; padding:12px; border-radius:12px; margin:12px 0}
.toolbar{display:flex; gap:8px; flex-wrap:wrap}

/* Canlı arama dropdown */
.searchbox{position:relative}
.results{
  position:absolute; left:0; right:0; top:100%; z-index:20;
  background:#0f1a30; border:1px solid var(--stroke); border-radius:10px;
  margin-top:6px; max-height:220px; overflow:auto; display:none;
}
.results.show{display:block}
.item{padding:10px; cursor:pointer; border-bottom:1px solid #1a2846}
.item:hover{background:#162447}
.item .title{font-weight:700}
.item .meta{font-size:12px; color:#9db1d4}
.selected-pill{margin-top:6px; display:inline-flex; gap:8px; align-items:center; padding:6px 10px; border-radius:999px; background:#10213d; border:1px solid #2b3f6a; font-size:12px; color:#cddaf3}
.selected-pill .x{cursor:pointer; font-weight:700}
.sr-help{font-size:12px; color:#9db1d4; margin-top:6px}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Yeni Rezervasyon</h1>
        <div class="toolbar">
            <a class="btn btn-secondary" href="rezervasyonlar.php">← Listeye Dön</a>
            <a class="btn btn-secondary" href="dashboard.php">Dashboard</a>
        </div>
    </div>

    <?php if ($errors): ?>
        <div class="card flash-error">
            <strong>Form hataları:</strong>
            <ul>
                <?php foreach ($errors as $e): ?>
                    <li><?php echo h($e); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="card" action="rezervasyon_ekle.php" autocomplete="off" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">

        <div class="grid">
            <div>
                <div class="label">Müşteri Adı *</div>
                <input class="input" type="text" name="musteri_adi" value="<?php echo h($old['musteri_adi']); ?>" required>
            </div>
            <div>
                <div class="label">Müşteri Soyadı *</div>
                <input class="input" type="text" name="musteri_soyadi" value="<?php echo h($old['musteri_soyadi']); ?>" required>
            </div>

            <div>
                <div class="label">Telefon</div>
                <input class="input" type="text" name="telefon" placeholder="+90..." value="<?php echo h($old['telefon']); ?>">
            </div>
            <div>
                <div class="label">E-posta</div>
                <input class="input" type="email" name="email" placeholder="musteri@ornek.com" value="<?php echo h($old['email']); ?>">
            </div>

            <!-- ARAÇ: CANLI ARAMA -->
            <div>
                <div class="label">Araç Seç *</div>
                <div class="searchbox" data-api="api_arac_ara.php">
                    <input class="input js-search" type="text" placeholder="Marka / Model / Plaka ile ara..." value="">
                    <input type="hidden" name="arac_id" class="js-target-id" value="<?php echo h($old['arac_id']); ?>">
                    <div class="selected-pill js-selected" style="<?php echo $old['arac_id'] ? '' : 'display:none' ?>">
                        <span class="t js-selected-text"><?php echo $old['arac_id'] ? ('Seçildi: #'.h($old['arac_id'])) : '' ?></span>
                        <span class="x js-clear" title="Kaldır">×</span>
                    </div>
                    <div class="results js-results"></div>
                </div>
                <div class="sr-help">Yazmaya başla; sonuçlardan seçtiğinde ID otomatik dolar.</div>
            </div>

            <!-- FİRMA: CANLI ARAMA (opsiyonel) -->
            <div>
                <div class="label">Firma (opsiyonel)</div>
                <div class="searchbox" data-api="api_firma_ara.php">
                    <input class="input js-search" type="text" placeholder="Firma adı / il / ilçe ile ara..." value="">
                    <input type="hidden" name="firma_id" class="js-target-id" value="<?php echo h($old['firma_id']); ?>">
                    <div class="selected-pill js-selected" style="<?php echo $old['firma_id'] ? '' : 'display:none' ?>">
                        <span class="t js-selected-text"><?php echo $old['firma_id'] ? ('Seçildi: #'.h($old['firma_id'])) : '' ?></span>
                        <span class="x js-clear" title="Kaldır">×</span>
                    </div>
                    <div class="results js-results"></div>
                </div>
            </div>

            <div>
                <div class="label">Başlangıç Tarihi *</div>
                <input class="input" type="date" name="baslangic_tarihi" value="<?php echo h($old['baslangic_tarihi']); ?>" required>
            </div>
            <div>
                <div class="label">Bitiş Tarihi *</div>
                <input class="input" type="date" name="bitis_tarihi" value="<?php echo h($old['bitis_tarihi']); ?>" required>
            </div>

            <div>
                <div class="label">Durum</div>
                <select name="durum">
                    <?php
                    $statusOpts = ['beklemede'=>'Beklemede', 'onaylanmis'=>'Onaylanmış', 'iptal'=>'İptal'];
                    foreach ($statusOpts as $k=>$v){
                        $sel = ($k===$old['durum']) ? 'selected' : '';
                        echo "<option value=\"".h($k)."\" {$sel}>".h($v)."</option>";
                    }
                    ?>
                </select>
                <div class="help">Onaylanmış kayıtlar doluluğa dahil edilir. İptal kayıtlar dahil edilmez.</div>
            </div>
            <div>
                <div class="label">Toplam Ücret (₺)</div>
                <input class="input" type="text" name="toplam_ucret" placeholder="Örn: 2.500,00" value="<?php echo h($old['toplam_ucret']); ?>">
                <div class="help">Boş bırakılabilir. Gerekirse daha sonra düzenleyebilirsiniz.</div>
            </div>

            <div style="grid-column:1/-1">
                <div class="label">Açıklama / Not</div>
                <textarea name="aciklama" placeholder="Örn: Çocuk koltuğu, ekstra sürücü vb."><?php echo h($old['aciklama']); ?></textarea>
            </div>
        </div>

        <div style="display:flex; gap:8px; margin-top:12px; flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">Kaydet</button>
            <a class="btn btn-secondary" href="rezervasyonlar.php">Vazgeç</a>
        </div>
        <div class="help" style="margin-top:8px">
            * işaretli alanlar zorunludur. Araç/firma seçimini canlı arama kutusundan yapın.
        </div>
    </form>
</div>

<script>
// Basit canlı arama modülü (kütüphanesiz)
(function(){
  function sel(el, s){ return el.querySelector(s); }
  function createItem(hit){
    const div = document.createElement('div');
    div.className = 'item';
    const title = document.createElement('div');
    title.className = 'title';
    title.textContent = hit.title || '';
    const meta = document.createElement('div');
    meta.className = 'meta';
    meta.textContent = hit.meta || '';
    div.appendChild(title); div.appendChild(meta);
    div.dataset.id = hit.id;
    div.dataset.label = hit.label || hit.title || ('#'+hit.id);
    return div;
  }
  function debounce(fn, ms){
    let t; return function(...args){ clearTimeout(t); t=setTimeout(()=>fn.apply(this,args), ms); }
  }

  document.querySelectorAll('.searchbox').forEach(box=>{
    const api = box.getAttribute('data-api');
    const input = sel(box, '.js-search');
    const targetId = sel(box, '.js-target-id');
    const results = sel(box, '.js-results');
    const pill = sel(box, '.js-selected');
    const pillText = sel(box, '.js-selected-text');
    const pillClear = sel(box, '.js-clear');

    function clearSelection(){
      targetId.value = '';
      if (pill) pill.style.display = 'none';
      if (pillText) pillText.textContent = '';
      input.value = '';
    }
    pillClear && pillClear.addEventListener('click', clearSelection);

    function show(items){
      results.innerHTML = '';
      if (!items || !items.length){ results.classList.remove('show'); return; }
      items.forEach(hit=>{
        const el = createItem(hit);
        el.addEventListener('click', ()=>{
          targetId.value = String(hit.id);
          if (pill) pill.style.display = 'inline-flex';
          if (pillText) pillText.textContent = 'Seçildi: ' + (hit.label || ('#'+hit.id));
          results.classList.remove('show');
          input.value = (hit.label || hit.title || '');
        });
        results.appendChild(el);
      });
      results.classList.add('show');
    }

    const doSearch = debounce(async ()=>{
      const q = input.value.trim();
      if (q.length < 2){ results.classList.remove('show'); return; }
      try{
        const url = api + '?q=' + encodeURIComponent(q) + '&limit=10';
        const r = await fetch(url, {headers:{'X-Requested-With':'fetch'}});
        if (!r.ok) throw new Error('HTTP '+r.status);
        const data = await r.json();
        show(data.items || []);
      }catch(e){
        console.error('Arama hatası:', e);
      }
    }, 250);

    input.addEventListener('input', doSearch);
    input.addEventListener('focus', ()=>{ if(results.children.length) results.classList.add('show'); });
    document.addEventListener('click', (ev)=>{
      if (!box.contains(ev.target)) results.classList.remove('show');
    });
  });
})();
</script>
</body>
</html>
