dashboard_data.php
<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Yetkisiz erişim']);
    exit();
}
require_once "baglan.php";

/* --- Parametreler --- */
$from = $_GET['from'] ?? '';
$to   = $_GET['to']   ?? '';
$yakit= $_GET['yakit'] ?? '';
$vites= $_GET['vites'] ?? '';

/* Tarih doğrulama ve varsayılan son 30 gün */
function parse_date($s){
    if (!$s) return null;
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s ? $s : null;
}
$to = parse_date($to);
$from = parse_date($from);

if (!$to)   $to = date('Y-m-d');
if (!$from){
    $tmp = new DateTime($to);
    $tmp->modify('-29 days');
    $from = $tmp->format('Y-m-d');
}

/* WHERE inşası */
$where = " WHERE DATE(eklenme_tarihi) BETWEEN ? AND ? ";
$params = [$from, $to];
$types  = "ss";

if ($yakit !== '') {
    $where .= " AND yakit = ? ";
    $params[] = $yakit; $types .= "s";
}
if ($vites !== '') {
    $where .= " AND vites = ? ";
    $params[] = $vites; $types .= "s";
}

/* --- KPI'lar --- */
// Toplam araç (filtre bağımsız - tüm envanter)
$kpi_total = 0;
$res = $baglan->query("SELECT COUNT(*) AS c FROM araclar");
if ($res) { $kpi_total = (int)$res->fetch_assoc()['c']; }

// Ortalama fiyat (filtreli)
$stmt = $baglan->prepare("SELECT AVG(fiyat) AS avgp FROM araclar $where");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$avgp = (float) ($stmt->get_result()->fetch_assoc()['avgp'] ?? 0);
$stmt->close();

// Aralıkta eklenen adet
$stmt = $baglan->prepare("SELECT COUNT(*) AS c FROM araclar $where");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$added = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
$stmt->close();

// Son güncelleme (tüm tablo)
$res = $baglan->query("SELECT MAX(eklenme_tarihi) AS lastu FROM araclar");
$lastu = ($res && $row=$res->fetch_assoc()) ? $row['lastu'] : null;

/* --- Zaman serisi: Günlük eklenen --- */
$stmt = $baglan->prepare("
    SELECT DATE(eklenme_tarihi) d, COUNT(*) c
    FROM araclar
    $where
    GROUP BY DATE(eklenme_tarihi)
    ORDER BY d ASC
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$r = $stmt->get_result();
$labels_added = []; $values_added = [];
// Aralıktaki tüm günleri sıfırlarla dolduralım (gün kaçırma olmasın)
$period = new DatePeriod(new DateTime($from), new DateInterval('P1D'), (new DateTime($to))->modify('+1 day'));
$map = [];
while($row = $r->fetch_assoc()){ $map[$row['d']] = (int)$row['c']; }
foreach ($period as $d) {
    $key = $d->format('Y-m-d');
    $labels_added[] = $key;
    $values_added[] = $map[$key] ?? 0;
}
$stmt->close();

/* --- Yakıt dağılımı --- */
$stmt = $baglan->prepare("
    SELECT yakit, COUNT(*) c
    FROM araclar
    $where
    GROUP BY yakit
    ORDER BY c DESC
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$r = $stmt->get_result();
$fuel_labels = []; $fuel_values = [];
while($row = $r->fetch_assoc()){ $fuel_labels[] = $row['yakit'] ?: 'Bilinmiyor'; $fuel_values[] = (int)$row['c']; }
$stmt->close();

/* --- Vites dağılımı --- */
$stmt = $baglan->prepare("
    SELECT vites, COUNT(*) c
    FROM araclar
    $where
    GROUP BY vites
    ORDER BY c DESC
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$r = $stmt->get_result();
$trans_labels = []; $trans_values = [];
while($row = $r->fetch_assoc()){ $trans_labels[] = $row['vites'] ?: 'Bilinmiyor'; $trans_values[] = (int)$row['c']; }
$stmt->close();

/* --- Markaya göre ortalama fiyat (Top 10) --- */
$stmt = $baglan->prepare("
    SELECT marka, AVG(fiyat) avgp, COUNT(*) n
    FROM araclar
    $where
    GROUP BY marka
    HAVING n >= 1
    ORDER BY n DESC, avgp DESC
    LIMIT 10
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$r = $stmt->get_result();
$brand_labels = []; $brand_values = [];
while($row = $r->fetch_assoc()){
    $brand_labels[] = $row['marka'] ?: 'Diğer';
    $brand_values[] = (float)$row['avgp'];
}
$stmt->close();

/* --- Model yılı dağılımı --- */
$stmt = $baglan->prepare("
    SELECT yil, COUNT(*) c
    FROM araclar
    $where
    GROUP BY yil
    ORDER BY yil ASC
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$r = $stmt->get_result();
$year_labels = []; $year_values = [];
while($row = $r->fetch_assoc()){
    $year_labels[] = (string)$row['yil'];
    $year_values[] = (int)$row['c'];
}
$stmt->close();

/* --- Çıktı --- */
echo json_encode([
    'kpis' => [
        'total_vehicles' => $kpi_total,
        'avg_price'      => round($avgp, 2),
        'added_in_range' => $added,
        'last_update'    => $lastu ?: '—'
    ],
    'series_added' => [
        'labels' => $labels_added,
        'values' => $values_added
    ],
    'fuel' => [
        'labels' => $fuel_labels,
        'values' => $fuel_values
    ],
    'trans' => [
        'labels' => $trans_labels,
        'values' => $trans_values
    ],
    'brand_avg' => [
        'labels' => $brand_labels,
        'values' => $brand_values
    ],
    'years' => [
        'labels' => $year_labels,
        'values' => $year_values
    ]
], JSON_UNESCAPED_UNICODE);
