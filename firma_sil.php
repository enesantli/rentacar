firma_sil.php
<?php
session_start();
include("baglanti.php");

// Admin yetkisi kontrolü
if (!isset($_SESSION["admin"])) {
    header("Location: giris.php");
    exit();
}

// Firma ID kontrolü
if (!isset($_GET['id'])) {
    echo "Geçersiz istek.";
    exit();
}

$firma_id = intval($_GET['id']);

// Firma varsa sil
$sorgu = mysqli_query($baglanti, "SELECT * FROM firmalar WHERE id = $firma_id");
if (mysqli_num_rows($sorgu) == 0) {
    echo "Firma bulunamadı.";
    exit();
}

// Silme işlemi
$sil = mysqli_query($baglanti, "DELETE FROM firmalar WHERE id = $firma_id");

if ($sil) {
    header("Location: firmalar.php");
    exit();
} else {
    echo "Silme işlemi başarısız: " . mysqli_error($baglanti);
}
?>
