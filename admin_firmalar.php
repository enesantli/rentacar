admin_firmalar.php
<?php
session_start();

if (!isset($_SESSION["kullanici_adi"]) || $_SESSION["yetki"] !== 'admin') {
    header("Location: giris.php");
    exit;
}

include("baglanti.php");

// firmaları çek
$sql = "SELECT * FROM firmalar ORDER BY kayit_tarihi DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Admin - Firmalar</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            background-color: #f9f9f9;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #eee;
        }
        .btn {
            padding: 6px 10px;
            border-radius: 4px;
            color: white;
            text-decoration: none;
        }
        .btn-edit {
            background-color: #007bff;
        }
        .btn-delete {
            background-color: #dc3545;
        }
    </style>
</head>
<body>

<h2>🏢 Firma Listesi (Admin)</h2>
<p>Giriş Yapan: <strong><?= $_SESSION["kullanici_adi"] ?></strong></p>
<a href="admin_panel.php">🔙 Admin Paneline Dön</a>
<br><br>

<table>
    <tr>
        <th>ID</th>
        <th>Firma Adı</th>
        <th>Kullanıcı Adı</th>
        <th>Email</th>
        <th>Telefon</th>
        <th>Kayıt Tarihi</th>
        <th>İşlemler</th>
    </tr>

    <?php while ($firma = mysqli_fetch_assoc($result)) { ?>
    <tr>
        <td><?= $firma["id"] ?></td>
        <td><?= $firma["firma_adi"] ?></td>
        <td><?= $firma["kullanici_adi"] ?></td>
        <td><?= $firma["email"] ?></td>
        <td><?= $firma["telefon"] ?></td>
        <td><?= $firma["kayit_tarihi"] ?></td>
        <td>
            <a class="btn btn-edit" href="admin_firma_duzenle.php?id=<?= $firma["id"] ?>">Düzenle</a>
            <a class="btn btn-delete" href="admin_firma_sil.php?id=<?= $firma["id"] ?>" onclick="return confirm('Bu firmayı silmek istediğinize emin misiniz?')">Sil</a>
        </td>
    </tr>
    <?php } ?>

</table>

</body>
</html>
