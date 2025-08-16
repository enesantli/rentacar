firmalar.php
<?php
session_start();
include("baglanti.php");

// Giriş kontrolü
if (!isset($_SESSION["admin"]) && !isset($_SESSION["firma_id"])) {
    header("Location: giris.php");
    exit();
}

$sorgu = mysqli_query($baglanti, "SELECT * FROM firmalar");
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Firmalar</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 30px;
            background-color: #f2f2f2;
        }
        table {
            width: 100%;
            background-color: white;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #007bff;
            color: white;
        }
        tr:hover {
            background-color: #f5f5f5;
        }
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-edit {
            background-color: #ffc107;
            color: white;
        }
        .btn-delete {
            background-color: #dc3545;
            color: white;
        }
        h2 {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <h2>Kayıtlı Firmalar</h2>
    <table>
        <thead>
            <tr>
                <th>Firma ID</th>
                <th>Firma Adı</th>
                <th>Yetkili</th>
                <th>E-posta</th>
                <th>Telefon</th>
                <th>Şehir</th>
                <th>İlçe</th>
                <th>İşlemler</th>
            </tr>
        </thead>
        <tbody>
            <?php while($firma = mysqli_fetch_assoc($sorgu)) { ?>
                <tr>
                    <td><?php echo $firma['id']; ?></td>
                    <td><?php echo $firma['firma_adi']; ?></td>
                    <td><?php echo $firma['yetkili_adi']; ?></td>
                    <td><?php echo $firma['email']; ?></td>
                    <td><?php echo $firma['telefon']; ?></td>
                    <td><?php echo $firma['il']; ?></td>
                    <td><?php echo $firma['ilce']; ?></td>
                    <td>
                        <a href="firma_duzenle.php?id=<?php echo $firma['id']; ?>" class="btn btn-edit">Düzenle</a>
                        <a href="firma_sil.php?id=<?php echo $firma['id']; ?>" class="btn btn-delete" onclick="return confirm('Silmek istediğinize emin misiniz?')">Sil</a>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</body>
</html>
p