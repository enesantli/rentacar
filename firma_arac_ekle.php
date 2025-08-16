firma_arac_ekle.php
<?php
session_start();

if (!isset($_SESSION["kullanici_adi"]) || $_SESSION["yetki"] !== 'firma') {
    header("Location: giris.php");
    exit;
}

include("baglanti.php");

// Form gönderildiyse
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $marka = $_POST["marka"];
    $model = $_POST["model"];
    $yakit = $_POST["yakit"];
    $vites = $_POST["vites"];
    $fiyat = $_POST["fiyat"];
    $firma_id = $_SESSION["firma_id"]; // sadece giriş yapan firmanın ID'si

    // Resim yükleme (varsa)
    $resim_yolu = null;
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

    $sql = "INSERT INTO araclar (firma_id, marka, model, yakit_turu, vites_tipi, fiyat, resim, kayit_tarihi)
            VALUES ('$firma_id', '$marka', '$model', '$yakit', '$vites', '$fiyat', '$resim_yolu', NOW())";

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
    <title>Yeni Araç Ekle</title>
</head>
<body>
    <h2>➕ Yeni Araç Ekle</h2>
    <form method="POST" enctype="multipart/form-data">
        <label>Marka:</label><br>
        <input type="text" name="marka" required><br><br>

        <label>Model:</label><br>
        <input type="text" name="model" required><br><br>

        <label>Yakıt Türü:</label><br>
        <select name="yakit" required>
            <option value="Benzin">Benzin</option>
            <option value="Dizel">Dizel</option>
            <option value="Elektrik">Elektrik</option>
            <option value="LPG">LPG</option>
        </select><br><br>

        <label>Vites Tipi:</label><br>
        <select name="vites" required>
            <option value="Manuel">Manuel</option>
            <option value="Otomatik">Otomatik</option>
        </select><br><br>

        <label>Fiyat (₺):</label><br>
        <input type="number" name="fiyat" required><br><br>

        <label>Araç Resmi (isteğe bağlı):</label><br>
        <input type="file" name="resim"><br><br>

        <button type="submit">Kaydet</button>
    </form>

    <br><a href="firma_araclarim.php">🔙 Araçlarım Listesine Dön</a>
</body>
</html>
