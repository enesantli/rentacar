admin_firma_duzenle
<?php
session_start();

if (!isset($_SESSION["kullanici_adi"]) || $_SESSION["yetki"] !== 'admin') {
    header("Location: giris.php");
    exit;
}

include("baglanti.php");

if (!isset($_GET["id"])) {
    echo "Firma ID belirtilmedi.";
    exit;
}

$firma_id = $_GET["id"];
$sorgu = mysqli_query($conn, "SELECT * FROM firmalar WHERE id = '$firma_id'");
if (mysqli_num_rows($sorgu) === 0) {
    echo "Firma bulunamadı.";
    exit;
}

$firma = mysqli_fetch_assoc($sorgu);

// Form gönderildiyse
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $firma_adi = $_POST["firma_adi"];
    $kullanici_adi = $_POST["kullanici_adi"];
    $email = $_POST["email"];
    $telefon = $_POST["telefon"];
    $sehir = $_POST["sehir"];
    $sifre = $_POST["sifre"];

    if (!empty($sifre)) {
        $sifre_hash = password_hash($sifre, PASSWORD_DEFAULT);
        $sql = "UPDATE firmalar SET 
            firma_adi='$firma_adi',
            kullanici_adi='$kullanici_adi',
            email='$email',
            telefon='$telefon',
            sehir='$sehir',
            sifre='$sifre_hash'
            WHERE id='$firma_id'";
    } else {
        $sql = "UPDATE firmalar SET 
            firma_adi='$firma_adi',
            kullanici_adi='$kullanici_adi',
            email='$email',
            telefon='$telefon',
            sehir='$sehir'
            WHERE id='$firma_id'";
    }

    if (mysqli_query($conn, $sql)) {
        header("Location: admin_firmalar.php");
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
    <title>Firma Düzenle (Admin)</title>
</head>
<body>

<h2>✏️ Firma Düzenle</h2>

<form method="POST">
    <label>Firma Adı:</label><br>
    <input type="text" name="firma_adi" value="<?= $firma['firma_adi'] ?>" required><br><br>

    <label>Kullanıcı Adı:</label><br>
    <input type="text" name="kullanici_adi" value="<?= $firma['kullanici_adi'] ?>" required><br><br>

    <label>Email:</label><br>
    <input type="email" name="email" value="<?= $firma['email'] ?>" required><br><br>

    <label>Telefon:</label><br>
    <input type="text" name="telefon" value="<?= $firma['telefon'] ?>" required><br><br>

    <label>Şehir:</label><br>
    <input type="text" name="sehir" value="<?= $firma['sehir'] ?>" required><br><br>

    <label>Yeni Şifre (isteğe bağlı):</label><br>
    <input type="password" name="sifre"><br><br>

    <button type="submit">Kaydet</button>
</form>

<br>
<a href="admin_firmalar.php">🔙 Firma Listesine Dön</a>

</body>
</html>
