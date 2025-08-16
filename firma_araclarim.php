firma_araclarim.php
<?php
session_start();

if (!isset($_SESSION["kullanici_adi"]) || $_SESSION["yetki"] !== 'firma') {
    header("Location: giris.php");
    exit;
}

include("baglanti.php");

// Sadece oturum açmış firmaya ait araçlar çekilir
$firma_id = $_SESSION["firma_id"];
$sql = "SELECT * FROM araclar WHERE firma_id = '$firma_id'";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Firma Araçlarım</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            background: #f9f9f9;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 8px;
        }
        th {
            background: #eee;
        }
        .btn {
            padding: 6px 12px;
            text-decoration: none;
            color: white;
            border-radius: 4px;
        }
        .btn-edit {
            background-color: #28a745;
        }
        .btn-delete {
            background-color: #dc3545;
        }
    </style>
</head>
<body>

<h2>🚗 Firma Araçlarım</h2>
<p>Giriş yapan: <strong><?= $_SESSION["kullanici_adi"] ?></strong></p>
<a href="firma_arac_ekle.php">➕ Yeni Araç Ekle</a> | <a href="firma_panel.php">🔙 Panele Dön</a>

<table>
    <tr>
        <th>ID</th>
        <th>Marka</th>
        <th>Model</th>
        <th>Yakit Türü</th>
        <th>Vites Tipi</th>
        <th>Fiyat</th>
        <th>Kayıt Tarihi</th>
        <th>İşlem</th>
    </tr>
    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
        <tr>
            <td><?= $row["id"] ?></td>
            <td><?= $row["marka"] ?></td>
            <td><?= $row["model"] ?></td>
            <td><?= $row["yakit_turu"] ?></td>
            <td><?= $row["vites_tipi"] ?></td>
            <td><?= $row["fiyat"] ?> ₺</td>
            <td><?= $row["kayit_tarihi"] ?></td>
            <td>
                <a class="btn btn-edit" href="firma_arac_duzenle.php?id=<?= $row["id"] ?>">Düzenle</a>
                <a class="btn btn-delete" href="firma_arac_sil.php?id=<?= $row["id"] ?>" onclick="return confirm('Bu aracı silmek istediğinize emin misiniz?')">Sil</a>
            </td>
        </tr>
    <?php } ?>
</table>

</body>
</html>
