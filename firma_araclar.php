firma_araclar.php
<?php
session_start();
include("baglanti.php");

if (!isset($_SESSION["firma_id"])) {
    header("Location: firma_giris.php");
    exit();
}

$firma_id = $_SESSION["firma_id"];
$sorgu = mysqli_query($baglanti, "SELECT * FROM araclar WHERE firma_id = $firma_id ORDER BY eklenme_tarihi DESC");
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Firma Araçları</title>
    <style>
        body {
            font-family: Arial;
            padding: 30px;
            background-color: #f5f5f5;
        }
        h2 {
            margin-bottom: 20px;
        }
        a {
            padding: 8px 12px;
            background-color: green;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 15px;
            display: inline-block;
        }
        table {
            width: 100%;
            background: white;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }
        th {
            background-color: #007bff;
            color: white;
        }
        .btn {
            padding: 6px 10px;
            text-decoration: none;
            color: white;
            border-radius: 4px;
        }
        .edit {
            background-color: orange;
        }
        .delete {
            background-color: red;
        }
    </style>
</head>
<body>
    <h2>Firma Araçlarım</h2>

    <a href="firma_arac_ekle.php">+ Yeni Araç Ekle</a>

    <table>
        <tr>
            <th>ID</th>
            <th>Marka</th>
            <th>Model</th>
            <th>Yakıt</th>
            <th>Vites</th>
            <th>Eklenme Tarihi</th>
            <th>İşlem</th>
        </tr>
        <?php while($row = mysqli_fetch_assoc($sorgu)): ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><?= $row['marka'] ?></td>
            <td><?= $row['model'] ?></td>
            <td><?= $row['yakit_tipi'] ?></td>
            <td><?= $row['vites_tipi'] ?></td>
            <td><?= $row['eklenme_tarihi'] ?></td>
            <td>
                <a class="btn edit" href="firma_arac_duzenle.php?id=<?= $row['id'] ?>">Düzenle</a>
                <a class="btn delete" href="firma_arac_sil.php?id=<?= $row['id'] ?>" onclick="return confirm('Silmek istediğinize emin misiniz?')">Sil</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</body>
</html>
