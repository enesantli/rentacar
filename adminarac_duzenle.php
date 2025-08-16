admin/arac_duzenle.php
<?php
// admin/arac_duzenle.php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) session_start();

function req($k, $d = null) { return isset($_REQUEST[$k]) ? trim((string)$_REQUEST[$k]) : $d; }

$errors = [];
$success = false;

// ---- ID ----
$arac_id = (int) req('id', 0);
if ($arac_id <= 0) {
  http_response_code(400);
  echo "Geçersiz araç ID.";
  exit;
}

// ---- Araç kaydını getir ----
$stmt = $conn->prepare("SELECT * FROM araclar WHERE id=? LIMIT 1");
$stmt->bind_param('i', $arac_id);
$stmt->execute();
$vehicle = $stmt->get_result()->fetch_assoc();
if (!$vehicle) {
  http_response_code(404);
  echo "Araç bulunamadı.";
  exit;
}

// ---- Firma listesi ----
$firms = [];
$resF = $conn->query("SELECT id, firma_adi FROM firmalar WHERE durum=1 ORDER BY firma_adi ASC");
while ($row = $resF->fetch_assoc()) $firms[] = $row;

// ---- POST işlemi (Güncelle) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_token_validate($_POST['csrf_token'] ?? '')) {
    $errors[] = "Geçersiz güvenlik anahtarı. Sayfayı yenileyip tekrar deneyin.";
  }

  $firma_id     = isset($_POST['firma_id']) && $_POST['firma_id'] !== '' ? (int)$_POST['firma_id'] : null;
  $plaka       = trim($_POST['plaka'] ?? '');
  $marka       = trim($_POST['marka'] ?? '');
  $model       = trim($_POST['model'] ?? '');
  $yil         = $_POST['yil'] !== '' ? (int)$_POST['yil'] : null;
  $yakit       = trim($_POST['yakit'] ?? '');
  $vites       = trim($_POST['vites'] ?? '');
  $sinif       = trim($_POST['sinif'] ?? '');
  $fiyat       = $_POST['fiyat_gunluk'] !== '' ? (float)$_POST['fiyat_gunluk'] : null;
  $durum       = isset($_POST['durum']) ? (int)$_POST['durum'] : 1;

  // ---- Validasyon ----
  if ($marka === '') $errors[] = "Marka zorunludur.";
  if ($model === '') $errors[] = "Model zorunludur.";
  if ($yil !== null && ($yil < 1980 || $yil > (int)date('Y')+1)) $errors[] = "Yıl geçersiz.";
  if ($fiyat !== null && $fiyat < 0) $errors[] = "Günlük fiyat 0'dan küçük olamaz.";
  if ($firma_id !== null) {
    $cf = $conn->prepare("SELECT id FROM firmalar WHERE id=? LIMIT 1");
    $cf->bind_param('i', $firma_id);
    $cf->execute();
    if (!$cf->get_result()->fetch_assoc()) {
      $errors[] = "Seçilen firma bulunamadı.";
    }
  }

  // Plaka benzersiz kontrol (aynı plaka başka araçta var mı?)
  if ($plaka !== '') {
    $cp = $conn->prepare("SELECT id FROM araclar WHERE plaka=? AND id<>? LIMIT 1");
    $cp->bind_param('si', $plaka, $arac_id);
    $cp->execute();
    if ($cp->get_result()->fetch_assoc()) {
      $errors[] = "Bu plaka başka bir araçta kayıtlı.";
    }
  }

  if (!$errors) {
    $stmtU = $conn->prepare("UPDATE araclar
                                SET firma_id=?, plaka=?, marka=?, model=?, yil=?, yakit=?, vites=?, sinif=?, fiyat_gunluk=?, durum=?, updated_at=NOW()
                              WHERE id=?");
    // null'ları bağlamak için tipleri ayarlayalım
    // firma_id (i|null), yil (i|null), fiyat (d|null)
    // mysqli bind_param null için "s" ile NULL verilebilir; burada küçük bir yardımcı:
    $firma_id_param = $firma_id;
    $yil_param = $yil;
    $fiyat_param = $fiyat;

    $stmtU->bind_param(
      'isssisssdii',
      $firma_id_param, $plaka, $marka, $model, $yil_param, $yakit, $vites, $sinif, $fiyat_param, $durum, $arac_id
    );
    $stmtU->execute();
    $success = true;

    // Güncel aracı tekrar çek
    $stmt = $conn->prepare("SELECT * FROM araclar WHERE id=? LIMIT 1");
    $stmt->bind_param('i', $arac_id);
    $stmt->execute();
    $vehicle = $stmt->get_result()->fetch_assoc();
  }
}

$csrf = csrf_token_generate();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<title>Araç Düzenle #<?php echo (int)$vehicle['id']; ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{
    --bg:#f6f7fb; --card:#fff; --muted:#6b7280; --primary:#2563eb; --danger:#ef4444; --border:#e5e7eb;
    --shadow:0 6px 18px rgba(0,0,0,.06);
  }
  *{box-sizing:border-box}
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:var(--bg);margin:0;padding:20px}
  .container{max-width:1000px;margin:0 auto}
  .topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
  h1{margin:0 0 6px}
  .muted{color:var(--muted)}
  .card{background:var(--card);border-radius:16px;box-shadow:var(--shadow);padding:20px}
  label{font-weight:600;display:block;margin-bottom:6px}
  input[type=text], input[type=number], input[type=email], select{width:100%;padding:12px;border:1px solid var(--border);border-radius:10px;background:#fff;font-size:14px}
  .row{margin-bottom:12px}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
  .grid-3{display:grid;grid-template-columns:repeat(3, 1fr);gap:16px}
  .grid-1{display:grid;grid-template-columns:1fr;gap:16px}
  .actions{display:flex;gap:10px;align-items:center}
  .btn{border:0;border-radius:12px;padding:12px 16px;cursor:pointer;font-weight:700}
  .btn-primary{background:var(--primary);color:#fff}
  .btn-secondary{background:#e5e7eb}
  .alert{padding:12px 16px;border-radius:10px;margin:8px 0;font-weight:600}
  .alert-success{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
  .alert-error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
  .note{font-size:12px;color:var(--muted)}
</style>
</head>
<body>
<div class="container">
  <div class="topbar">
    <div>
      <h1>Araç Düzenle — #<?php echo (int)$vehicle['id']; ?> <?php echo htmlspecialchars(trim(($vehicle['marka']??'').' '.($vehicle['model']??''))); ?></h1>
      <div class="muted">
        Son güncelleme: <strong><?php echo htmlspecialchars($vehicle['updated_at'] ?? '—'); ?></strong>
      </div>
    </div>
    <div class="actions">
      <a class="btn btn-secondary" href="/rentacars/admin">Admin Ana Sayfa</a>
      <a class="btn btn-secondary" href="/rentacars/admin/arac_detay.php?id=<?php echo (int)$vehicle['id']; ?>">Detay</a>
      <a class="btn btn-secondary" href="/rentacars/admin/arac_resim_yukle.php?arac_id=<?php echo (int)$vehicle['id']; ?>">Görseller</a>
    </div>
  </div>

  <div class="card">
    <?php if ($success): ?>
      <div class="alert alert-success">Araç bilgileri güncellendi.</div>
    <?php endif; ?>
    <?php if ($errors): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?>
      </div>
    <?php endif; ?>

    <form method="post">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">

      <div class="grid">
        <div class="row">
          <label>Firma</label>
          <select name="firma_id">
            <option value="">— Seçiniz —</option>
            <?php foreach ($firms as $f): ?>
              <option value="<?php echo (int)$f['id']; ?>" <?php echo ((int)$vehicle['firma_id'] === (int)$f['id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($f['firma_adi']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row">
          <label>Plaka</label>
          <input type="text" name="plaka" value="<?php echo htmlspecialchars($vehicle['plaka'] ?? ''); ?>" placeholder="34 ABC 123">
        </div>
      </div>

      <div class="grid">
        <div class="row">
          <label class="required">Marka</label>
          <input type="text" name="marka" required value="<?php echo htmlspecialchars($vehicle['marka'] ?? ''); ?>">
        </div>
        <div class="row">
          <label class="required">Model</label>
          <input type="text" name="model" required value="<?php echo htmlspecialchars($vehicle['model'] ?? ''); ?>">
        </div>
      </div>

      <div class="grid-3">
        <div class="row">
          <label>Yıl</label>
          <input type="number" name="yil" min="1980" max="<?php echo (int)date('Y')+1; ?>" value="<?php echo htmlspecialchars((string)($vehicle['yil'] ?? '')); ?>">
        </div>
        <div class="row">
          <label>Yakıt</label>
          <select name="yakit">
            <?php
              $yakits = ['', 'Benzin', 'Dizel', 'Hibrit', 'Elektrik', 'LPG'];
              foreach ($yakits as $y) {
                $sel = ($vehicle['yakit'] ?? '') === $y ? 'selected' : '';
                $txt = $y === '' ? '— Seçiniz —' : $y;
                echo "<option value=\"".htmlspecialchars($y)."\" $sel>$txt</option>";
              }
            ?>
          </select>
        </div>
        <div class="row">
          <label>Vites</label>
          <select name="vites">
            <?php
              $vitesler = ['', 'Manuel', 'Otomatik'];
              foreach ($vitesler as $v) {
                $sel = ($vehicle['vites'] ?? '') === $v ? 'selected' : '';
                $txt = $v === '' ? '— Seçiniz —' : $v;
                echo "<option value=\"".htmlspecialchars($v)."\" $sel>$txt</option>";
              }
            ?>
          </select>
        </div>
      </div>

      <div class="grid">
        <div class="row">
          <label>Sınıf</label>
          <select name="sinif">
            <?php
              $siniflar = ['', 'Ekonomi', 'Orta', 'SUV', 'Lüks', 'Premium', 'Minivan'];
              foreach ($siniflar as $s) {
                $sel = ($vehicle['sinif'] ?? '') === $s ? 'selected' : '';
                $txt = $s === '' ? '— Seçiniz —' : $s;
                echo "<option value=\"".htmlspecialchars($s)."\" $sel>$txt</option>";
              }
            ?>
          </select>
        </div>
        <div class="row">
          <label>Günlük Fiyat (₺)</label>
          <input type="number" step="0.01" name="fiyat_gunluk" value="<?php echo htmlspecialchars((string)($vehicle['fiyat_gunluk'] ?? '')); ?>">
        </div>
      </div>

      <div class="grid-1">
        <div class="row">
          <label>Durum</label>
          <select name="durum">
            <option value="1" <?php echo ((int)$vehicle['durum']===1 ? 'selected' : ''); ?>>Aktif</option>
            <option value="0" <?php echo ((int)$vehicle['durum']===0 ? 'selected' : ''); ?>>Pasif</option>
          </select>
        </div>
      </div>

      <div class="actions" style="margin-top:8px">
        <button class="btn btn-primary" type="submit">Kaydet</button>
        <a class="btn btn-secondary" href="/rentacars/admin/arac_detay.php?id=<?php echo (int)$vehicle['id']; ?>">İptal</a>
      </div>

      <div class="note" style="margin-top:10px">
        Görselleri değiştirmek için: <strong>Araç Detay → Görseller</strong> sayfasını kullanın.
      </div>
    </form>
  </div>
</div>
</body>
</html>
