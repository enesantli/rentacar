grafikler.php
<?php
include("baglanti.php");

// Varsayılan tarih aralığı (son 30 gün)
$baslangic = isset($_GET['baslangic']) ? $_GET['baslangic'] : date('Y-m-d', strtotime('-30 days'));
$bitis = isset($_GET['bitis']) ? $_GET['bitis'] : date('Y-m-d');

// Araç verilerini çek
$query = "SELECT marka, COUNT(*) as toplam FROM araclar WHERE eklenme_tarihi BETWEEN '$baslangic' AND '$bitis' GROUP BY marka";
$result = mysqli_query($baglanti, $query);

// Verileri diziye aktar
$veriler = [];
while($row = mysqli_fetch_assoc($result)) {
    $veriler[] = $row;
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Grafikler</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <h2>Araç Marka Dağılımı</h2>

    <!-- Tarih Filtresi -->
    <form method="GET" action="grafikler.php">
        <label>Başlangıç Tarihi: <input type="date" name="baslangic" value="<?= $baslangic ?>"></label>
        <label>Bitiş Tarihi: <input type="date" name="bitis" value="<?= $bitis ?>"></label>
        <button type="submit">Filtrele</button>
    </form>

    <!-- Grafik Alanı -->
    <canvas id="grafik" width="400" height="200"></canvas>

    <script>
        const ctx = document.getElementById('grafik').getContext('2d');
        const chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($veriler, 'marka')) ?>,
                datasets: [{
                    label: 'Araç Sayısı',
                    data: <?= json_encode(array_column($veriler, 'toplam')) ?>,
                    borderWidth: 1,
                    backgroundColor: 'rgba(75, 192, 192, 0.7)'
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true,
                        precision: 0
                    }
                }
            }
        });
    </script>
</body>
</html>
