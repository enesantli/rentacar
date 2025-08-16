firma_arac_duzenle.php
<?php
session_start();

if (!isset($_SESSION["kullanici_adi"]) || $_SESSION["yetki"] !== 'firma') {
    header("Location: giris.php");
    exit;
}

include("baglanti.php");

$firma_id = $_SESSION["firma_id"];

// GET ile gelen araç ID'sini al
if (!isset($_GET["id"])) {
    echo "Araç ID belirtilmedi.";
    exit;
}

$arac_id = $_GET["id"];

// Bu araç gerçekten bu firmaya mı ait?
$kontrol = mysqli_query($conn, "SELECT * FROM araclar WHERE id = '$arac_id' AND firma_id = '$firma_id'");
if (mysqli_num_rows($kontrol) === 0) {
    echo "Bu araca erişim izniniz yok.";
    exit;
}

$arac = mysqli_fetch_assoc($kontrol);

// Form gönderildiyse
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $marka = $_POST["marka"];
    $model = $_POST["model"];
    $yakit = $_POST["yakit"];
    $vites = $_POST["vites"];
    $fiyat = $_POST["fiyat"];

    // Resim güncelleniyorsa yükle
    $resim_yolu = $arac['resim']; // mevcut resim
    if (isset($_FILES['resim']) && $_FILES['resim']['error'] === UPLOAD_ERR_OK) {
        $hedef_klasor = "uploads/";
        if (!is_dir($hedef_klasor)) {
            mkdir($hedef_klasor, 0777, true);
        }

        $dosya_adi = basename($_FILES["resim"]["name"]);
        $hedef_yol = $hedef_klasor . time() . "_" . $dosya_adi;

        if (move_uploaded_file($_FILES["resim"]["tmp_name"], $hedef_yol)) {
            $resim_yolu = $hedef_yol;
        }
    }

    // Güncelleme sorgusu
    $sql = "UPDATE araclar 
            SET marka='$marka', model='$model', yakit_turu='$yakit', vites_tipi='$vites', fiyat='$fiyat', resim='$resim_yolu' 
            WHERE id='$arac_id' AND firma_id='$firma_id'";

    if (mysqli_query($conn, $sql)) {
        header("Location: firma_araclarim.php");
        exit;
    } else {
        echo "Hata: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Araç Düzenle</title>
</head>
<body>
    <h2>🛠 Araç Düzenle</h2>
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

        <?php if ($arac["resim"]): ?>
            <img src="<?= $arac["resim"] ?>" width="150"><br><br>
        <?php endif; ?>

        <button type="submit">Kaydet</button>
    </form>

    <br><a href="firma_araclarim.php">🔙 Araç Listesine Dön</a>
</body>
</html>
