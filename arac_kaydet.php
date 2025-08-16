arac_kaydet.php
<?php
include "baglan.php"; // Veritabanı bağlantısı

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $marka = $_POST['marka'];
    $model = $_POST['model'];
    $yil = $_POST['yil'];
    $yakit = $_POST['yakit'];
    $vites = $_POST['vites'];
    $fiyat = $_POST['fiyat'];

    // Resim yükleme
    if (isset($_FILES['arac_resim']) && $_FILES['arac_resim']['error'] === 0) {
        $hedef_klasor = "uploads/";
        if (!is_dir($hedef_klasor)) {
            mkdir($hedef_klasor, 0777, true);
        }

        $dosya_adi = time() . "_" . basename($_FILES['arac_resim']['name']);
        $hedef_dosya = $hedef_klasor . $dosya_adi;

        if (move_uploaded_file($_FILES['arac_resim']['tmp_name'], $hedef_dosya)) {
            // Veritabanına kaydet
            $sql = "INSERT INTO araclar (marka, model, yil, yakit, vites, fiyat, resim) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $baglan->prepare($sql);
            $stmt->bind_param("ssissds", $marka, $model, $yil, $yakit, $vites, $fiyat, $dosya_adi);

            if ($stmt->execute()) {
                echo "<script>alert('Araç başarıyla eklendi'); window.location.href='araclar.php';</script>";
            } else {
                echo "Hata: " . $stmt->error;
            }
        } else {
            echo "Resim yüklenemedi.";
        }
    } else {
        echo "Lütfen geçerli bir resim yükleyin.";
    }
}
?>
