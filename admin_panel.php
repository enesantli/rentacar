admin_panel.php
<?php
session_start();

if (!isset($_SESSION["kullanici_adi"]) || $_SESSION["yetki"] !== 'admin') {
    header("Location: giris.php");
    exit;
}

include("baglanti.php");
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Admin Paneli</title>
</head>
<body>
    <h2>Admin Paneli</h2>
    <p>Giriş yapan: <strong><?= $_SESSION["kullanici_adi"] ?></strong> (<?= $_SESSION["yetki"] ?>)</p>

    <ul>
        <li><a href="firma_listele.php">Tüm Firmalar</a></li>
        <li><a href="araclar.php">Tüm Araçlar</a></li>
        <li><a href="dashboard.php">Dashboard / Grafikler</a></li>
        <li><a href="cikis.php">Çıkış Yap</a></li>
    </ul>
</body>
</html>
