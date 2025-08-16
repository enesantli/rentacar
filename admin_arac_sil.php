admin_arac_sil.php
<?php
session_start();

if (!isset($_SESSION["kullanici_adi"]) || $_SESSION["yetki"] !== 'admin') {
    header("Location: giris.php");
    exit;
}

include("baglanti.php");

// ID kontrolü
if (!isset($_GET["id"])) {
    echo "Silinecek araç ID'si belirtilmedi.";
    exit;
}

$arac_id = $_GET["id"];

// Araç varsa çek
$sorgu = mysqli_query($conn, "SELECT * FROM araclar WHERE id = '$arac_id'");
if (mysqli_num_rows($sorgu) === 0) {
    echo "Bu ID'ye sahip araç bulunamadı.";
    exit;
}

$arac = mysqli_fetch_assoc($sorgu);

// Varsa resmini sil
if (!empty($arac["resim"]) && file_exists($arac["resim"])) {
    unlink($arac["resim"]);
}

// Veritabanından sil
$sil = mysqli_query($conn, "DELETE FROM araclar WHERE id = '$arac_id'");

if ($sil) {
    header("Location: admin_araclar.php");
    exit;
} else {
    echo "Araç silinirken bir hata oluştu: " . mysqli_error($conn);
}
?>
