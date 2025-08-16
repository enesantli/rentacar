musteriler.php
<?php
require_once __DIR__.'/auth.php';
require_login();
$pdo = db();

/* tablo yoksa oluştur */
$pdo->exec("
CREATE TABLE IF NOT EXISTS musteriler(
  id INT AUTO_INCREMENT PRIMARY KEY,
  ad VARCHAR(100) NOT NULL,
  soyad VARCHAR(100) NOT NULL,
  telefon VARCHAR(30) NULL,
  eposta VARCHAR(120) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$flash="";
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_verify($_POST['csrf'] ?? '')) { $flash="CSRF doğrulaması başarısız."; header("Location: ".$_SERVER['REQUEST_URI']); exit; }
  if (!is_admin()) { $flash="Bu işlem için admin yetkisi gerekli."; header("Location: ".$_SERVER['REQUEST_URI']); exit; }

  if (isset($_POST['create'])) {
    $st=$pdo->prepare("INSERT INTO musteriler (ad,soyad,telefon,eposta) VALUES (:ad,:soyad,:tel,:mail)");
    $st->execute([':ad'=>trim($_POST['ad']),':soyad'=>trim($_POST['soyad']),':tel'=>trim($_POST['telefon']??''),':mail'=>trim($_POST['eposta']??'')]);
    $flash="Müşteri eklendi (#".$pdo->lastInsertId().")";
  }
  if (isset($_POST['delete']) && ctype_digit($_POST['id']??'')) {
    $st=$pdo->prepare("DELETE FROM musteriler WHERE id=:id");
    $st->execute([':id'=>(int)$_POST['id']]);
    $flash="Müşteri silindi (#".(int)$_POST['id'].")";
  }
  header("Location: ".$_SERVER['REQUEST_URI']); exit;
}

$rows=$pdo->query("SELECT * FROM musteriler ORDER BY id DESC")->fetchAll();
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Müşteriler • RentACars</title>
<style>
:root{--card:#111827;--text:#f8fafc;--muted:#94a3b8;--accent:#22c55e}
*{box-sizing:border-box}body{margin:0;background:#0b1020;color:var(--text);font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif}
.container{max-width:1000px;margin:32px auto;padding:0 16px}
.card{background:var(--card);border:1px solid rgba(255,255,255,.06);border-radius:16px;padding:16px}
h1{margin:0 0 12px}.muted{color:var(--muted);font-size:12px}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.12);background:#0b1224;color:#fff;text-decoration:none}
.btn-primary{background:var(--accent);border:none;color:#052e12}
input{background:#0b1224;color:#f8fafc;border:1px solid rgba(255,255,255,.12);border-radius:10px;padding:10px 12px;width:100%}
.grid{display:grid;grid-template-columns:1fr auto auto;gap:8px;align-items:center}
table{width:100%;border-collapse:collapse;margin-top:12px}
th,td{padding:10px;border-bottom:1px solid rgba(255,255,255,.08)} th{color:var(--muted);text-align:left}
.flash{background:#0b1224;border:1px solid rgba(34,197,94,.35);color:#22c55e;padding:10px 12px;border-radius:10px;margin:12px 0}
.row{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
</style>
</head>
<body>
<div class="container">
  <div class="grid">
    <h1>Müşteriler</h1>
    <a class="btn" href="/rentacars/reports.php">← Raporlar</a>
    <a class="btn" href="/rentacars/logout.php">Çıkış</a>
  </div>
  <p class="muted">Müşteri kartları. Ekle/Sil işlemleri admin içindir.</p>
  <?php if($flash):?><div class="flash"><?php echo h($flash);?></div><?php endif;?>

  <?php if(is_admin()): ?>
  <div class="card">
    <h3 style="margin-top:0">Yeni Müşteri</h3>
    <form method="post" class="row">
      <input type="hidden" name="csrf" value="<?php echo h(csrf_token());?>">
      <input type="hidden" name="create" value="1">
      <input name="ad" placeholder="Ad" required>
      <input name="soyad" placeholder="Soyad" required>
      <input name="telefon" placeholder="Telefon">
      <input name="eposta" placeholder="E-posta">
      <div style="grid-column:1/-1;display:flex;justify-content:flex-end"><button class="btn btn-primary" type="submit">Ekle</button></div>
    </form>
  </div>
  <?php endif; ?>

  <div class="card" style="margin-top:12px">
    <h3 style="margin-top:0">Liste</h3>
    <table>
      <thead><tr><th>ID</th><th>Ad</th><th>Soyad</th><th>Telefon</th><th>E-posta</th><th style="text-align:right">İşlem</th></tr></thead>
      <tbody>
      <?php foreach($rows as $r): ?>
        <tr>
          <td>#<?php echo (int)$r['id'];?></td>
          <td><?php echo h($r['ad']);?></td>
          <td><?php echo h($r['soyad']);?></td>
          <td class="muted"><?php echo h($r['telefon']??'');?></td>
          <td class="muted"><?php echo h($r['eposta']??'');?></td>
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
        <tr><td colspan="6" class="muted">Kayıt yok.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
