araclar_export_csv.php
<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    exit("Yetkisiz erişim.");
}
require_once "baglan.php";

/* Filtreleri al (araclar.php ile birebir) */
$marka    = isset($_GET['marka']) ? trim($_GET['marka']) : '';
$model    = isset($_GET['model']) ? trim($_GET['model']) : '';
$yil_min  = isset($_GET['yil_min']) && $_GET['yil_min'] !== '' ? (int)$_GET['yil_min'] : '';
$yil_max  = isset($_GET['yil_max']) && $_GET['yil_max'] !== '' ? (int)$_GET['yil_max'] : '';
$fiyat_min= isset($_GET['fiyat_min']) && $_GET['fiyat_min'] !== '' ? (float)$_GET['fiyat_min'] : '';
$fiyat_max= isset($_GET['fiyat_max']) && $_GET['fiyat_max'] !== '' ? (float)$_GET['fiyat_max'] : '';
$yakit    = isset($_GET['yakit']) ? trim($_GET['yakit']) : '';
$vites    = isset($_GET['vites']) ? trim($_GET['vites']) : '';

$valid_cols = ['marka','model','yil','yakit','vites','fiyat','eklenme_tarihi'];
$sort  = isset($_GET['sort']) && in_array($_GET['sort'], $valid_cols) ? $_GET['sort'] : 'eklenme_tarihi';
$dir   = isset($_GET['dir']) && in_array(strtolower($_GET['dir']), ['asc','desc']) ? strtolower($_GET['dir']) : 'desc';

/* WHERE inşası */
$where = " WHERE 1=1 ";
$params = [];
$types  = "";

if ($marka !== "")   { $where .= " AND marka LIKE ?"; $params[] = "%{$marka}%"; $types .= "s"; }
if ($model !== "")   { $where .= " AND model LIKE ?"; $params[] = "%{$model}%"; $types .= "s"; }
if ($yil_min !== "") { $where .= " AND yil >= ?";     $params[] = $yil_min;      $types .= "i"; }
if ($yil_max !== "") { $where .= " AND yil <= ?";     $params[] = $yil_max;      $types .= "i"; }
if ($fiyat_min !== "") { $where .= " AND fiyat >= ?"; $params[] = $fiyat_min;    $types .= "d"; }
if ($fiyat_max !== "") { $where .= " AND fiyat <= ?"; $params[] = $fiyat_max;    $types .= "d"; }
if ($yakit !== "")   { $where .= " AND yakit = ?";    $params[] = $yakit;        $types .= "s"; }
if ($vites !== "")   { $where .= " AND vites = ?";    $params[] = $vites;        $types .= "s"; }

$sql = "SELECT marka, model, yil, yakit, vites, fiyat, eklenme_tarihi
        FROM araclar " . $where . " ORDER BY {$sort} {$dir}";

$stmt = $baglan->prepare($sql);
if ($types !== "") { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$res = $stmt->get_result();

/* CSV başlıkları */
$filename = "araclar_" . date("Ymd_His") . ".csv";
header('Content-Type: text/csv; charset=UTF-8');
header("Content-Disposition: attachment; filename=\"$filename\"");

/* UTF-8 BOM (Excel için Türkçe uyumuna yardım eder) */
echo "\xEF\xBB\xBF";

/* Başlık satırı */
$headers = ['Marka','Model','Yıl','Yakıt','Vites','Fiyat (TRY/gün)','Eklenme Tarihi'];
$out = fopen('php://output', 'w');
fputcsv($out, $headers, ';');

/* Satırlar */
while($row = $res->fetch_assoc()){
    $line = [
        $row['marka'],
        $row['model'],
        (string)$row['yil'],
        $row['yakit'],
        $row['vites'],
        number_format((float)$row['fiyat'], 2, ',', ''), // 1234,50
        $row['eklenme_tarihi']
    ];
    fputcsv($out, $line, ';');
}
fclose($out);
$stmt->close();
exit;
