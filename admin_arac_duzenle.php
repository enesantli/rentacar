admin_arac_duzenle.php
<?php
session_start();

if (!isset($_SESSION["kullanici_adi"]) || $_SESSION["yetki"] !== 'admin') {
    header("Location: giris.php");
    exit;
}

include("baglanti.php");

if (!isset($_GET["id"])) {
    echo "Araç ID belirtilmedi.";
    exit;
}

$arac_id = $_GET["id"];
$sorgu = mysqli_query($conn, "SELECT * FROM araclar WHERE id = '$arac_id'");
if (mysqli_num_rows($sorgu) === 0) {
    echo "Araç bulunamadı.";
    exit;
}

$arac = mysqli_fetch_assoc($sorgu);

// Form gönderildiyse güncelleme yap
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $marka = $_POST["marka"];
    $model = $_POST["model"];
    $yakit = $_POST["yakit"];
    $vites = $_POST["vites"];
    $fiyat = $_POST["fiyat"];

    // Resim güncelleniyorsa
    $resim_yolu = $arac["resim"];
    if (isset($_FILES["resim"]) && $_FILES["resim"]["error"] === UPLOAD_ERR_OK) {
        $klasor = "uploads/";
        if (!is_dir($klasor)) {
            mkdir($klasor, 0777, true);
        }
        $yeni_isim = $klasor . time() . "_" . basename($_FILES["resim"]["name"]);
        if (move_uploaded_file($_FILES["resim"]["tmp_name"], $yeni_isim)) {
            // önceki resmi sil
            if (!empty($arac["resim"]) && file_exists($arac["resim"])) {
                unlink($arac["resim"]);
            }
            $resim_yolu = $yeni_isim;
        }
    }

    $guncelle = "UPDATE araclar SET 
        marka = '$marka',
        model = '$model',
        yakit_turu = '$yakit',
        vites_tipi = '$vites',
        fiyat = '$fiyat',
        resim = '$resim_yolu'
        WHERE id = '$arac_id'";

    if (mysqli_query($conn, $guncelle)) {
        header("Location: admin_araclar.php");
        exit;
    } else {
        echo "Hata oluştu: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Admin - Araç Düzenle</title>
</head>
<body>
    <h2>🔧 Araç Düzenle (Admin)</h2>

    <form method="POST" enctype="multipart/form-data">
        <label>Marka:</label><br>
        <input type="text" name="marka" value="<?= $arac["marka"] ?>" required><br><br>

        <label>Model:</label><br>
        <input type="text" name="model" value="<?= $arac["model"] ?>" required><br><br>

        <label>Yakıt Türü:</label><br>
        <select name="yakit" required>
            <option <?= $arac["yakit_turu"] == "Benzin" ? "selected" : "" ?>>Benzin</option>
            <option <?= $arac["yakit_turu"] == "Dizel" ? "selected" : "" ?>>Dizel</option>
            <option <?= $arac["yakit_turu"] == "Elektrik" ? "selected" : "" ?>>Elektrik</option>
            <option <?= $arac["yakit_turu"] == "LPG" ? "selected" : "" ?>>LPG</option>
        </select><br><br>

        <label>Vites Tipi:</label><br>
        <select name="vites" required>
            <option <?= $arac["vites_tipi"] == "Manuel" ? "selected" : "" ?>>Manuel</option>
            <option <?= $arac["vites_tipi"] == "Otomatik" ? "selected" : "" ?>>Otomatik</option>
        </select><br><br>

        <label>Fiyat (₺):</label><br>
        <input type="number" name="fiyat" value="<?= $arac["fiyat"] ?>" required><br><br>

        <label>Yeni Resim Yükle (isteğe bağlı):</label><br>
        <input type="file" name="resim"><br><br>

        <?php if ($arac["resim"]) { ?>
            <img src="<?= $arac["resim"] ?>" width="150"><br><br>
        <?php } ?>

        <button type="submit">Kaydet</button>
    </form>

    <br><a href="admin_araclar.php">🔙 Araç Listesine Dön</a>
</body>
</html>
