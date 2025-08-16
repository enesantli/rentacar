arac_resim_yukle.php
<?php
/************************************************************
 * arac_resim_yukle.php
 * Bir araca ait resimleri yükle / listele / sil
 * - CSRF korumalı
 * - JPEG/PNG/WebP destekli
 * - Thumbnail üretimi (genişlik max 400px)
 * - uploads/araclar/{arac_id}/ klasör yapısı
 ************************************************************/

session_start();

/* ------------------ Yetki kontrolü ------------------ */
if (!isset($_SESSION['user_role'])) {
    header("Location: login.php?next=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}
$canManage = in_array($_SESSION['user_role'], ['admin','editor']);
if (!$canManage) {
    http_response_code(403);
    echo "Bu sayfaya erişim yetkiniz yok.";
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
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verify_csrf_token($t): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$t);
}
function ensureDir(string $path): bool {
    if (is_dir($path)) return true;
    return mkdir($path, 0755, true);
}
function bytes_for_humans(int $b): string {
    $u = ['B','KB','MB','GB']; $i = 0;
    while ($b >= 1024 && $i < count($u)-1){ $b/=1024; $i++; }
    return number_format($b, ($i?2:0), ',', '.') . ' ' . $u[$i];
}

/* Basit GD tabanlı resim okuma/yazma */
function imageFromFile(string $file, string $mime) {
    if ($mime === 'image/jpeg') return imagecreatefromjpeg($file);
    if ($mime === 'image/png')  return imagecreatefrompng($file);
    if ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) return imagecreatefromwebp($file);
    return false;
}
function imageToFile($im, string $file, string $mime, int $quality = 85): bool {
    if ($mime === 'image/jpeg') return imagejpeg($im, $file, $quality);
    if ($mime === 'image/png')  return imagepng($im, $file); // PNG kalite param farklı
    if ($mime === 'image/webp' && function_exists('imagewebp')) return imagewebp($im, $file, $quality);
    return false;
}
function makeThumb(string $srcPath, string $dstPath, string $mime, int $maxW = 400): bool {
    $im = imageFromFile($srcPath, $mime);
    if (!$im) return false;
    $w = imagesx($im); $h = imagesy($im);
    if ($w <= 0 || $h <= 0) { imagedestroy($im); return false; }
    if ($w <= $maxW) {
        // küçükse kopyala
        $ok = imageToFile($im, $dstPath, $mime);
        imagedestroy($im);
        return $ok;
    }
    $ratio = $h / $w;
    $nw = $maxW;
    $nh = (int)round($nw * $ratio);
    $out = imagecreatetruecolor($nw, $nh);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagecopyresampled($out, $im, 0,0,0,0, $nw,$nh, $w,$h);
    $ok = imageToFile($out, $dstPath, $mime);
    imagedestroy($im); imagedestroy($out);
    return $ok;
}

/* ------------------ Parametreler ------------------ */
$arac_id = isset($_GET['arac_id']) ? (int)$_GET['arac_id'] : 0;
if ($arac_id <= 0 && isset($_POST['arac_id'])) $arac_id = (int)$_POST['arac_id'];
if ($arac_id <= 0) {
    http_response_code(400);
    echo "Geçersiz istek: 'arac_id' parametresi zorunludur.";
    exit;
}

/* Araç var mı? (opsiyonel doğrulama) */
try {
    $chk = $pdo->prepare("SELECT id FROM araclar WHERE id = ? LIMIT 1");
    $chk->execute([$arac_id]);
    if (!$chk->fetch()) {
        // eğer araçlar tablon yoksa bu kontrolü kaldırabilirsin
        // http_response_code(404); echo "Araç bulunamadı (ID: ".h($arac_id).")"; exit;
    }
} catch (Throwable $e) {
    // araçlar tablon yoksa sessiz geç
}

/* ------------------ Yükleme & Silme ------------------ */
$flash = '';
$errors = [];
$csrf = generate_csrf_token();

$uploadBase = __DIR__ . '/uploads/araclar/' . $arac_id;
$publicBase = 'uploads/araclar/' . $arac_id; // <img src> için

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Güvenlik anahtarı doğrulanamadı (CSRF).";
    } else {
        if ($action === 'upload' && isset($_FILES['file'])) {
            $file = $_FILES['file'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = "Yükleme hatası (kod: {$file['error']}).";
            } else {
                // Boyut limiti
                $maxBytes = 8 * 1024 * 1024; // 8MB
                if ($file['size'] > $maxBytes) $errors[] = "Dosya çok büyük. Maksimum 8 MB.";

                // MIME & uzantı
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime  = $finfo->file($file['tmp_name']) ?: '';
                $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                if (!isset($allowed[$mime])) {
                    $errors[] = "Sadece JPEG, PNG veya WebP yükleyebilirsiniz.";
                }

                // Klasörü hazırla
                if (!$errors) {
                    if (!ensureDir($uploadBase)) {
                        $errors[] = "Yükleme klasörü oluşturulamadı.";
                    } else {
                        // Güvenlik için .htaccess önerisi
                        $ht = $uploadBase . '/.htaccess';
                        if (!file_exists($ht)) {
                            @file_put_contents($ht, "Options -Indexes\n<FilesMatch \"\\.(php|phar|phtml)$\">\nDeny from all\n</FilesMatch>\n");
                        }
                    }
                }

                if (!$errors) {
                    $ext = $allowed[$mime];
                    $rand = bin2hex(random_bytes(8));
                    $base = date('Ymd_His') . "_" . $rand;
                    $origName = "orj_{$base}.{$ext}";
                    $thumbName= "th_{$base}.{$ext}";
                    $origPath = $uploadBase . '/' . $origName;
                    $thumbPath= $uploadBase . '/' . $thumbName;

                    if (!move_uploaded_file($file['tmp_name'], $origPath)) {
                        $errors[] = "Geçici dosya taşınamadı.";
                    } else {
                        // Thumbnail üret
                        if (!makeThumb($origPath, $thumbPath, $mime, 400)) {
                            // thumb üretilemezse, orijinali kopyala (fallback)
                            @copy($origPath, $thumbPath);
                        }

                        // DB kaydı
                        try {
                            $ins = $pdo->prepare("
                                INSERT INTO arac_resimler (arac_id, dosya, orijinal_ad, boyut, mime, sira, aciklama, created_at)
                                VALUES (:aid, :dosya, :org, :boyut, :mime, :sira, :acik, NOW())
                            ");
                            $ins->execute([
                                ':aid'  => $arac_id,
                                ':dosya'=> $origName, // orijinal dosya adı (thumb ismi prefix'ten hesaplanabilir)
                                ':org'  => $file['name'],
                                ':boyut'=> (int)filesize($origPath),
                                ':mime' => $mime,
                                ':sira' => (int)($_POST['sira'] ?? 0),
                                ':acik' => trim($_POST['aciklama'] ?? ''),
                            ]);
                            $flash = "Görsel yüklendi.";
                        } catch (Throwable $e) {
                            $errors[] = "Veritabanı kaydında hata: " . $e->getMessage();
                        }
                    }
                }
            }
        } elseif ($action === 'delete') {
            $imgId = (int)($_POST['img_id'] ?? 0);
            if ($imgId <= 0) {
                $errors[] = "Geçersiz resim ID.";
            } else {
                try {
                    $st = $pdo->prepare("SELECT dosya, mime FROM arac_resimler WHERE id = ? AND arac_id = ? LIMIT 1");
                    $st->execute([$imgId, $arac_id]);
                    $row = $st->fetch();
                    if ($row) {
                        $origName = $row['dosya'];
                        // thumb adı aynı gövdeyle th_ prefix'li
                        $thumbName = preg_replace('/^orj_/', 'th_', $origName);
                        @unlink($uploadBase.'/'.$origName);
                        @unlink($uploadBase.'/'.$thumbName);
                        $del = $pdo->prepare("DELETE FROM arac_resimler WHERE id = ? LIMIT 1");
                        $del->execute([$imgId]);
                        $flash = "Görsel silindi.";
                    } else {
                        $errors[] = "Kayıt bulunamadı.";
                    }
                } catch (Throwable $e) {
                    $errors[] = "Silme hatası: " . $e->getMessage();
                }
            }
        }
    }
}

/* ------------------ Liste ------------------ */
$images = [];
try {
    $q = $pdo->prepare("
        SELECT id, dosya, orijinal_ad, boyut, mime, sira, aciklama, created_at
        FROM arac_resimler
        WHERE arac_id = ?
        ORDER BY COALESCE(sira,0) ASC, id DESC
    ");
    $q->execute([$arac_id]);
    $images = $q->fetchAll();
} catch (Throwable $e) {
    $errors[] = "Liste alınamadı: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Araç Resimleri — #<?php echo h($arac_id); ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
:root{
  --bg:#0b1220; --panel:#0f172a; --card:#101a2e; --stroke:#223152;
  --text:#e7eefb; --muted:#9db1d4; --acc:#30a46c; --warn:#f5a524; --danger:#e5484d;
  --chip:#1a2540; --input:#0f1a30; --focus:#3b82f6;
}
*{box-sizing:border-box}
body{margin:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,'Helvetica Neue',Arial;
     background:linear-gradient(180deg,#0a1020 0%, #0c1426 100%); color:var(--text)}
.container{max-width:1100px; margin:30px auto; padding:0 16px}
.header{display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px}
h1{font-size:22px; margin:0}
.toolbar{display:flex; gap:8px; flex-wrap:wrap}
.btn{appearance:none; border:none; border-radius:12px; padding:10px 14px; font-weight:700; cursor:pointer; text-decoration:none; display:inline-block}
.btn-primary{background:var(--acc); color:#092613}
.btn-secondary{background:#1f2a44; color:#d2def4}
.btn-danger{background:var(--danger); color:#fff}
.card{background:var(--card); border:1px solid var(--stroke); border-radius:16px; padding:16px; box-shadow:0 10px 30px rgba(0,0,0,.35)}
.grid{display:grid; grid-template-columns: repeat(12, 1fr); gap:12px}
@media (max-width: 980px){ .grid{grid-template-columns: repeat(6, 1fr);} }
@media (max-width: 640px){ .grid{grid-template-columns: 1fr;} }

.label{font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:#9fb4da}
.input, textarea{
  width:100%; min-height:42px; border-radius:10px; border:1px solid var(--stroke);
  background:var(--input); color:var(--text); padding:10px; outline:none; resize:vertical;
}
.input:focus, textarea:focus{ border-color: var(--focus); box-shadow:0 0 0 3px rgba(59,130,246,.25); }
.help{color:#9db1d4; font-size:12px}

.flash{background:#0f2a1d; color:#baf7d0; border:1px solid #1f814f; padding:10px 12px; border-radius:10px; margin-bottom:12px}
.flash-error{background:#2a0d0d; border:1px solid #6f1d1d; color:#f7c0c0; padding:12px; border-radius:12px; margin:12px 0}

.gallery{display:grid; grid-template-columns: repeat(4, 1fr); gap:12px}
@media (max-width: 980px){ .gallery{grid-template-columns: repeat(3, 1fr);} }
@media (max-width: 640px){ .gallery{grid-template-columns: repeat(2, 1fr);} }
.tile{border:1px solid var(--stroke); border-radius:12px; overflow:hidden; background:#0f172a}
.thumb{display:block; width:100%; height:190px; object-fit:cover; background:#0e1a31}
.meta{padding:10px; font-size:12px; color:#cddaf3}
.meta .mut{color:#9db1d4}
.actions{display:flex; gap:8px; padding:10px; border-top:1px solid var(--stroke)}
.small{font-size:11px}
.kv{display:grid; grid-template-columns: 180px 1fr; gap:10px}
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h1>Araç Resimleri — #<?php echo h($arac_id); ?></h1>
    <div class="toolbar">
      <a class="btn btn-secondary" href="rezervasyonlar.php">Rezervasyonlar</a>
      <a class="btn btn-secondary" href="dashboard.php">Dashboard</a>
    </div>
  </div>

  <?php if ($flash): ?><div class="flash"><?php echo h($flash); ?></div><?php endif; ?>
  <?php if ($errors): ?>
    <div class="flash-error">
      <strong>Hata:</strong>
      <ul><?php foreach ($errors as $e) echo "<li>".h($e)."</li>"; ?></ul>
    </div>
  <?php endif; ?>

  <div class="card" style="margin-bottom:12px">
    <form method="post" enctype="multipart/form-data" class="grid" action="arac_resim_yukle.php?arac_id=<?php echo (int)$arac_id; ?>">
      <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
      <input type="hidden" name="action" value="upload">
      <input type="hidden" name="arac_id" value="<?php echo (int)$arac_id; ?>">

      <div style="grid-column: span 6;">
        <div class="label">Görsel *</div>
        <input class="input" type="file" name="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
        <div class="help">En fazla 8 MB — JPEG / PNG / WebP.</div>
      </div>
      <div style="grid-column: span 2;">
        <div class="label">Sıra</div>
        <input class="input" type="number" name="sira" value="0">
      </div>
      <div style="grid-column: span 12;">
        <div class="label">Açıklama</div>
        <textarea name="aciklama" placeholder="Örn: Ön görünüm, iç mekan, bagaj vb."></textarea>
      </div>

      <div style="grid-column: span 12; display:flex; gap:8px; align-items:center; margin-top:6px">
        <button class="btn btn-primary" type="submit">Yükle</button>
        <span class="help">Yükleme sonrası küçük görsel otomatik oluşturulur.</span>
      </div>
    </form>
  </div>

  <div class="card">
    <div class="label" style="margin-bottom:8px">Yüklü Görseller</div>
    <?php if (!$images): ?>
      <div class="help">Henüz görsel yüklenmemiş.</div>
    <?php else: ?>
      <div class="gallery">
        <?php foreach ($images as $im): 
          $orig = $publicBase . '/' . $im['dosya'];
          $thumb= $publicBase . '/' . preg_replace('/^orj_/', 'th_', $im['dosya']);
        ?>
          <div class="tile">
            <a href="<?php echo h($orig); ?>" target="_blank" rel="noopener">
              <img class="thumb" src="<?php echo h($thumb); ?>" alt="<?php echo h($im['orijinal_ad'] ?: ''); ?>">
            </a>
            <div class="meta">
              <div><strong><?php echo h($im['orijinal_ad'] ?: basename($im['dosya'])); ?></strong></div>
              <div class="mut small"><?php echo h($im['mime']); ?> • <?php echo h(bytes_for_humans((int)$im['boyut'])); ?> • Sıra: <?php echo (int)$im['sira']; ?></div>
              <?php if (!empty($im['aciklama'])): ?>
                <div class="small"><?php echo nl2br(h($im['aciklama'])); ?></div>
              <?php endif; ?>
              <div class="mut small"><?php echo h($im['created_at']); ?></div>
            </div>
            <div class="actions">
              <form method="post" action="arac_resim_yukle.php?arac_id=<?php echo (int)$arac_id; ?>" onsubmit="return confirm('Bu görsel silinsin mi?');">
                <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="img_id" value="<?php echo (int)$im['id']; ?>">
                <button class="btn btn-danger" type="submit">Sil</button>
              </form>
              <a class="btn btn-secondary" href="<?php echo h($orig); ?>" target="_blank" rel="noopener">Orijinali Aç</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
