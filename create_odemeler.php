create_odemeler.php
<?php
// htdocs/rentacars/create_odemeler.php
require_once __DIR__ . "/baglan.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$out = [];
try {
  $baglan->query("
  CREATE TABLE IF NOT EXISTS odemeler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rezervasyon_id INT NOT NULL,
    tutar DECIMAL(10,2) NOT NULL,
    tarih DATE NOT NULL,
    tip ENUM('kapora','odeme','iade') NOT NULL DEFAULT 'odeme',
    aciklama VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rez (rezervasyon_id),
    INDEX idx_tarih (tarih)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $out[] = "odemeler tablosu oluşturuldu (veya zaten vardı).";

  // Dener, başarısız olursa önemsemeyiz
  try {
    $baglan->query("ALTER TABLE odemeler
      ADD CONSTRAINT fk_odeme_rez
      FOREIGN KEY (rezervasyon_id) REFERENCES rezervasyonlar(id)
      ON DELETE CASCADE");
    $out[] = "FK eklendi.";
  } catch (Throwable $e) {
    $out[] = "FK zaten var veya eklenemedi: " . $e->getMessage();
  }
} catch (Throwable $e) {
  $out[] = "HATA: " . $e->getMessage();
}
?>
<!doctype html><meta charset="utf-8">
<h3>Sonuç</h3>
<pre><?php echo htmlspecialchars(implode("\n",$out)); ?></pre>
<p><a href="rezervasyonlar.php">Rezervasyonlara dön</a></p>
