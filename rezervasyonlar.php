rezervasyonlar.php
<?php
require_once __DIR__.'/auth.php';
require_login();
$pdo = db();

/* ===== ŞEMA: rezervasyonlar ===== */
$pdo->exec("
CREATE TABLE IF NOT EXISTS rezervasyonlar (
  id INT AUTO_INCREMENT PRIMARY KEY,
  arac_id INT NOT NULL,
  musteri_id INT NOT NULL,
  baslangic DATE NOT NULL,
  bitis DATE NOT NULL,
  gun_sayisi INT NOT NULL DEFAULT 1,
  gunluk_ucret DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  toplam_tutar DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  durum ENUM('Taslak','Onaylandı','İptal','Tamamlandı') NOT NULL DEFAULT 'Taslak',
  aciklama TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (arac_id), INDEX (musteri_id), INDEX (baslangic), INDEX (bitis)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

function flash_redirect($msg){ header("Location: ".$_SERVER['PHP_SELF']."?m=".urlencode($msg)); exit; }
$flash = $_GET['m'] ?? "";

/* Yardımcılar */
function days_inclusive(string $s, string $e): int {
  $sd=strtotime($s); $ed=strtotime($e); if($sd===false||$ed===false) return 0;
  return max(0, (int)floor(($ed-$sd)/86400)+1);
}
function overlap_exists(PDO $pdo, int $aid, string $s, string $e, ?int $exclude=null): bool {
  $sql="SELECT COUNT(*) FROM rezervasyonlar
        WHERE arac_id=:aid AND durum IN ('Taslak','Onaylandı')
          AND NOT (bitis < :s OR baslangic > :e)";
  if ($exclude) $sql.=" AND id<>:ex";
  $st=$pdo->prepare($sql);
  $st->bindValue(':aid',$aid,PDO::PARAM_INT);
  $st->bindValue(':s',$s); $st->bindValue(':e',$e);
  if ($exclude) $st->bindValue(':ex',$exclude,PDO::PARAM_INT);
  $st->execute();
  return (int)$st->fetchColumn() > 0;
}

/* POST */
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!csrf_verify($_POST['csrf'] ?? '')) flash_redirect("CSRF doğrulaması başarısız.");

  if (isset($_POST['save'])) {
    $id = ctype_digit($_POST['id'] ?? '') ? (int)$_POST['id'] : null;
    $arac_id=(int)($_POST['arac_id']??0);
    $musteri_id=(int)($_POST['musteri_id']??0);
    $bas = trim($_POST['baslangic']??'');
    $bit = trim($_POST['bitis']??'');
    $ucret=(float)($_POST['gunluk_ucret']??0);
    $durum=$_POST['durum']??'Taslak';
    $aciklama=trim($_POST['aciklama']??'');

    if(!$arac_id||!$musteri_id||!$bas||!$bit) flash_redirect("Zorunlu alanlar eksik.");
    if(strtotime($bit) < strtotime($bas)) flash_redirect("Bitiş tarihi başlangıçtan önce olamaz.");

    $gun = days_inclusive($bas,$bit);
    if ($gun<=0) flash_redirect("Gün sayısı hesaplanamadı.");

    if ($ucret<=0) {
      $q=$pdo->prepare("SELECT gunluk_ucret FROM araclar WHERE id=:id");
      $q->execute([':id'=>$arac_id]);
      $ucret = (float)$q->fetchColumn();
    }
    $toplam = round($gun*$ucret,2);

    if (overlap_exists($pdo,$arac_id,$bas,$bit,$id)) {
      flash_redirect("Bu tarihlerde aynı araç için başka rezervasyon var.");
    }

    if ($id) {
      $st=$pdo->prepare("UPDATE rezervasyonlar SET
        arac_id=:a,musteri_id=:m,baslangic=:s,bitis=:e,gun_sayisi=:g,gunluk_ucret=:u,toplam_tutar=:t,durum=:d,aciklama=:c
        WHERE id=:id");
      $st->execute([':a'=>$arac_id,':m'=>$musteri_id,':s'=>$bas,':e'=>$bit,':g'=>$gun,':u'=>$ucret,':t'=>$toplam,':d'=>$durum,':c'=>$aciklama,':id'=>$id]);
      flash_redirect("Rezervasyon güncellendi (#{$id}).");
    } else {
      $st=$pdo->prepare("INSERT INTO rezervasyonlar (arac_id,musteri_id,baslangic,bitis,gun_sayisi,gunluk_ucret,toplam_tutar,durum,aciklama)
        VALUES (:a,:m,:s,:e,:g,:u,:t,:d,:c)");
      $st->execute([':a'=>$arac_id,':m'=>$musteri_id,':s'=>$bas,':e'=>$bit,':g'=>$gun,':u'=>$ucret,':t'=>$toplam,':d'=>$durum,':c'=>$aciklama]);
      $newId=(int)$pdo->lastInsertId();
      flash_redirect("Rezervasyon eklendi (#{$newId}).");
    }
  }

  if (isset($_POST['delete']) && ctype_digit($_POST['id'] ?? '')) {
    if (!is_admin()) flash_redirect("Silme yetkiniz yok.");
    $id=(int)$_POST['id'];
    $pdo->prepare("DELETE FROM rezervasyonlar WHERE id=:id")->execute([':id'=>$id]);
    flash_redirect("Rezervasyon silindi (#{$id}).");
  }

  if (isset($_POST['set_status']) && ctype_digit($_POST['id'] ?? '')) {
    $id=(int)$_POST['id']; $to=$_POST['to'] ?? 'Taslak';
    $pdo->prepare("UPDATE rezervasyonlar SET durum=:d WHERE id=:id")->execute([':d'=>$to,':id'=>$id]);

    if ($to==='Tamamlandı' && isset($_POST['create_report'])) {
      $r = $pdo->prepare("SELECT r.*, a.marka,a.model,a.yil, m.ad,m.soyad
                          FROM rezervasyonlar r
                          LEFT JOIN araclar a ON a.id=r.arac_id
                          LEFT JOIN musteriler m ON m.id=r.musteri_id
                          WHERE r.id=:id");
      $r->execute([':id'=>$id]); $row=$r->fetch();
      if ($row) {
        $arac_adi=trim(($row['marka']??'').' '.($row['model']??'').' '.($row['yil']??''));
        $musteri_adi=trim(($row['ad']??'').' '.($row['soyad']??''));
        $ins=$pdo->prepare("INSERT INTO raporlar (tarih,arac_id,arac_adi,musteri_id,musteri_adi,toplam_tutar,durum)
                            VALUES (:t,:aid,:aa,:mid,:ma,:tt,'Tamamlandı')");
        $ins->execute([
          ':t'=>$row['bitis'], ':aid'=>$row['arac_id'], ':aa'=>$arac_adi,
          ':mid'=>$row['musteri_id'], ':ma'=>$musteri_adi, ':tt'=>$row['toplam_tutar']
        ]);
        flash_redirect("Durum güncellendi (Tamamlandı) ve rapor oluşturuldu (#".$pdo->lastInsertId().").");
      }
    }
    flash_redirect("Durum güncellendi: {$to}.");
  }
}

/* Filtreler */
$sd=$_GET['sd']??''; $ed=$_GET['ed']??''; $aid=$_GET['aid']??''; $mid=$_GET['mid']??''; $state=$_GET['state']??'';

$where=[]; $p=[];
if($sd!==''){ $where[]="r.baslangic>=:sd"; $p[':sd']=$sd; }
if($ed!==''){ $where[]="r.bitis<=:ed"; $p[':ed']=$ed; }
if($aid!==''){ $where[]="r.arac_id=:aid"; $p[':aid']=$aid; }
if($mid!==''){ $where[]="r.musteri_id=:mid"; $p[':mid']=$mid; }
if($state!==''){ $where[]="r.durum=:st"; $p[':st']=$state; }

$sql="SELECT r.*,
             CONCAT(a.marka,' ',a.model,' ',a.yil) AS arac_adi,
             CONCAT(m.ad,' ',m.soyad) AS musteri_adi
      FROM rezervasyonlar r
      LEFT JOIN araclar a ON a.id=r.arac_id
      LEFT JOIN musteriler m ON m.id=r.musteri_id
      ".($where?"WHERE ".implode(' AND ',$where):"")."
      ORDER BY r.baslangic DESC, r.id DESC";
$st=$pdo->prepare($sql); $st->execute($p); $rows=$st->fetchAll();

$pickCars=$pdo->query("SELECT id, CONCAT(marka,' ',model,' ',yil) AS ad FROM araclar ORDER BY ad")->fetchAll();
$pickCusts=$pdo->query("SELECT id, CONCAT(ad,' ',soyad) AS ad FROM musteriler ORDER BY ad")->fetchAll();
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Rezervasyonlar • RentACars</title>
<style>
:root{--card:#111827;--text:#f8fafc;--muted:#94a3b8;--accent:#22c55e;--danger:#ef4444;--warn:#f59e0b}
*{box-sizing:border-box} body{margin:0;background:#0b1020;color:var(--text);font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif}
.container{max-width:1200px;margin:32px auto;padding:0 16px}
.card{background:var(--card);border:1px solid rgba(255,255,255,.06);border-radius:16px;padding:16px}
h1{margin:0 0 12px}.muted{color:var(--muted);font-size:12px}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.12);background:#0b1224;color:#fff;text-decoration:none;cursor:pointer}
.btn-primary{background:var(--accent);border:none;color:#052e12}
.btn-danger{background:transparent;border-color:rgba(239,68,68,.5);color:#fecaca}
input,select,textarea{background:#0b1224;color:#f8fafc;border:1px solid rgba(255,255,255,.12);border-radius:10px;padding:10px 12px;width:100%}
.grid{display:grid;grid-template-columns:1fr auto auto;gap:8px;align-items:center}
.row{display:grid;grid-template-columns:repeat(6,1fr);gap:8px}
.table-wrap{margin-top:12px}
table{width:100%;border-collapse:collapse}
th,td{padding:10px;border-bottom:1px solid rgba(255,255,255,.08)} th{color:var(--muted);text-align:left}
.chip{padding:6px 10px;border-radius:999px;font-size:12px;font-weight:700;border:1px solid rgba(255,255,255,.12);display:inline-block}
.chip.ok{background:rgba(34,197,94,.15);color:#22c55e;border-color:rgba(34,197,94,.35)}
.chip.warn{background:rgba(245,158,11,.15);color:#f59e0b;border-color:rgba(245,158,11,.35)}
.chip.err{background:rgba(239,68,68,.15);color:#ef4444;border-color:rgba(239,68,68,.35)}
.flash{background:#0b1224;border:1px solid rgba(34,197,94,.35);color:#22c55e;padding:10px 12px;border-radius:10px;margin:12px 0}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}
@media (max-width:960px){.row{grid-template-columns:repeat(2,1fr)}}
</style>
<script>
function setDaysAndTotal(){
  const s=document.querySelector('[name="baslangic"]').value;
  const e=document.querySelector('[name="bitis"]').value;
  const u=parseFloat(document.querySelector('[name="gunluk_ucret"]').value||"0");
  if(!s||!e) return;
  const sd=new Date(s+"T00:00:00"), ed=new Date(e+"T00:00:00");
  const diff=Math.floor((ed - sd)/86400000)+1;
  document.getElementById('gun_sayisi_view').textContent = diff>0?diff:'—';
  if(u>0 && diff>0){
    document.getElementById('toplam_view').textContent = (diff*u).toFixed(2)+' ₺';
  }
}
</script>
</head>
<body>
<div class="container">

  <div class="topbar">
    <div style="display:flex;gap:8px;align-items:center;">
      <a class="btn" href="/rentacars/reports.php">← Raporlar</a>
      <a class="btn" href="/rentacars/araclar.php">Araçlar</a>
      <a class="btn" href="/rentacars/musteriler.php">Müşteriler</a>
    </div>
    <div style="display:flex;gap:8px;align-items:center;">
      <span class="muted">Merhaba <strong><?php echo h($_SESSION['uname']??''); ?></strong></span>
      <a class="btn" href="/rentacars/logout.php">Çıkış</a>
    </div>
  </div>

  <h1>Rezervasyonlar</h1>
  <p class="muted">Aynı araç için tarih çakışmaları otomatik engellenir. Tamamlanan rezervasyondan rapor oluşturabilirsiniz.</p>
  <?php if($flash): ?><div class="flash"><?php echo h($flash); ?></div><?php endif; ?>

  <!-- Yeni / Düzenle Formu -->
  <div class="card">
    <h3 style="margin-top:0">Yeni / Düzenle</h3>
    <form method="post" class="row" oninput="setDaysAndTotal()">
      <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
      <input type="hidden" name="id" value="">
      <input type="hidden" name="save" value="1">

      <div>
        <label>Araç</label>
        <select name="arac_id" required>
          <option value="">Seçin…</option>
          <?php foreach($pickCars as $c): ?>
            <option value="<?php echo (int)$c['id'];?>"><?php echo h($c['ad']);?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Müşteri</label>
        <select name="musteri_id" required>
          <option value="">Seçin…</option>
          <?php foreach($pickCusts as $m): ?>
            <option value="<?php echo (int)$m['id'];?>"><?php echo h($m['ad']);?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Başlangıç</label>
        <input type="date" name="baslangic" value="<?php echo date('Y-m-d');?>" required>
      </div>
      <div>
        <label>Bitiş</label>
        <input type="date" name="bitis" value="<?php echo date('Y-m-d',strtotime('+1 day'));?>" required>
      </div>

      <div>
        <label>Günlük Ücret (₺)</label>
        <input type="number" name="gunluk_ucret" step="0.01" placeholder="Araçtan otomatik çekilir">
      </div>

      <div>
        <label>Durum</label>
        <select name="durum">
          <option>Taslak</option>
          <option>Onaylandı</option>
          <option>İptal</option>
          <option>Tamamlandı</option>
        </select>
      </div>

      <div style="grid-column:1/-1">
        <label>Açıklama</label>
        <textarea name="aciklama" rows="2" placeholder="Opsiyonel"></textarea>
      </div>

      <div style="grid-column:1/-1;display:flex;gap:12px;align-items:center;justify-content:flex-end">
        <div class="muted">Gün: <strong id="gun_sayisi_view">—</strong> • Toplam: <strong id="toplam_view">—</strong></div>
        <button class="btn btn-primary" type="submit">Kaydet</button>
      </div>
    </form>
  </div>

  <!-- Filtre -->
  <form method="get" class="card" style="margin-top:12px;">
    <div class="row">
      <div><label>Başlangıç (>=)</label><input type="date" name="sd" value="<?php echo h($sd); ?>"></div>
      <div><label>Bitiş (<=)</label><input type="date" name="ed" value="<?php echo h($ed); ?>"></div>
      <div>
        <label>Araç</label>
        <select name="aid"><option value="">Tümü</option>
          <?php foreach($pickCars as $c): ?>
            <option value="<?php echo (int)$c['id'];?>" <?php echo ($aid!=='' && (int)$aid===(int)$c['id'])?'selected':''; ?>>
              <?php echo h($c['ad']);?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Müşteri</label>
        <select name="mid"><option value="">Tümü</option>
          <?php foreach($pickCusts as $m): ?>
            <option value="<?php echo (int)$m['id'];?>" <?php echo ($mid!=='' && (int)$mid===(int)$m['id'])?'selected':''; ?>>
              <?php echo h($m['ad']);?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Durum</label>
        <select name="state">
          <option value="">Tümü</option>
          <?php foreach(['Taslak','Onaylandı','İptal','Tamamlandı'] as $st){ $sel=$state===$st?'selected':''; echo "<option $sel>".h($st)."</option>"; } ?>
        </select>
      </div>
      <div style="display:flex;align-items:flex-end;gap:8px">
        <button class="btn btn-primary" type="submit">Filtrele</button>
        <a class="btn" href="<?php echo h($_SERVER['PHP_SELF']); ?>">Temizle</a>
      </div>
    </div>
  </form>

  <!-- Liste -->
  <div class="card table-wrap" style="margin-top:12px;">
    <h3 style="margin-top:0">Rezervasyon Listesi</h3>
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Araç</th><th>Müşteri</th><th>Başlangıç</th><th>Bitiş</th>
          <th style="text-align:right">Gün</th><th style="text-align:right">Günlük ₺</th><th style="text-align:right">Toplam ₺</th>
          <th>Durum</th><th style="text-align:right">İşlem</th>
        </tr>
      </thead>
      <tbody>
      <?php if(!$rows): ?>
        <tr><td colspan="10" class="muted">Kayıt yok.</td></tr>
      <?php else: foreach($rows as $r): 
        $chip = $r['durum']==='Onaylandı'?'ok':($r['durum']==='Taslak'?'warn':($r['durum']==='İptal'?'err':'ok'));
      ?>
        <tr>
          <td>#<?php echo (int)$r['id']; ?></td>
          <td><?php echo h($r['arac_adi'] ?: ('Araç #'.$r['arac_id'])); ?></td>
          <td><?php echo h($r['musteri_adi'] ?: ('Müşteri #'.$r['musteri_id'])); ?></td>
          <td><?php echo h($r['baslangic']); ?></td>
          <td><?php echo h($r['bitis']); ?></td>
          <td style="text-align:right"><?php echo (int)$r['gun_sayisi']; ?></td>
          <td style="text-align:right"><?php echo number_format((float)$r['gunluk_ucret'],2,',','.'); ?></td>
          <td style="text-align:right"><?php echo number_format((float)$r['toplam_tutar'],2,',','.'); ?></td>
          <td><span class="chip <?php echo $chip; ?>"><?php echo h($r['durum']); ?></span></td>
          <td style="text-align:right;white-space:nowrap;display:flex;gap:6px;justify-content:flex-end">

            <button class="btn" type="button" onclick="
              (function(){
                const f=document.querySelector('form[method=post].row')||document.querySelector('.card form.row');
                f.querySelector('[name=id]').value = '<?php echo (int)$r['id']; ?>';
                f.querySelector('[name=arac_id]').value = '<?php echo (int)$r['arac_id']; ?>';
                f.querySelector('[name=musteri_id]').value = '<?php echo (int)$r['musteri_id']; ?>';
                f.querySelector('[name=baslangic]').value = '<?php echo h($r['baslangic']); ?>';
                f.querySelector('[name=bitis]').value = '<?php echo h($r['bitis']); ?>';
                f.querySelector('[name=gunluk_ucret]').value = '<?php echo (float)$r['gunluk_ucret']; ?>';
                f.querySelector('[name=durum]').value = '<?php echo h($r['durum']); ?>';
                f.querySelector('[name=aciklama]').value = <?php echo json_encode($r['aciklama']); ?>;
                window.scrollTo({top:0,behavior:'smooth'}); setDaysAndTotal();
              })();
            ">Düzenle</button>

            <form method="post" style="display:inline">
              <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
              <input type="hidden" name="set_status" value="1">
              <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
              <input type="hidden" name="to" value="<?php echo $r['durum']==='Onaylandı'?'Taslak':'Onaylandı'; ?>">
              <button class="btn" type="submit"><?php echo $r['durum']==='Onaylandı'?'Taslak Yap':'Onayla'; ?></button>
            </form>

            <form method="post" style="display:inline">
              <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
              <input type="hidden" name="set_status" value="1">
              <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
              <input type="hidden" name="to" value="İptal">
              <button class="btn btn-danger" type="submit">İptal</button>
            </form>

            <form method="post" style="display:inline">
              <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
              <input type="hidden" name="set_status" value="1">
              <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
              <input type="hidden" name="to" value="Tamamlandı">
              <label class="muted" style="margin-right:6px"><input type="checkbox" name="create_report" value="1"> rapor</label>
              <button class="btn" type="submit">Tamamlandı</button>
            </form>

            <?php if(is_admin()): ?>
            <form method="post" style="display:inline" onsubmit="return confirm('Silinsin mi?');">
              <input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>">
              <input type="hidden" name="delete" value="1">
              <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
              <button class="btn" type="submit">Sil</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
