araclar.php
<?php
require_once __DIR__.'/auth.php';
require_login();
$pdo = db();

/* tablo yoksa oluştur */
$pdo->exec("
CREATE TABLE IF NOT EXISTS araclar(
  id INT AUTO_INCREMENT PRIMARY KEY,
  marka VARCHAR(100) NOT NULL,
  model VARCHAR(100) NOT NULL,
  yil INT NOT NULL,
  yakit VARCHAR(50) NOT NULL,
  vites VARCHAR(50) NOT NULL,
  gunluk_ucret DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$flash="";
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_verify($_POST['csrf'] ?? '')) { $flash="CSRF doğrulaması başarısız."; header("Location: ".$_SERVER['REQUEST_URI']); exit; }
  if (!is_admin()) { $flash="Bu işlem için admin yetkisi gerekli."; header("Location: ".$_SERVER['REQUEST_URI']); exit; }

  if (isset($_POST['create'])) {
    $st=$pdo->prepare("INSERT INTO araclar (marka,model,yil,yakit,vites,gunluk_ucret)
                       VALUES (:marka,:model,:yil,:yakit,:vites,:ucret)");
    $st->execute([
      ':marka'=>trim($_POST['marka']), ':model'=>trim($_POST['model']),
      ':yil'=>(int)$_POST['yil'], ':yakit'=>trim($_POST['yakit']),
      ':vites'=>trim($_POST['vites']), ':ucret'=>(float)$_POST['gunluk_ucret']
    ]);
    $flash="Araç eklendi (#".$pdo->lastInsertId().")";
  }
  if (isset($_POST['delete']) && ctype_digit($_POST['id']??'')) {
    $st=$pdo->prepare("DELETE FROM araclar WHERE id=:id");
    $st->execute([':id'=>(int)$_POST['id']]);
    $flash="Araç silindi (#".(int)$_POST['id'].")";
  }
  header("Location: ".$_SERVER['REQUEST_URI']); exit;
}
$rows=$pdo->query("SELECT * FROM araclar ORDER BY id DESC")->fetchAll();
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Araçlar • RentACars</title>
<style>
:root{--card:#111827;--text:#f8fafc;--muted:#94a3b8;--accent:#22c55e}
*{box-sizing:border-box}body{margin:0;background:#0b1020;color:var(--text);font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif}
.container{max-width:1100px;margin:32px auto;padding:0 16px}
.card{background:var(--card);border:1px solid rgba(255,255,255,.06);border-radius:16px;padding:16px}
h1{margin:0 0 12px}.muted{color:var(--muted);font-size:12px}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.12);background:#0b1224;color:#fff;text-decoration:none}
.btn-primary{background:var(--accent);border:none;color:#052e12}
input,select{background:#0b1224;color:#f8fafc;border:1px solid rgba(255,255,255,.12);border-radius:10px;padding:10px 12px;width:100%}
.grid{display:grid;grid-template-columns:1fr auto auto;gap:8px;align-items:center}
table{width:100%;border-collapse:collapse;margin-top:12px}
th,td{padding:10px;border-bottom:1px solid rgba(255,255,255,.08)} th{color:var(--muted);text-align:left}
.flash{background:#0b1224;border:1px solid rgba(34,197,94,.35);color:#22c55e;padding:10px 12px;border-radius:10px;margin:12px 0}
.row{display:grid;grid-template-columns:repeat(6,1fr);gap:8px}
</style>
</head>
<body>
<div class="container">
  <div class="grid">
    <h1>Araçlar</h1>
    <a class="btn" href="/rentacars/reports.php">← Raporlar</a>
    <a class="btn" href="/rentacars/logout.php">Çıkış</a>
  </div>
  <p class="muted">Araç kataloğunu yönetin. Ekle/Sil işlemleri admin içindir.</p>
  <?php if($flash):?><div class="flash"><?php echo h($flash);?></div><?php endif;?>

  <?php if(is_admin()): ?>
  <div class="card">
    <h3 style="margin-top:0">Yeni Araç</h3>
    <form method="post" class="row">
      <input type="hidden" name="csrf" value="<?php echo h(csrf_token());?>">
      <input type="hidden" name="create" value="1">
      <input name="marka" placeholder="Marka" required>
      <input name="model" placeholder="Model" required>
      <input name="yil" type="number" placeholder="Yıl" required>
      <select name="yakit">
        <option>Benzin</option><option>Dizel</option><option>Hibrit</option><option>Elektrik</option>
      </select>
      <select name="vites"><option>Manuel</option><option>Otomatik</option></select>
      <input name="gunluk_ucret" type="number" step="0.01" placeholder="Günlük ₺" required>
      <div style="grid-column:1/-1;display:flex;justify-content:flex-end"><button class="btn btn-primary" type="submit">Ekle</button></div>
    </form>
  </div>
  <?php endif; ?>

  <div class="card" style="margin-top:12px">
    <h3 style="margin-top:0">Liste</h3>
    <table>
      <thead><tr><th>ID</th><th>Marka</th><th>Model</th><th>Yıl</th><th>Yakıt</th><th>Vites</th><th>Günlük ₺</th><th style="text-align:right">İşlem</th></tr></thead>
      <tbody>
      <?php foreach($rows as $r): ?>
        <tr>
          <td>#<?php echo (int)$r['id'];?></td>
          <td><?php echo h($r['marka']);?></td>
          <td><?php echo h($r['model']);?></td>
          <td><?php echo (int)$r['yil'];?></td>
          <td><?php echo h($r['yakit']);?></td>
          <td><?php echo h($r['vites']);?></td>
          <td><?php echo number_format((float)$r['gunluk_ucret'],2,',','.');?></td>
          <td style="text-align:right">
            <?php if(is_admin()): ?>
            <form method="post" style="display:inline-flex;gap:6px" onsubmit="return confirm('Silinsin mi?');">
              <input type="hidden" name="csrf" value="<?php echo h(csrf_token());?>">
              <input type="hidden" name="delete" value="1"><input type="hidden" name="id" value="<?php echo (int)$r['id'];?>">
              <button class="btn" type="submit">Sil</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; if(!$rows): ?>
        <tr><td colspan="8" class="muted">Kayıt yok.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
