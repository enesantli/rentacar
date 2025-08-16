araclar_toplu_islem.php
<?php
session_start();
if (empty($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}
require_once __DIR__ . "/baglan.php";

function back($msg){
    $msg = urlencode($msg);
    header("Location: araclar.php?msg={$msg}");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') back("Geçersiz istek.");
if (!isset($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf_token'] ?? '')) back("Güvenlik doğrulaması başarısız.");

$action  = $_POST['action'] ?? '';
$ids_in  = $_POST['ids'] ?? [];
$ids     = [];
foreach ((array)$ids_in as $id) {
    if (ctype_digit((string)$id)) $ids[] = (int)$id;
}
$ids = array_values(array_unique($ids));
if (!$ids) back("Herhangi bir kayıt seçilmedi.");

if ($action === 'delete') {
    // Silmeden önce resim dosya adlarını topla
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));

    $stmt = $baglan->prepare("SELECT id, resim FROM araclar WHERE id IN ($placeholders)");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();
    $files = [];
    while($row = $res->fetch_assoc()){
        if (!empty($row['resim'])) $files[] = $row['resim'];
    }
    $stmt->close();

    // Kayıtları sil
    $stmt = $baglan->prepare("DELETE FROM araclar WHERE id IN ($placeholders)");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    // Resimleri kaldır
    foreach($files as $f){
        $path = __DIR__ . "/uploads/" . $f;
        if (is_file($path)) @unlink($path);
    }
    back("$affected kayıt silindi.");

} elseif ($action === 'price_up' || $action === 'price_down') {
    $percent = isset($_POST['percent']) ? (float)$_POST['percent'] : 0.0;
    if ($percent <= 0) back("Geçerli bir yüzde değeri girin.");
    if ($percent > 100) back("Yüzde 100'den büyük olamaz.");

    $delta = ($action === 'price_up') ? ($percent/100.0) : (-$percent/100.0);

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = "d" . str_repeat('i', count($ids)); // 1 adet double (delta) + N adet int (ids)

    // Fiyat güncelle (iki ondalık)
    $sql = "UPDATE araclar SET fiyat = ROUND(fiyat * (1 + ?), 2) WHERE id IN ($placeholders)";
    $stmt = $baglan->prepare($sql);
    $bindParams = array_merge([$delta], $ids);
    $stmt->bind_param($types, ...$bindParams);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    $op = $action === 'price_up' ? 'arttırıldı' : 'azaltıldı';
    back("$affected kaydın fiyatı %$percent $op.");

} elseif ($action === 'set_fuel') {
    $fuel = $_POST['fuel'] ?? '';
    $allowed = ['Benzin','Dizel','Elektrik','Hibrit'];
    if (!in_array($fuel, $allowed, true)) back("Geçerli bir yakıt tipi seçin.");

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = "s" . str_repeat('i', count($ids)); // 1 string + N int
    $sql = "UPDATE araclar SET yakit = ? WHERE id IN ($placeholders)";
    $stmt = $baglan->prepare($sql);
    $bindParams = array_merge([$fuel], $ids);
    $stmt->bind_param($types, ...$bindParams);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    back("$affected kayıt için yakıt '$fuel' olarak güncellendi.");

} elseif ($action === 'set_trans') {
    $trans = $_POST['trans'] ?? '';
    $allowed = ['Manuel','Otomatik'];
    if (!in_array($trans, $allowed, true)) back("Geçerli bir vites türü seçin.");

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = "s" . str_repeat('i', count($ids)); // 1 string + N int
    $sql = "UPDATE araclar SET vites = ? WHERE id IN ($placeholders)";
    $stmt = $baglan->prepare($sql);
    $bindParams = array_merge([$trans], $ids);
    $stmt->bind_param($types, ...$bindParams);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    back("$affected kayıt için vites '$trans' olarak güncellendi.");

} else {
    back("Bilinmeyen işlem.");
}
