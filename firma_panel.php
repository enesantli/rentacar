firma_panel.php
<?php
session_start();

if (!isset($_SESSION["kullanici_adi"]) || $_SESSION["yetki"] !== 'firma') {
    header("Location: giris.php");
    exit;
}

include("baglanti.php");

$firma_id = $_SESSION["firma_id"]; // sadece kendi verilerini görsün
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Firma Paneli</title>
</head>
<body>
    <h2>Firma Paneli</h2>
    <p>Giriş yapan: <strong><?= $_SESSION["kullanici_adi"] ?></strong> (<?= $_SESSION["yetki"] ?>)</p>

    <ul>
        <li><a href="firma_araclarim.php">Araçlarım</a></li>
        <li><a href="firma_arac_ekle.php">Yeni Araç Ekle</a></li>
        <li><a href="dashboard.php">Grafik ve Raporlarım</a></li>
        <li><a href="cikis.php">Çıkış Yap</a></li>
    </ul>
</body>
</html>
