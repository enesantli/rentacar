create_admin.php
<?php
// htdocs/rentacars/create_admin.php
require_once __DIR__ . "/baglan.php";

/* Tabloyu oluştur (yoksa) */
$baglan->query("
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(80) UNIQUE,
  email VARCHAR(150) UNIQUE NULL,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) DEFAULT 'admin',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

/* Eğer hiç kullanıcı yoksa varsayılan admin ekle */
$c = (int)$baglan->query("SELECT COUNT(*) c FROM admins")->fetch_assoc()['c'];
if ($c === 0) {
  $u = 'admin';
  $e = 'admin@example.com';
  $p = password_hash('admin123', PASSWORD_DEFAULT);
  $st = $baglan->prepare("INSERT INTO admins(username,email,password_hash,role) VALUES (?,?,?,'admin')");
  $st->bind_param("sss", $u, $e, $p);
  $st->execute(); $st->close();
  echo "<h3>Admin oluşturuldu: <code>admin / admin123</code></h3>";
} else {
  echo "<h3>Zaten $c admin var. Yeni oluşturulmadı.</h3>";
}
echo '<p><a href="login.php">Girişe dön</a></p>';
