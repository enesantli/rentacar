rezervasyon_rapor_pdf.php
<?php
/************************************************************
 * rezervasyon_rapor_pdf.php
 * Filtrelenmiş rezervasyon listesini PDF (A4) olarak indirir.
 * Dompdf kullanır, UTF-8 ve Türkçe karakter desteği içerir.
 ************************************************************/

session_start();

/* ------------------ Yetki kontrolü ------------------ */
if (!isset($_SESSION['user_role'])) {
    header("Location: login.php?next=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

/* ------------------ Composer Autoload ------------------ */
$autoloadPaths = [
    __DIR__ . '/vendor/autoload.php',
    dirname(__DIR__) . '/vendor/autoload.php'
];
$autoloadLoaded = false;
foreach ($autoloadPaths as $path) {
    if (file_exists($path)) { require_once $path; $autoloadLoaded = true; break; }
}
if (!$autoloadLoaded) {
    http_response_code(500);
    echo "Dompdf autoload bulunamadı. Lütfen 'composer require dompdf/dompdf' komutunu çalıştırın.";
    exit;
}

use Dompdf\Dompdf;
use Dompdf\Options;

/* ------------------ PDO Bağlantısı ------------------ */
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

/* ------------------ Filtreler (rezervasyonlar.php ile aynı) ------------------ */
function g($k, $def=''){ return trim($_GET[$k] ?? $def); }

$q            = g('q');
$status       = g('status');
$start_date   = g('start_date');
$end_date     = g('end_date');
$arac_id      = g('arac_id');
$firma_id     = g('firma_id');

$where = [];
$params = [];

if ($q !== '') {
    $where[] = "(CONCAT(COALESCE(r.musteri_adi,''),' ',COALESCE(r.musteri_soyadi,'')) LIKE ?)";
    $params[] = "%{$q}%";
}
if ($status !== '') { $where[] = "r.durum = ?"; $params[] = $status; }
if ($start_date !== '' && $end_date !== '') {
    $where[] = "(r.baslangic_tarihi <= ? AND r.bitis_tarihi >= ?)";
    $params[] = $end_date;
    $params[] = $start_date;
} elseif ($start_date !== '') {
    $where[] = "(r.bitis_tarihi >= ?)";
    $params[] = $start_date;
} elseif ($end_date !== '') {
    $where[] = "(r.baslangic_tarihi <= ?)";
    $params[] = $end_date;
}
if ($arac_id !== '') { $where[] = "r.arac_id = ?"; $params[] = (int)$arac_id; }
if ($firma_id !== '') { $where[] = "r.firma_id = ?"; $params[] = (int)$firma_id; }

$whereSql = $where ? " WHERE " . implode(" AND ", $where) : "";

/* ------------------ Sıralama (whitelist) ------------------ */
$sortable = [
    'id'        => 'r.id',
    'baslangic' => 'r.baslangic_tarihi',
    'bitis'     => 'r.bitis_tarihi',
    'durum'     => 'r.durum',
    'tutar'     => 'r.toplam_ucret'
];
$sort = $_GET['sort'] ?? 'id';
$dir  = strtolower($_GET['dir'] ?? 'desc');
if (!isset($sortable[$sort])) $sort = 'id';
if (!in_array($dir, ['asc','desc'])) $dir = 'desc';
$orderBySql = " ORDER BY {$sortable[$sort]} " . strtoupper($dir) . " ";

/* ------------------ Veri Çekme (tam liste) ------------------ */
$sql = "
    SELECT 
        r.id, r.musteri_adi, r.musteri_soyadi,
        r.arac_id, r.firma_id,
        r.baslangic_tarihi, r.bitis_tarihi,
        r.durum, r.toplam_ucret, r.created_at
    FROM rezervasyonlar r
    {$whereSql}
    {$orderBySql}
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

/* ------------------ PDF Hazırlığı ------------------ */
$opt = new Options();
$opt->set('defaultFont', 'DejaVu Sans');          // Türkçe karakterler için
$opt->set('isRemoteEnabled', true);               // (gerekirse uzaktan font/resim)
$opt->set('isHtml5ParserEnabled', true);
$dompdf = new Dompdf($opt);

$totalCount = count($rows);
$now = date('d.m.Y H:i');

/* Filtre özetini insan okunur hale getirelim */
function labelDurum($d){
    if ($d === 'onaylanmis') return 'Onaylanmış';
    if ($d === 'beklemede')  return 'Beklemede';
    if ($d === 'iptal')      return 'İptal';
    return 'Hepsi';
}
$filtreOzet = [
    $q !== '' ? "Kelime: " . htmlspecialchars($q) : null,
    $status !== '' ? "Durum: " . labelDurum($status) : "Durum: Hepsi",
    $start_date !== '' ? "Başlangıç >= " . htmlspecialchars($start_date) : null,
    $end_date   !== '' ? "Bitiş <= " . htmlspecialchars($end_date) : null,
    $arac_id    !== '' ? "Araç ID: " . (int)$arac_id : null,
    $firma_id   !== '' ? "Firma ID: " . (int)$firma_id : null,
];
$filtreOzet = array_values(array_filter($filtreOzet));

/* ------------------ HTML İçeriği ------------------ */
ob_start();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Rezervasyon Raporu</title>
<style>
@page { margin: 24px 24px 28px 24px; size: A4 portrait; }
body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0b1220; }
.hdr{
  display:flex; justify-content:space-between; align-items:flex-start; gap:10px; margin-bottom:10px;
  border-bottom:1px solid #d9e1ef; padding-bottom:8px;
}
.h1{ font-size:18px; font-weight:700; }
.meta{ font-size:10px; color:#4a5b7a; }
.filters{ margin:8px 0 12px; padding:6px 8px; background:#f5f8ff; border:1px solid #d9e1ef; border-radius:8px; }
.filters span{ margin-right:8px; display:inline-block; padding:3px 6px; border-radius:999px; background:#e9f1ff; border:1px solid #c8d8f5; font-size:10px; color:#2a3a5a }

table { width:100%; border-collapse:collapse; }
th, td { padding:7px 6px; border-bottom:1px solid #e1e7f3; vertical-align:top; }
th { font-size:10px; text-transform:uppercase; letter-spacing:.04em; color:#445676; text-align:left; }
td { font-size:11px; color:#0b1220; }

.badge{ display:inline-block; padding:2px 6px; border-radius:999px; font-size:10px; border:1px solid #d0d8ea; background:#f3f7ff; }
.badge.ok{ background:#e8f7ef; border-color:#bfe7cf; color:#1b6a3c }
.badge.wait{ background:#fff6e6; border-color:#f2dbab; color:#7a5a12 }
.badge.cancel{ background:#ffe9e9; border-color:#f1bcbc; color:#7a1b1b }

.tfoot{ margin-top:10px; font-size:10px; color:#4a5b7a; display:flex; justify-content:space-between; }
.right{ text-align:right; }
.small{ font-size:9px; color:#54698d; }

.number{ white-space:nowrap; }
</style>
</head>
<body>
  <div class="hdr">
    <div>
      <div class="h1">Rezervasyon Raporu</div>
      <div class="meta">Oluşturma: <?= htmlspecialchars($now) ?> • Toplam: <?= (int)$totalCount ?> kayıt</div>
    </div>
    <div class="meta right">rentacars • PDF rapor</div>
  </div>

  <?php if ($filtreOzet): ?>
  <div class="filters">
    <?php foreach ($filtreOzet as $f): ?>
      <span><?= $f ?></span>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <table>
    <thead>
      <tr>
        <th style="width:46px">ID</th>
        <th>Müşteri</th>
        <th style="width:60px">Araç</th>
        <th style="width:60px">Firma</th>
        <th style="width:80px">Başlangıç</th>
        <th style="width:80px">Bitiş</th>
        <th style="width:86px">Durum</th>
        <th style="width:90px" class="right">Tutar (₺)</th>
        <th style="width:92px">Oluşturma</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="9">Kayıt bulunamadı.</td></tr>
      <?php else: ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= (int)$r['id'] ?></td>
            <td><?= htmlspecialchars(trim(($r['musteri_adi'] ?? '').' '.($r['musteri_soyadi'] ?? ''))) ?></td>
            <td><?= htmlspecialchars($r['arac_id'] ?? '') ?></td>
            <td><?= htmlspecialchars($r['firma_id'] ?? '') ?></td>
            <td><?= htmlspecialchars($r['baslangic_tarihi'] ?? '') ?></td>
            <td><?= htmlspecialchars($r['bitis_tarihi'] ?? '') ?></td>
            <td>
              <?php
                $d = (string)($r['durum'] ?? '');
                $cls = 'badge';
                if ($d === 'onaylanmis') $cls .= ' ok';
                elseif ($d === 'beklemede') $cls .= ' wait';
                elseif ($d === 'iptal') $cls .= ' cancel';
              ?>
              <span class="<?= $cls ?>"><?= htmlspecialchars($d ?: '—') ?></span>
            </td>
            <td class="right number">
              <?php
                $t = $r['toplam_ucret'];
                echo ($t === null || $t === '') ? '—' : number_format((float)$t, 2, ',', '.');
              ?>
            </td>
            <td><?= htmlspecialchars($r['created_at'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <div class="tfoot">
    <div class="small">Bu belge `rezervasyonlar` tablosundaki verilerden oluşturulmuştur.</div>
    <div class="small right">Sayfa boyutu: A4 • Yazdırma için kenar boşlukları: 24px</div>
  </div>
</body>
</html>
<?php
$html = ob_get_clean();

/* ------------------ PDF Render & İndirme ------------------ */
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Dosya adı
$filename = "rezervasyonlar_" . date('Ymd_His') . ".pdf";

// İndir (Attachment=1). Tarayıcıda görüntülemek isterseniz 0 yapın.
$dompdf->stream($filename, ['Attachment' => 1]);
exit;
