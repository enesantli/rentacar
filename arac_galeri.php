arac_galeri.php
<?php
// htdocs/rentacars/arac_galeri.php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
require_once __DIR__ . '/baglan.php';

/* CSRF */
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$csrf = $_SESSION['csrf_token'];

/* Parametre */
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) { die("Geçersiz istek."); }
$arac_id = (int)$_GET['id'];

/* Araç bilgisi */
$st = $baglan->prepare("SELECT id, marka, model, resim FROM araclar WHERE id=?");
$st->bind_param("i", $arac_id);
$st->execute();
$arac = $st->get_result()->fetch_assoc();
$st->close();
if (!$arac) die("Araç bulunamadı.");

/* Mesaj */
$msg = trim($_GET['msg'] ?? '');
$err = trim($_GET['err'] ?? '');

/* Yükleme işlemi */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['csrf'] ?? '') === $csrf) {
    if (!isset($_FILES['files'])) {
        $err = "Dosya seçilmedi.";
    } else {
        $hedef = __DIR__ . "/uploads/";
        if (!is_dir($hedef)) { @mkdir($hedef, 0777, true); }

        $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        $ok = 0; $fail = 0;

        foreach ($_FILES['files']['name'] as $i => $name) {
            if ($_FILES['files']['error'][$i] !== UPLOAD_ERR_OK) { $fail++; continue; }
            $tmp  = $_FILES['files']['tmp_name'][$i];
            $size = (int)$_FILES['files']['size'][$i];
            $type = mime_content_type($tmp);
            if (!in_array($type, $allowed, true)) { $fail++; continue; }
            if ($size <= 0 || $size > $maxSize) { $fail++; continue; }

            $base = preg_replace('/[^A-Za-z0-9_\.-]/', '_', basename($name));
            $uniq = time() . '_' . bin2hex(random_bytes(3)) . '_' . $base;
            $dest = $hedef . $uniq;
            if (move_uploaded_file($tmp, $dest)) {
                $st = $baglan->prepare("INSERT INTO arac_resimler (arac_id, dosya) VALUES (?, ?)");
                $st->bind_param("is", $arac_id, $uniq);
                if ($st->execute()) { $ok++; } else { @unlink($dest); $fail++; }
                $st->close();
            } else { $fail++; }
        }
        $msg = "$ok resim yüklendi" . ($fail ? ", $fail başarısız" : "");
        header("Location: arac_galeri.php?id={$arac_id}&msg=" . urlencode($msg));
        exit();
    }
}

/* Mevcut resimler */
$st = $baglan->prepare("SELECT id, dosya, eklenme_tarihi FROM arac_resimler WHERE arac_id=? ORDER BY id DESC");
$st->bind_param("i", $arac_id);
$st->execute();
$rs = $st->get_result();
$images = [];
while ($row = $rs->fetch_assoc()) { $images[] = $row; }
$st->close();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Galeri — <?php echo htmlspecialchars($arac['marka'] . ' ' . $arac['model']); ?></title>
<link rel="stylesheet" href="style.css">
<style>
  body{background:#f8fafc;margin:0;font-family:system-ui}
  .wrap{max-width:1200px;margin:24px auto;padding:0 16px}
  .head{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
  .title{font-size:22px;font-weight:700}
  .toolbar{display:flex;gap:8px}
  .btn{padding:8px 10px;border:none;border-radius:10px;cursor:pointer}
  .btn-primary{background:#2563eb;color:#fff}
  .btn-outline{background:#fff;color:#2563eb;border:1px solid #2563eb}
  .btn-danger{background:#e11d48;color:#fff}
  .alert{padding:10px 12px;border-radius:10px;margin:10px 0}
  .alert.ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
  .alert.err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
  .card{background:#fff;border:1px solid #eee;border-radius:14px;padding:16px;margin-top:12px}
  .grid{display:grid;grid-template-columns:repeat(5,minmax(160px,1fr));gap:12px}
  @media(max-width:1100px){.grid{grid-template-columns:repeat(2,minmax(160px,1fr))}}
  .item{border:1px solid #eee;border-radius:12px;overflow:hidden;background:#fff}
  .thumb{width:100%;height:160px;object-fit:cover;display:block}
  .meta{display:flex;justify-content:space-between;align-items:center;padding:8px}
  .tag{font-size:12px;padding:2px 8px;border:1px solid #ddd;border-radius:999px}
  .cover{background:#eef2ff;color:#1e40af;border-color:#c7d2fe}
  .row{display:grid;gap:8px}
  input[type=file]{padding:10px;border:1px solid #e5e7eb;border-radius:8px}
  .muted{font-size:12px;color:#6b7280}
</style>
</head>
<body>
  <div class="wrap">
    <div class="head">
      <div class="title">Galeri — <?php echo htmlspecialchars($arac['marka'] . ' ' . $arac['model']); ?></div>
      <div class="toolbar">
        <a class="btn btn-outline" href="araclar.php">Araçlar</a>
        <a class="btn btn-outline" href="arac_duzenle.php?id=<?php echo $arac_id; ?>">Düzenle</a>
      </div>
    </div>

    <?php if($msg): ?><div class="alert ok"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if($err): ?><div class="alert err"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

    <div class="card">
      <form class="row" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
        <div>
          <label>Resim(ler) Seç (çoklu):</label>
          <input type="file" name="files[]" accept="image/*" multiple required>
          <div class="muted">İzin verilen: JPG, PNG, WEBP, GIF — max 5MB / resim</div>
        </div>
        <div>
          <button class="btn btn-primary" type="submit">Yükle</button>
        </div>
      </form>
    </div>

    <div class="card" style="margin-top:16px;">
      <h3 style="margin:0 0 10px;">Mevcut Resimler</h3>
      <?php if(empty($images)): ?>
        <div class="muted">Henüz resim yüklenmemiş.</div>
      <?php else: ?>
        <div class="grid">
          <?php foreach($images as $im): 
            $isCover = (!empty($arac['resim']) && $arac['resim'] === $im['dosya']);
          ?>
            <div class="item">
              <?php if(is_file(__DIR__."/uploads/".$im['dosya'])): ?>
                <img class="thumb" src="<?php echo "uploads/".htmlspecialchars($im['dosya']); ?>" alt="">
              <?php else: ?>
                <div class="thumb" style="display:flex;align-items:center;justify-content:center;color:#999;border-bottom:1px dashed #ddd;">Dosya yok</div>
              <?php endif; ?>
              <div class="meta">
                <span class="tag <?php echo $isCover?'cover':''; ?>"><?php echo $isCover?'Kapak':'Galeri'; ?></span>
                <div style="display:flex;gap:6px;">
                  <?php if(!$isCover): ?>
                    <form method="POST" action="arac_kapak_ayarla.php" onsubmit="return confirm('Bunu kapak resmi yapmak istiyor musunuz?');">
                      <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                      <input type="hidden" name="rid" value="<?php echo (int)$im['id']; ?>">
                      <button class="btn btn-outline" type="submit">Kapak Yap</button>
                    </form>
                  <?php endif; ?>
                  <form method="POST" action="arac_resim_sil.php" onsubmit="return confirm('Bu resmi silmek istediğinize emin misiniz?');">
                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                    <input type="hidden" name="rid" value="<?php echo (int)$im['id']; ?>">
                    <button class="btn btn-danger" type="submit">Sil</button>
                  </form>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
