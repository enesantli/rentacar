firma_ekle.php
<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $firma_adi = $_POST["firma_adi"];
    $il = $_POST["il"];
    $ilce = $_POST["ilce"];
    $vergi_no = $_POST["vergi_no"];

    $sql = "INSERT INTO firmalar (firma_adi, il, ilce, vergi_no) 
            VALUES ('$firma_adi', '$il', '$ilce', '$vergi_no')";

    if ($conn->query($sql) === TRUE) {
        $mesaj = "Firma başarıyla eklendi.";
    } else {
        $mesaj = "Hata: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <title>Firma Ekle</title>
  <style>
    form {
      width: 300px;
      margin: auto;
      padding: 20px;
      background: #f9f9f9;
      border: 1px solid #ccc;
      margin-top: 50px;
      font-family: sans-serif;
    }
    input, button {
      display: block;
      width: 100%;
      margin-bottom: 15px;
      padding: 8px;
    }
  </style>
</head>
<body>
  <form method="POST">
    <h2>Firma Ekle</h2>
    <input type="text" name="firma_adi" placeholder="Firma Adı" required>
    <input type="text" name="il" placeholder="İl" required>
    <input type="text" name="ilce" placeholder="İlçe" required>
    <input type="text" name="vergi_no" placeholder="Vergi No" required>
    <button type="submit">Kaydet</button>
    <?php if (isset($mesaj)) echo "<p>$mesaj</p>"; ?>
  </form>
</body>
</html>
