araclar_export_csv_selected.php
<?php
session_start();
if (empty($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    exit("Yetkisiz erişim.");
}
require_once __DIR__ . "/baglan.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: araclar.php?msg=" . urlencode("Geçersiz istek."));
    exit();
}
if (!isset($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf_token'] ?? '')) {
    header("Location: araclar.php?msg=" . urlencode("Güvenlik doğrulaması başarısız."));
    exit();
}

$ids_in = $_POST['ids'] ?? [];
$ids = [];
foreach ((array)$ids_in as $id) {
    if (ctype_digit((string)$id)) $ids[] = (int)$id;
}
$ids = array_values(array_unique($ids));
if (!$ids) {
    header("Location: araclar.php?msg=" . urlencode("Herhangi bir kayıt seçilmedi."));
    exit();
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));

$sql = "SELECT marka, model, yil, yakit, vites, fiyat, eklenme_tarihi
        FROM araclar
        WHERE id IN ($placeholders)
        ORDER BY eklenme_tarihi DESC";
$stmt = $baglan->prepare($sql);
$stmt->bind_param($types, ...$ids);
$stmt->execute();
$res = $stmt->get_result();

/* CSV başlıkları */
$filename = "araclar_secili_" . date("Ymd_His") . ".csv";
header('Content-Type: text/csv; charset=UTF-8');
header("Content-Disposition: attachment; filename=\"$filename\"");

/* UTF-8 BOM (Excel uyumu) */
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
