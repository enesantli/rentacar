rapor_excel.php
<?php
// Çıktı başlatılmadan önce hiçbir HTML çıktısı olmamalı
ob_start();

// Veritabanı bağlantısı
include("baglanti.php");

// GET ile gelen tarih parametreleri
$baslangic = isset($_GET['baslangic']) ? $_GET['baslangic'] : '';
$bitis = isset($_GET['bitis']) ? $_GET['bitis'] : '';

// Excel dosyası olarak indirme başlıkları
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=rentacars_rapor.xls");
header("Pragma: no-cache");
header("Expires: 0");

// Excel için tablo başlıkları
echo "Marka\tModel\tYakit Türü\tVites Tipi\tFiyat\tKayıt Tarihi\n";

// Veritabanından veri çek
$sql = "SELECT * FROM araclar WHERE kayit_tarihi BETWEEN '$baslangic' AND '$bitis'";
$result = mysqli_query($conn, $sql);

// Satırları yazdır
while ($row = mysqli_fetch_assoc($result)) {
    echo $row['marka'] . "\t" . $row['model'] . "\t" . $row['yakit_turu'] . "\t" . $row['vites_tipi'] . "\t" . $row['fiyat'] . "\t" . $row['kayit_tarihi'] . "\n";
}

exit;
?>
