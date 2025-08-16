firma_arac_sil.php
<?php
session_start();

if (!isset($_SESSION["kullanici_adi"]) || $_SESSION["yetki"] !== 'firma') {
    header("Location: giris.php");
    exit;
}

include("baglanti.php");

$firma_id = $_SESSION["firma_id"];

if (!isset($_GET["id"])) {
    echo "Silinecek araç ID belirtilmedi.";
    exit;
}

$arac_id = $_GET["id"];

// Araç gerçekten bu firmaya mı ait?
$sorgu = mysqli_query($conn, "SELECT * FROM araclar WHERE id = '$arac_id' AND firma_id = '$firma_id'");
if (mysqli_num_rows($sorgu) === 0) {
    echo "Bu aracı silme yetkiniz yok.";
    exit;
}

$arac = mysqli_fetch_assoc($sorgu);

// Eğer aracın resmi varsa, dosyadan da sil
if (!empty($arac["resim"]) && file_exists($arac["resim"])) {
    unlink($arac["resim"]);
}

// Araç kaydını veritabanından sil
$sil = mysqli_query($conn, "DELETE FROM araclar WHERE id = '$arac_id' AND firma_id = '$firma_id'");

if ($sil) {
    header("Location: firma_araclarim.php");
    exit;
} else {
    echo "Silme işlemi sırasında hata oluştu.";
}
?>
