firma_duzenle.php
<?php
session_start();
include("baglanti.php");

// Admin kontrolü
if (!isset($_SESSION["admin"])) {
    header("Location: giris.php");
    exit();
}

// Firma ID kontrolü
if (!isset($_GET['id'])) {
    echo "Firma ID bulunamadı.";
    exit();
}

$firma_id = intval($_GET['id']);

// Firma bilgilerini getir
$sorgu = mysqli_query($baglanti, "SELECT * FROM firmalar WHERE id = $firma_id");
if (mysqli_num_rows($sorgu) == 0) {
    echo "Firma bulunamadı.";
    exit();
}
$firma = mysqli_fetch_assoc($sorgu);

// Güncelleme işlemi
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $firma_adi = $_POST["firma_adi"];
    $yetkili_adi = $_POST["yetkili_adi"];
    $email = $_POST["email"];
    $telefon = $_POST["telefon"];
    $il = $_POST["il"];
    $ilce = $_POST["ilce"];

    $guncelle = mysqli_query($baglanti, "UPDATE firmalar SET 
        firma_adi = '$firma_adi',
        yetkili_adi = '$yetkili_adi',
        email = '$email',
        telefon = '$telefon',
        il = '$il',
        ilce = '$ilce'
        WHERE id = $firma_id
    ");

    if ($guncelle) {
        header("Location: firmalar.php");
        exit();
    } else {
        echo "Hata: " . mysqli_error($baglanti);
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Firma Düzenle</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 30px;
            background-color: #f2f2f2;
        }
        form {
            background-color: white;
            padding: 20px;
            width: 400px;
            margin: auto;
            border-radius: 5px;
            box-shadow: 0 0 10px #ccc;
        }
        input[type="text"], input[type="email"] {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        label {
            font-weight: bold;
        }
        button {
            background-color: #007bff;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        h2 {
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <form method="POST">
        <h2>Firma Bilgilerini Düzenle</h2>
        <label>Firma Adı:</label>
        <input type="text" name="firma_adi" value="<?php echo $firma['firma_adi']; ?>" required>

        <label>Yetkili Adı:</label>
        <input type="text" name="yetkili_adi" value="<?php echo $firma['yetkili_adi']; ?>" required>

        <label>E-posta:</label>
        <input type="email" name="email" value="<?php echo $firma['email']; ?>" required>

        <label>Telefon:</label>
        <input type="text" name="telefon" value="<?php echo $firma['telefon']; ?>" required>

        <label>İl:</label>
        <input type="text" name="il" value="<?php echo $firma['il']; ?>" required>

        <label>İlçe:</label>
        <input type="text" name="ilce" value="<?php echo $firma['ilce']; ?>" required>

        <button type="submit">Kaydet</button>
    </form>
</body>
</html>
