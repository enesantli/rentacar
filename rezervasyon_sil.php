rezervasyon_sil.php
<?php
/************************************************************
 * rezervasyon_sil.php
 * - Sadece ADMIN
 * - GET => Onay sayfası
 * - POST => CSRF kontrollü silme, sonra listeye yönlendirme
 * Yazar: Entegre Admin Paneli — rentacars
 ************************************************************/

session_start();

/* ------------------ Yetki kontrolü ------------------ */
if (!isset($_SESSION['user_role'])) {
    header("Location: login.php?next=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}
if (!in_array($_SESSION['user_role'], ['admin'], true)) {
    http_response_code(403);
    echo "Bu işlemi yalnızca yöneticiler gerçekleştirebilir.";
    exit;
}

/* ------------------ PDO ------------------ */
$dbHost = "127.0.0.1";
$dbName = "rentacars";
$dbUser = "root";
$dbPass = "";
$dbCharset = "utf8mb4";

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (Throwable $e) {
    http_response_code(500);
    echo "Veritabanı bağlantı hatası: " . htmlspecialchars($e->getMessage());
    exit;
}

/* ------------------ Yardımcılar ------------------ */
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function verify_csrf_token($tokenFromRequest): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$tokenFromRequest);
}

/* ------------------ ID ------------------ */
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0 && isset($_POST['id'])) $id = (int)$_POST['id'];
if ($id <= 0) {
    http_response_code(400);
    echo "Geçersiz istek: 'id' parametresi zorunludur.";
    exit;
}

/* ------------------ Kayıt doğrulama ------------------ */
try {
    $st = $pdo->prepare("SELECT id, musteri_adi, musteri_soyadi, baslangic_tarihi, bitis_tarihi FROM rezervasyonlar WHERE id = ? LIMIT 1");
    $st->execute([$id]);
    $rec = $st->fetch();
    if (!$rec) {
        http_response_code(404);
        echo "Rezervasyon bulunamadı (ID: ".h($id).")";
        exit;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo "Sorgu hatası: " . htmlspecialchars($e->getMessage());
    exit;
}

/* ------------------ POST: Silme ------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        http_response_code(400);
        echo "Güvenlik anahtarı doğrulanamadı (CSRF).";
        exit;
    }

    try {
        $del = $pdo->prepare("DELETE FROM rezervasyonlar WHERE id = ? LIMIT 1");
        $del->execute([$id]);
        // Not: $del->rowCount() 0 dönerse zaten yoktur; yine de listeye yönlendiriyoruz.
        header("Location: rezervasyonlar.php?msg=silindi");
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        echo "Silme sırasında hata: " . htmlspecialchars($e->getMessage());
        exit;
    }
}

/* ------------------ GET: Onay sayfası ------------------ */
$csrf = generate_csrf_token();

?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Rezervasyon Sil — #<?php echo h($id); ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
:root{
  --bg:#0b1220; --panel:#0f172a; --card:#101a2e; --stroke:#223152;
  --text:#e7eefb; --muted:#9db1d4; --acc:#30a46c; --warn:#f5a524; --danger:#e5484d;
  --chip:#1a2540; --input:#0f1a30;
}
*{box-sizing:border-box}
body{
  margin:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,'Helvetica Neue',Arial;
  background:linear-gradient(180deg,#0a1020 0%, #0c1426 100%); color:var(--text)
}
.container{max-width:720px; margin:40px auto; padding:0 16px}
.card{background:var(--card); border:1px solid var(--stroke); border-radius:16px; padding:18px; box-shadow:0 10px 30px rgba(0,0,0,.35)}
h1{margin:0 0 10px; font-size:22px}
.sub{color:var(--muted); font-size:13px; margin-bottom:16px}
.kv{display:grid; grid-template-columns: 160px 1fr; gap:10px; margin-top:10px}
.label{font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:#9fb4da}
.value{font-weight:600}
.warn{background:#2a120d; border:1px solid #6f2b1d; color:#ffd4c6; padding:10px 12px; border-radius:12px; margin:14px 0}
.actions{display:flex; gap:8px; flex-wrap:wrap; margin-top:14px}
.btn{appearance:none; border:none; border-radius:12px; padding:10px 14px; font-weight:700; cursor:pointer; text-decoration:none; display:inline-block}
.btn-danger{background:var(--danger); color:#fff}
.btn-secondary{background:#1f2a44; color:#d2def4}
</style>
</head>
<body>
<div class="container">
  <div class="card">
    <h1>Rezervasyon Sil — #<?php echo h($rec['id']); ?></h1>
    <div class="sub">Aşağıdaki rezervasyonu <strong>kalıcı olarak</strong> silmek üzeresiniz.</div>

    <div class="kv">
      <div class="label">Müşteri</div>
      <div class="value"><?php echo h(trim(($rec['musteri_adi'] ?? '').' '.($rec['musteri_soyadi'] ?? ''))); ?></div>

      <div class="label">Başlangıç</div>
      <div class="value"><?php echo h($rec['baslangic_tarihi'] ?? '—'); ?></div>

      <div class="label">Bitiş</div>
      <div class="value"><?php echo h($rec['bitis_tarihi'] ?? '—'); ?></div>
    </div>

    <div class="warn">
      Bu işlem geri alınamaz. Emin misiniz?
    </div>

    <form method="post" class="actions" action="rezervasyon_sil.php?id=<?php echo (int)$rec['id']; ?>">
      <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
      <input type="hidden" name="id" value="<?php echo (int)$rec['id']; ?>">
      <button class="btn btn-danger" type="submit">Evet, Sil</button>
      <a class="btn btn-secondary" href="rezervasyonlar.php">Vazgeç</a>
      <a class="btn btn-secondary" href="rezervasyon_goruntule.php?id=<?php echo (int)$rec['id']; ?>">Detaya Git</a>
    </form>
  </div>
</div>
</body>
</html>
