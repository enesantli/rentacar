arac_ekle.php
<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Araç Ekle</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h2>Araç Ekle</h2>
    <form action="arac_kaydet.php" method="POST" enctype="multipart/form-data">
        <label>Marka:</label>
        <input type="text" name="marka" required><br>

        <label>Model:</label>
        <input type="text" name="model" required><br>

        <label>Yıl:</label>
        <input type="number" name="yil" min="1900" max="2099" required><br>

        <label>Yakıt Türü:</label>
        <select name="yakit" required>
            <option value="Benzin">Benzin</option>
            <option value="Dizel">Dizel</option>
            <option value="Elektrik">Elektrik</option>
        </select><br>

        <label>Vites Türü:</label>
        <select name="vites" required>
            <option value="Manuel">Manuel</option>
            <option value="Otomatik">Otomatik</option>
        </select><br>

        <label>Günlük Fiyat (₺):</label>
        <input type="number" name="fiyat" min="0" required><br>

        <label>Araç Görseli:</label>
        <input type="file" name="arac_resim" accept="image/*" required><br>

        <button type="submit">Kaydet</button>
    </form>
</body>
</html>
