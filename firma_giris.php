firma_giris.php
<?php
session_start();
include("baglanti.php");

$hata = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $sifre = $_POST["sifre"];

    $sorgu = mysqli_query($baglanti, "SELECT * FROM firmalar WHERE email = '$email' AND sifre = '$sifre'");

    if (mysqli_num_rows($sorgu) == 1) {
        $firma_bilgisi = mysqli_fetch_assoc($sorgu);

        // GİRİŞ BAŞARILI → SESSION’A KAYDET
        $_SESSION["firma_id"] = $firma_bilgisi['id'];
        $_SESSION["firma_adi"] = $firma_bilgisi['firma_adi'];

        header("Location: dashboard.php");
        exit();
    } else {
        $hata = "E-posta veya şifre hatalı!";
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Firma Girişi</title>
</head>
<body>
    <h2>Firma Girişi</h2>
    <?php if ($hata): ?>
        <p style="color:red;"><?= $hata ?></p>
    <?php endif; ?>
    <form method="POST">
        <label>E-posta: <input type="text" name="email" required></label><br><br>
        <label>Şifre: <input type="password" name="sifre" required></label><br><br>
        <button type="submit">Giriş Yap</button>
    </form>
</body>
</html>
