rezervasyon_rapor_csv.php
<?php
/************************************************************
 * rezervasyon_rapor_csv.php
 * Filtrelenmiş rezervasyon listesini CSV olarak indirir.
 * Yazar: Entegre Admin Paneli — rentacars
 ************************************************************/

session_start();

/* ----------------------------------------------------------
   1) Yetki kontrolü (listeyi görebilen herkes indirebilir)
---------------------------------------------------------- */
if (!isset($_SESSION['user_role'])) {
    header("Location: login.php?next=" . urlencode($_SERVER['REQUEST_URI']));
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
   3) Filtreleri al (rezervasyonlar.php ile aynı mantık)
---------------------------------------------------------- */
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
if ($status !== '') {
    $where[] = "r.durum = ?";
    $params[] = $status;
}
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
if ($arac_id !== '') {
    $where[] = "r.arac_id = ?";
    $params[] = (int)$arac_id;
}
if ($firma_id !== '') {
    $where[] = "r.firma_id = ?";
    $params[] = (int)$firma_id;
}

$whereSql = $where ? " WHERE " . implode(" AND ", $where) : "";

/* ----------------------------------------------------------
   4) Sıralama (whitelist)
---------------------------------------------------------- */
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

/* ----------------------------------------------------------
   5) Veriyi çek (tamamı — sayfalama yok)
---------------------------------------------------------- */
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

/* ----------------------------------------------------------
   6) CSV çıktısı
   - UTF-8 BOM ekleyerek Excel uyumluluğu
   - Ondalık ayırıcı için sayıyı ham değeriyle yazıyoruz (nokta),
     Excel bölgesel ayarlara göre gösterecektir.
---------------------------------------------------------- */
$filename = "rezervasyonlar_" . date('Ymd_His') . ".csv";

// HTTP başlıkları
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Pragma: no-cache');
header('Expires: 0');

// Çıkış tamponu
$out = fopen('php://output', 'w');
if ($out === false) {
    http_response_code(500);
    echo "Çıktı akışı açılamadı.";
    exit;
}

// UTF-8 BOM
fwrite($out, "\xEF\xBB\xBF");

// Başlık satırı
fputcsv($out, [
    'ID',
    'Ad Soyad',
    'Araç ID',
    'Firma ID',
    'Başlangıç',
    'Bitiş',
    'Durum',
    'Toplam Ücret (₺)',
    'Oluşturma'
]);

// Satırlar
foreach ($rows as $r) {
    $adsoy = trim(($r['musteri_adi'] ?? '').' '.($r['musteri_soyadi'] ?? ''));
    $ucret = $r['toplam_ucret'];
    // boş ise boş yaz, varsa ham numerik değeri yaz (örn: 2500.00)
    $ucretOut = ($ucret === null || $ucret === '') ? '' : (string)(float)$ucret;

    fputcsv($out, [
        $r['id'],
        $adsoy,
        $r['arac_id'],
        $r['firma_id'],
        $r['baslangic_tarihi'],
        $r['bitis_tarihi'],
        $r['durum'],
        $ucretOut,
        $r['created_at'],
    ]);
}

fclose($out);
exit;
