arac_duzenle.php
<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}
require_once "baglan.php";

/* --- CSRF Token --- */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

/* --- Kayıt getir --- */
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    die("Geçersiz istek.");
}
$id = (int)$_GET['id'];

$stmt = $baglan->prepare("SELECT * FROM araclar WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$kayit = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$kayit) {
    die("Kayıt bulunamadı.");
}

/* --- Kaydet --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $_SESSION['csrf_token']) {
        die("Güvenlik doğrulaması başarısız.");
    }

    $marka = trim($_POST['marka'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $yil   = (int)($_POST['yil'] ?? 0);
    $yakit = trim($_POST['yakit'] ?? '');
    $vites = trim($_POST['vites'] ?? '');
    $fiyat = (float)($_POST['fiyat'] ?? 0);

    if ($marka === "" || $model === "" || !$yil || $yakit === "" || $vites === "" || $fiyat < 0) {
        $hata = "Lütfen tüm alanları geçerli doldurun.";
    } else {
        // Resim değişecek mi?
        $resim_adi = $kayit['resim'];

        if (isset($_FILES['arac_resim']) && $_FILES['arac_resim']['error'] === 0) {
            $hedef_klasor = "uploads/";
            if (!is_dir($hedef_klasor)) {
                mkdir($hedef_klasor, 0777, true);
            }
            $yeni_ad = time() . "_" . preg_replace('/[^A-Za-z0-9_\.-]/', '_', basename($_FILES['arac_resim']['name']));
            $hedef = $hedef_klasor . $yeni_ad;

            $mime = mime_content_type($_FILES['arac_resim']['tmp_name']);
            if (!in_array($mime, ['image/jpeg','image/png','image/webp','image/gif'])) {
                $hata = "Geçersiz resim formatı.";
            } elseif (move_uploaded_file($_FILES['arac_resim']['tmp_name'], $hedef)) {
                // Eski resmi sil
                if (!empty($resim_adi) && file_exists(__DIR__."/uploads/".$resim_adi)) {
                    @unlink(__DIR__."/uploads/".$resim_adi);
                }
                $resim_adi = $yeni_ad;
            } else {
                $hata = "Resim yüklenemedi.";
            }
        }

        if (!isset($hata)) {
            $sql = "UPDATE araclar SET marka=?, model=?, yil=?, yakit=?, vites=?, fiyat=?, resim=? WHERE id=?";
            $stmt = $baglan->prepare($sql);
            $stmt->bind_param("ssissdsi", $marka, $model, $yil, $yakit, $vites, $fiyat, $resim_adi, $id);
            if ($stmt->execute()) {
                header("Location: araclar.php");
                exit();
            } else {
                $hata = "Hata: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Araç Düzenle</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .form { max-width:720px; padding:16px; background:#fff; border:1px solid #eee; border-radius:12px; }
        .row { display:grid; grid-template-columns: 1fr 1fr; gap:12px; }
        .row label { display:block; font-weight:600; margin-top:10px; }
        .row input, .row select { width:100%; padding:10px; }
        .preview { margin-top:12px; display:flex; gap:12px; align-items:center; }
        .thumb { width:120px; height:90px; object-fit:cover; border:1px solid #eee; border-radius:8px; }
        .actions { margin-top:16px; display:flex; gap:8px; }
        .btn { padding:10px 12px; border:none; border-radius:8px; cursor:pointer; }
        .btn-primary { background:#2563eb; color:#fff; }
        .btn-outline { background:#fff; color:#2563eb; border:1px solid #2563eb; }
        .error { color:#dc2626; margin-bottom:10px; }
    </style>
</head>
<body>
    <h2>Araç Düzenle</h2>

    <?php if (!empty($hata)): ?>
        <div class="error"><?php echo htmlspecialchars($hata); ?></div>
    <?php endif; ?>

    <form class="form" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
        <div class="row">
            <div>
                <label>Marka</label>
                <input type="text" name="marka" value="<?php echo htmlspecialchars($kayit['marka']); ?>" required>
            </div>
            <div>
                <label>Model</label>
                <input type="text" name="model" value="<?php echo htmlspecialchars($kayit['model']); ?>" required>
            </div>
            <div>
                <label>Yıl</label>
                <input type="number" name="yil" min="1900" max="2099" value="<?php echo (int)$kayit['yil']; ?>" required>
            </div>
            <div>
                <label>Yakıt Türü</label>
                <select name="yakit" required>
                    <?php
                    $yakitlar = ["Benzin","Dizel","Elektrik","Hibrit"];
                    foreach($yakitlar as $y){
                        $sel = ($kayit['yakit']===$y) ? 'selected' : '';
                        echo "<option value=\"$y\" $sel>$y</option>";
                    }
                    ?>
                </select>
            </div>
            <div>
                <label>Vites Türü</label>
                <select name="vites" required>
                    <?php
                    $vitesler = ["Manuel","Otomatik"];
                    foreach($vitesler as $v){
                        $sel = ($kayit['vites']===$v) ? 'selected' : '';
                        echo "<option value=\"$v\" $sel>$v</option>";
                    }
                    ?>
                </select>
            </div>
            <div>
                <label>Günlük Fiyat (₺)</label>
                <input type="number" step="0.01" name="fiyat" value="<?php echo htmlspecialchars($kayit['fiyat']); ?>" required>
            </div>
        </div>

        <div class="preview">
            <?php if(!empty($kayit['resim']) && file_exists(__DIR__."/uploads/".$kayit['resim'])): ?>
                <img class="thumb" src="<?php echo "uploads/".htmlspecialchars($kayit['resim']); ?>" alt="Mevcut Resim">
            <?php else: ?>
                <div style="width:120px;height:90px;border:1px dashed #ccc;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#999;">
                    Resim yok
                </div>
            <?php endif; ?>
            <div>
                <label>Yeni Resim (opsiyonel)</label><br>
                <input type="file" name="arac_resim" accept="image/*">
                <div style="font-size:12px;color:#6b7280;">Yeni resim yüklerseniz eski resim silinir.</div>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Kaydet</button>
            <a class="btn btn-outline" href="araclar.php">İptal</a>
        </div>
    </form>
</body>
</html>
