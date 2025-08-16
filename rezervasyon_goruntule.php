rezervasyon_goruntule.php
<?php
/************************************************************
 * rezervasyon_goruntule.php
 * Rezervasyon detay ekranı (yazdırılabilir)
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
// Görüntüleme için herkes (login’li) yeterli, butonlar role göre gösterilebilir.
$canEdit   = in_array($_SESSION['user_role'], ['admin', 'editor']);
$canDelete = in_array($_SESSION['user_role'], ['admin']);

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

function date_diff_inclusive($start, $end){
    $a = strtotime($start);
    $b = strtotime($end);
    if ($a === false || $b === false) return null;
    $days = floor(($b - $a) / (60*60*24)) + 1; // her iki gün dahil
    return $days;
}

/* ----------------------------------------------------------
   4) ID
---------------------------------------------------------- */
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo "Geçersiz istek: 'id' parametresi zorunludur.";
    exit;
}

/* ----------------------------------------------------------
   5) Kaydı çek
   - İsterseniz arac/firma tablolarınız varsa JOIN ekleyebilirsiniz.
---------------------------------------------------------- */
try {
    $sql = "
        SELECT
            id, musteri_adi, musteri_soyadi, telefon, email,
            arac_id, firma_id,
            baslangic_tarihi, bitis_tarihi,
            durum, toplam_ucret, aciklama,
            created_at
        FROM rezervasyonlar
        WHERE id = ?
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $r = $stmt->fetch();
    if (!$r) {
        http_response_code(404);
        echo "Rezervasyon bulunamadı (ID: ".h($id).")";
        exit;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo "Sorgu hatası: " . htmlspecialchars($e->getMessage());
    exit;
}

/* ----------------------------------------------------------
   6) Hesaplamalar
---------------------------------------------------------- */
$gunSayisi = date_diff_inclusive($r['baslangic_tarihi'], $r['bitis_tarihi']);
$ucret = $r['toplam_ucret'];
$ucretText = ($ucret === null || $ucret === '') ? '—' : number_format((float)$ucret, 2, ',', '.').' ₺';

?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Rezervasyon Detayı — #<?php echo h($r['id']); ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
:root{
  --bg:#0b1220; --panel:#0f172a; --card:#101a2e; --stroke:#223152;
  --text:#e7eefb; --muted:#9db1d4; --acc:#30a46c; --warn:#f5a524; --danger:#e5484d;
  --chip:#1a2540; --input:#0f1a30;
}
*{box-sizing:border-box}
body{
  margin:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,'Helvetica Neue',Arial;
  background:linear-gradient(180deg,#0a1020 0%, #0c1426 100%); color:var(--text)
}
.container{max-width:1000px; margin:30px auto; padding:0 16px}
.header{display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px}
h1{font-size:22px; margin:0}
.toolbar{display:flex; gap:8px; flex-wrap:wrap}
.btn{appearance:none; border:none; border-radius:12px; padding:10px 14px; font-weight:700; cursor:pointer; text-decoration:none; display:inline-block}
.btn-secondary{background:#1f2a44; color:#d2def4}
.btn-primary{background:var(--acc); color:#092613}
.btn-danger{background:var(--danger); color:#fff}

.card{background:var(--card); border:1px solid var(--stroke); border-radius:16px; padding:18px; box-shadow:0 10px 30px rgba(0,0,0,.35)}
.grid{display:grid; grid-template-columns: repeat(3, 1fr); gap:12px}
@media (max-width: 900px){ .grid{grid-template-columns: repeat(2, 1fr);} }
@media (max-width: 640px){ .grid{grid-template-columns: 1fr;} }

.label{font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:#9fb4da}
.value{font-weight:600}
.badge{display:inline-block; padding:4px 8px; border-radius:999px; font-size:12px; background:#1a2540; border:1px solid var(--stroke); color:#cddaf3}
.badge.ok{background:#0d2a1c; border-color:#1d6f46; color:#9fe7c0}
.badge.wait{background:#2a220d; border-color:#6f531d; color:#f7e2b0}
.badge.cancel{background:#2a0d0d; border-color:#6f1d1d; color:#f7b0b0}

.section-title{font-size:14px; color:#b7c8e7; text-transform:uppercase; letter-spacing:.06em; margin:16px 0 8px}
.kv{display:grid; grid-template-columns: 220px 1fr; gap:10px; align-items:center}
.hr{height:1px; background:var(--stroke); margin:14px 0}

.print-hint{color:#9db1d4; font-size:12px; margin-left:8px}

/* Yazdırma */
@media print {
  body{background:#fff; color:#000}
  .container{margin:0; padding:0}
  .header .toolbar{display:none}
  .card{box-shadow:none; border:1px solid #ccc}
  .value, .label{color:#000}
}
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h1>Rezervasyon Detayı — #<?php echo h($r['id']); ?></h1>
    <div class="toolbar">
      <a class="btn btn-secondary" href="rezervasyonlar.php">← Listeye Dön</a>
      <?php if ($canEdit): ?>
      <a class="btn btn-primary" href="rezervasyon_duzenle.php?id=<?php echo (int)$r['id']; ?>">Düzenle</a>
      <?php endif; ?>
      <?php if ($canDelete): ?>
      <a class="btn btn-danger" href="rezervasyon_sil.php?id=<?php echo (int)$r['id']; ?>">Sil</a>
      <?php endif; ?>
      <button class="btn btn-secondary" onclick="window.print()">Yazdır</button>
      <span class="print-hint">Yazdırma için en iyi sonuç: Kenarsız A4, ölçek %100</span>
    </div>
  </div>

  <div class="card">
    <div class="section-title">Müşteri Bilgileri</div>
    <div class="grid">
      <div>
        <div class="label">Ad Soyad</div>
        <div class="value"><?php echo h(trim(($r['musteri_adi'] ?? '').' '.($r['musteri_soyadi'] ?? ''))); ?></div>
      </div>
      <div>
        <div class="label">Telefon</div>
        <div class="value"><?php echo h($r['telefon'] ?: '—'); ?></div>
      </div>
      <div>
        <div class="label">E-Posta</div>
        <div class="value"><?php echo h($r['email'] ?: '—'); ?></div>
      </div>
    </div>

    <div class="hr"></div>

    <div class="section-title">Rezervasyon Bilgileri</div>
    <div class="grid">
      <div>
        <div class="label">Durum</div>
        <?php
          $d = (string)($r['durum'] ?? '');
          $cls = 'badge';
          if ($d === 'onaylanmis') $cls .= ' ok';
          elseif ($d === 'beklemede') $cls .= ' wait';
          elseif ($d === 'iptal') $cls .= ' cancel';
        ?>
        <div class="value"><span class="<?php echo $cls ?>"><?php echo h($d ?: '—'); ?></span></div>
      </div>
      <div>
        <div class="label">Başlangıç</div>
        <div class="value"><?php echo h($r['baslangic_tarihi'] ?: '—'); ?></div>
      </div>
      <div>
        <div class="label">Bitiş</div>
        <div class="value"><?php echo h($r['bitis_tarihi'] ?: '—'); ?></div>
      </div>

      <div>
        <div class="label">Gün Sayısı</div>
        <div class="value"><?php echo ($gunSayisi !== null && $gunSayisi > 0) ? h($gunSayisi) : '—'; ?></div>
      </div>
      <div>
        <div class="label">Toplam Ücret</div>
        <div class="value"><?php echo $ucretText; ?></div>
      </div>
      <div>
        <div class="label">Oluşturma</div>
        <div class="value"><?php echo h($r['created_at'] ?: '—'); ?></div>
      </div>
    </div>

    <div class="hr"></div>

    <div class="section-title">Varlık Bağlantıları</div>
    <div class="grid">
      <div>
        <div class="label">Araç ID</div>
        <div class="value"><?php echo h($r['arac_id'] ?: '—'); ?></div>
      </div>
      <div>
        <div class="label">Firma ID</div>
        <div class="value"><?php echo h($r['firma_id'] ?: '—'); ?></div>
      </div>
      <div>
        <div class="label">Bağlantılar</div>
        <div class="value">
          <?php
            // Projenizde araç/firma detay sayfanız varsa link verin:
            $links = [];
            if (!empty($r['arac_id']))  $links[] = '<a class="btn btn-secondary" href="arac_goruntule.php?id='.((int)$r['arac_id']).'">Araç Detayı</a>';
            if (!empty($r['firma_id'])) $links[] = '<a class="btn btn-secondary" href="firma_goruntule.php?id='.((int)$r['firma_id']).'">Firma Detayı</a>';
            echo $links ? implode(' ', $links) : '—';
          ?>
        </div>
      </div>
    </div>

    <div class="hr"></div>

    <div class="section-title">Açıklama / Not</div>
    <div style="background:#0f1a30; border:1px solid var(--stroke); border-radius:12px; padding:12px; min-height:60px">
      <?php echo nl2br(h($r['aciklama'] ?: '—')); ?>
    </div>
  </div>
</div>
</body>
</html>
