admin/arac_resim_yukle.php
<?php
// admin/arac_resim_yukle.php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Yükleme klasörü
$uploadDir = __DIR__ . '/../uploads/vehicles';
$uploadUrl = '/rentacars/uploads/vehicles'; // tarayıcıdan erişim

if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}

// Araçlar listesi
$vehicles = [];
$res = $conn->query("SELECT id, CONCAT_WS(' ', marka, model, yil) AS ad, plaka FROM araclar ORDER BY id DESC");
while ($row = $res->fetch_assoc()) {
    $vehicles[] = $row;
}

$errors = [];
$successes = [];
$selectedVehicleId = isset($_REQUEST['arac_id']) ? (int)$_REQUEST['arac_id'] : 0;

// Yükleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'upload') {
    if (!csrf_token_validate($_POST['csrf_token'] ?? '')) {
        $errors[] = "Geçersiz güvenlik anahtarı. Sayfayı yenileyip tekrar deneyin.";
    }
    $selectedVehicleId = (int)($_POST['arac_id'] ?? 0);
    if ($selectedVehicleId <= 0) {
        $errors[] = "Lütfen bir araç seçin.";
    } else {
        // Araç var mı?
        $chk = $conn->prepare("SELECT id FROM araclar WHERE id=?");
        $chk->bind_param('i', $selectedVehicleId);
        $chk->execute();
        $vehicle = $chk->get_result()->fetch_assoc();
        if (!$vehicle) {
            $errors[] = "Seçilen araç bulunamadı.";
        }
    }

    if (!$errors && !empty($_FILES['images'])) {
        $count = count($_FILES['images']['name']);
        for ($i=0; $i<$count; $i++) {
            if ($_FILES['images']['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                $errors[] = "Dosya yükleme hatası (kod: " . (int)$_FILES['images']['error'][$i] . ")";
                continue;
            }
            $tmp  = $_FILES['images']['tmp_name'][$i];
            $name = $_FILES['images']['name'][$i];
            $size = (int)$_FILES['images']['size'][$i];

            if ($size > 5 * 1024 * 1024) {
                $errors[] = "$name 5MB sınırını aşıyor.";
                continue;
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp','gif'];
            if (!in_array($ext, $allowed, true)) {
                $errors[] = "$name dosya türü geçersiz.";
                continue;
            }

            // Güvenli dosya adı
            $safeBase = preg_replace('/[^a-zA-Z0-9-_]/', '_', pathinfo($name, PATHINFO_FILENAME));
            $newName  = sprintf('arac_%d_%s_%s.%s', $selectedVehicleId, $safeBase, bin2hex(random_bytes(4)), $ext);
            $target   = $uploadDir . '/' . $newName;

            if (!move_uploaded_file($tmp, $target)) {
                $errors[] = "$name yüklenemedi.";
                continue;
            }

            $mime = mime_content_type($target) ?: null;
            $stmt = $conn->prepare("INSERT INTO arac_resimleri (arac_id, file_path, file_name, mime_type, file_size, sira) VALUES (?,?,?,?,?,?)");
            $path = $uploadUrl . '/' . $newName;
            $sira = null;
            $stmt->bind_param('isssii', $selectedVehicleId, $path, $newName, $mime, $size, $sira);
            $stmt->execute();

            $successes[] = "$name yüklendi.";
        }
    }
}

// Silme (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['islem']) && $_POST['islem'] === 'delete') {
    if (!csrf_token_validate($_POST['csrf_token'] ?? '')) {
        $errors[] = "Geçersiz güvenlik anahtarı.";
    } else {
        $imgId = (int)($_POST['img_id'] ?? 0);
        if ($imgId > 0) {
            // Resmi getir
            $stmt = $conn->prepare("SELECT id, arac_id, file_path, file_name FROM arac_resimleri WHERE id=?");
            $stmt->bind_param('i', $imgId);
            $stmt->execute();
            $img = $stmt->get_result()->fetch_assoc();
            if ($img) {
                // DB'den sil
                $del = $conn->prepare("DELETE FROM arac_resimleri WHERE id=?");
                $del->bind_param('i', $imgId);
                $del->execute();

                // Dosyayı sil
                $fileOnDisk = $uploadDir . '/' . $img['file_name'];
                if (is_file($fileOnDisk)) { @unlink($fileOnDisk); }

                $successes[] = "Görsel silindi.";
                // Aynı sayfada kalırken seçili aracı koru
                if (!$selectedVehicleId) $selectedVehicleId = (int)$img['arac_id'];
            } else {
                $errors[] = "Görsel bulunamadı.";
            }
        } else {
            $errors[] = "Geçersiz görsel ID.";
        }
    }
}

// Seçili aracın mevcut görselleri
$images = [];
if ($selectedVehicleId > 0) {
    $s = $conn->prepare("SELECT id, file_path, file_name, created_at FROM arac_resimleri WHERE arac_id=? ORDER BY id DESC");
    $s->bind_param('i', $selectedVehicleId);
    $s->execute();
    $rs = $s->get_result();
    while ($row = $rs->fetch_assoc()) $images[] = $row;
}

$csrf = csrf_token_generate();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<title>Araç Resimleri</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:#f6f7fb;margin:0;padding:20px;}
    .container{max-width:1100px;margin:0 auto;}
    .topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
    .card{background:#fff;border-radius:16px;box-shadow:0 6px 18px rgba(0,0,0,.06);padding:24px;}
    h1{margin:0 0 16px;}
    label{font-weight:600;display:block;margin-bottom:6px}
    select, input[type=file]{width:100%;padding:12px;border:1px solid #e5e7eb;border-radius:10px;background:#fff}
    .row{margin-bottom:14px;}
    .btn{border:0;border-radius:12px;padding:12px 16px;cursor:pointer;font-weight:700}
    .btn-primary{background:#2563eb;color:#fff}
    .btn-secondary{background:#e5e7eb}
    .btn-danger{background:#ef4444;color:#fff}
    .actions{display:flex;gap:12px;align-items:center}
    .alert{padding:12px 16px;border-radius:10px;margin:8px 0;font-weight:600}
    .alert-success{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;}
    .alert-error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;}
    .grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .thumbs{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;margin-top:12px}
    .thumb{border:1px solid #eee;border-radius:12px;background:#fafafa;padding:10px;display:flex;flex-direction:column;gap:8px;align-items:center}
    .thumb img{max-width:100%;max-height:120px;border-radius:8px;display:block}
    .thumb small{color:#555}
    .right{display:flex;gap:12px;align-items:center}
    .note{font-size:12px;color:#6b7280}
    .drag{border:2px dashed #cbd5e1;border-radius:12px;padding:20px;text-align:center;background:#f8fafc}
</style>
</head>
<body>
<div class="container">
    <div class="topbar">
        <h1>Araç Resimleri</h1>
        <div class="right">
            <a class="btn btn-secondary" href="/rentacars/admin/firma_listesi.php">← Firma Listesi</a>
            <a class="btn btn-secondary" href="/rentacars/admin">Admin Ana Sayfa</a>
        </div>
    </div>

    <div class="card">
        <?php if ($successes): ?>
            <div class="alert alert-success">
                <?php foreach ($successes as $m) echo "<div>".htmlspecialchars($m)."</div>"; ?>
            </div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e) echo "<div>".htmlspecialchars($e)."</div>"; ?>
            </div>
        <?php endif; ?>

        <form method="get">
            <div class="row">
                <label>Araç Seç</label>
                <select name="arac_id" onchange="this.form.submit()">
                    <option value="0">— Seçiniz —</option>
                    <?php foreach ($vehicles as $v): 
                        $text = trim(($v['ad'] ?: '') . ($v['plaka'] ? " ({$v['plaka']})" : ''));
                    ?>
                        <option value="<?php echo (int)$v['id']; ?>" <?php echo $selectedVehicleId===(int)$v['id']?'selected':''; ?>>
                            <?php echo htmlspecialchars($text ? $text : 'Araç #'.$v['id']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>

        <?php if ($selectedVehicleId > 0): ?>
        <hr class="row" />

        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
            <input type="hidden" name="islem" value="upload">
            <input type="hidden" name="arac_id" value="<?php echo (int)$selectedVehicleId; ?>">

            <div class="grid">
                <div>
                    <label>Görselleri Yükle (Çoklu seçebilirsiniz)</label>
                    <div class="drag" id="dropzone">
                        Dosyaları buraya bırakın veya aşağıdan seçin.
                    </div>
                    <div class="row"><input id="fileInput" type="file" name="images[]" accept=".jpg,.jpeg,.png,.gif,.webp" multiple></div>
                    <div class="note">İzin verilen: jpg, jpeg, png, gif, webp — Maks: 5MB / dosya</div>
                    <div class="actions" style="margin-top:10px">
                        <button type="submit" class="btn btn-primary">Yükle</button>
                        <a href="?arac_id=<?php echo (int)$selectedVehicleId; ?>" class="btn btn-secondary">Yenile</a>
                    </div>
                </div>
                <div>
                    <label>Seçilen Araç</label>
                    <div class="row">
                        <strong>#<?php echo (int)$selectedVehicleId; ?></strong>
                    </div>
                    <div class="note">Yüklenen görseller aşağıda listelenecek. Silmek için görsel altındaki butonu kullanın.</div>
                </div>
            </div>
        </form>

        <div class="thumbs">
            <?php if (!$images): ?>
                <div class="note">Bu araca ait görsel bulunmuyor.</div>
            <?php else: foreach ($images as $img): ?>
                <div class="thumb">
                    <img src="<?php echo htmlspecialchars($img['file_path']); ?>" alt="">
                    <small><?php echo htmlspecialchars($img['file_name']); ?></small>
                    <form method="post" onsubmit="return confirm('Bu görsel silinsin mi?');">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
                        <input type="hidden" name="islem" value="delete">
                        <input type="hidden" name="img_id" value="<?php echo (int)$img['id']; ?>">
                        <button class="btn btn-danger" type="submit">Sil</button>
                    </form>
                </div>
            <?php endforeach; endif; ?>
        </div>
        <?php else: ?>
            <div class="note">Yükleme yapmadan önce bir araç seçiniz.</div>
        <?php endif; ?>
    </div>
</div>

<script>
(function(){
    const drop = document.getElementById('dropzone');
    const input = document.getElementById('fileInput');
    if (!drop || !input) return;

    ;['dragenter','dragover','dragleave','drop'].forEach(evt => {
        drop.addEventListener(evt, (e)=>{ e.preventDefault(); e.stopPropagation(); }, false);
    });
    ;['dragenter','dragover'].forEach(evt => {
        drop.addEventListener(evt, ()=>{ drop.style.background='#eef2ff'; drop.style.borderColor='#93c5fd'; }, false);
    });
    ;['dragleave','drop'].forEach(evt => {
        drop.addEventListener(evt, ()=>{ drop.style.background='#f8fafc'; drop.style.borderColor='#cbd5e1'; }, false);
    });
    drop.addEventListener('drop', (e)=>{
        input.files = e.dataTransfer.files;
    }, false);
})();
</script>
</body>
</html>
