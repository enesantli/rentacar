admin_araclar.php
<?php
session_start();

if (!isset($_SESSION["kullanici_adi"]) || $_SESSION["yetki"] !== 'admin') {
    header("Location: giris.php");
    exit;
}

include("baglanti.php");

// Firma adını da göstermek için LEFT JOIN ile firmaları çekiyoruz
$sql = "SELECT araclar.*, firmalar.firma_adi 
        FROM araclar 
        LEFT JOIN firmalar ON araclar.firma_id = firmalar.id 
        ORDER BY araclar.kayit_tarihi DESC";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Tüm Araçlar (Admin)</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            background: #f5f5f5;
        }
        th, td {
            border: 1px solid #ddd;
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
            background-color: #007bff;
        }
        .btn-delete {
            background-color: #dc3545;
        }
    </style>
</head>
<body>

<h2>🚘 Tüm Araçlar (Admin)</h2>
<p>Giriş yapan: <strong><?= $_SESSION["kullanici_adi"] ?></strong></p>
<a href="admin_panel.php">🔙 Admin Paneline Dön</a>

<br><br>

<table>
    <tr>
        <th>ID</th>
        <th>Firma</th>
        <th>Marka</th>
        <th>Model</th>
        <th>Yakıt</th>
        <th>Vites</th>
        <th>Fiyat (₺)</th>
        <th>Kayıt Tarihi</th>
        <th>İşlemler</th>
    </tr>

    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
    <tr>
        <td><?= $row["id"] ?></td>
        <td><?= $row["firma_adi"] ?? "Tanımsız" ?></td>
        <td><?= $row["marka"] ?></td>
        <td><?= $row["model"] ?></td>
        <td><?= $row["yakit_turu"] ?></td>
        <td><?= $row["vites_tipi"] ?></td>
        <td><?= $row["fiyat"] ?></td>
        <td><?= $row["kayit_tarihi"] ?></td>
        <td>
            <a class="btn btn-edit" href="admin_arac_duzenle.php?id=<?= $row["id"] ?>">Düzenle</a>
            <a class="btn btn-delete" href="admin_arac_sil.php?id=<?= $row["id"] ?>" onclick="return confirm('Bu aracı silmek istediğinize emin misiniz?')">Sil</a>
        </td>
    </tr>
    <?php } ?>

</table>

</body>
</html>
