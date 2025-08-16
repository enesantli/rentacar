admin_firma_sil.php
<?php
session_start();

if (!isset($_SESSION["kullanici_adi"]) || $_SESSION["yetki"] !== 'admin') {
    header("Location: giris.php");
    exit;
}

include("baglanti.php");

// Firma ID kontrolü
if (!isset($_GET["id"])) {
    echo "Firma ID belirtilmedi.";
    exit;
}

$firma_id = $_GET["id"];

// Firma var mı?
$kontrol = mysqli_query($conn, "SELECT * FROM firmalar WHERE id = '$firma_id'");
if (mysqli_num_rows($kontrol) === 0) {
    echo "Firma bulunamadı.";
    exit;
}

// İlişkili araçları da sil (opsiyonel)
mysqli_query($conn, "DELETE FROM araclar WHERE firma_id = '$firma_id'");

// Firmayı sil
$sil = mysqli_query($conn, "DELETE FROM firmalar WHERE id = '$firma_id'");

if ($sil) {
    header("Location: admin_firmalar.php");
    exit;
} else {
    echo "Firma silinirken bir hata oluştu: " . mysqli_error($conn);
}
?>
