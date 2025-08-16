arac_uygunluk.php
<?php
// htdocs/rentacars/arac_uygunluk.php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
require_once __DIR__ . "/baglan.php";

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money_tr($n){ return number_format((float)$n, 2, ',', '.'); }

$alis = isset($_GET['alis']) ? trim($_GET['alis']) : '';
$iade = isset($_GET['iade']) ? trim($_GET['iade']) : '';
$marka = isset($_GET['marka']) ? trim($_GET['marka']) : '';
$model = isset($_GET['model']) ? trim($_GET['model']) : '';
$yakit = isset($_GET['yakit']) ? trim($_GET['yakit']) : '';
$vites = isset($_GET['vites']) ? trim($_GET['vites']) : '';
$fiyat_max = (isset($_GET['fiyat_max']) && $_GET['fiyat_max']!=='') ? (float)$_GET['fiyat_max'] : '';

$searched = false; $err = ""; $rows = []; $days = 0;

if ($alis!=='' && $iade!=='') {
  // tarih doğrulama
  try {
    $d1 = new DateTime($alis);
    $d2 = new DateTime($iade);
    if ($d2 <= $d1) { $err = "İade tarihi alıştan sonra olmalı."; }
    else {
      $searched = true;
      $days = (int)$d1->diff($d2)->days; if ($days < 1) $days = 1;

      // Filtreler
      $where = " WHERE 1=1 ";
      $types=""; $params=[];
      if ($marka!==''){ $where.=" AND a.marka LIKE ?"; $types.="s"; $params[]="%$marka%"; }
      if ($model!==''){ $where.=" AND a.model LIKE ?"; $types.="s"; $params[]="%$model%"; }
      if ($yakit!==''){ $where.=" AND a.yakit = ?";    $types.="s"; $params[]=$yakit; }
      if ($vites!==''){ $where.=" AND a.vites = ?";    $types.="s"; $params[]=$vites; }
      if ($fiyat_max!==''){ $where.=" AND a.fiyat <= ?"; $types.="d"; $params[]=$fiyat_max; }

      // Uygunluk (seçilen aralığa çakışmayanlar)
      $where .= " AND NOT EXISTS (
                    SELECT 1 FROM rezervasyonlar r
                    WHERE r.arac_id = a.id
                      AND r.durum IN ('pending','confirmed')
                      AND NOT (r.iade_tarih <= ? OR r.alis_tarih >= ?)
                  )";
      $types .= "ss";
      $params[] = $alis;
      $params[] = $iade;

      $sql = "SELECT a.id, a.marka, a.model, a.yil, a.yakit, a.vites, a.fiyat, a.resim
              FROM araclar a
              $where
              ORDER BY a.fiyat ASC, a.marka ASC, a.model ASC";
      $st = $baglan->prepare($sql);
      if ($types!=='') $st->bind_param($types, ...$params);
      $st->execute();
      $res = $st->get_result();
      while($r=$res->fetch_assoc()){ $rows[]=$r; }
      $st->close();
    }
  } catch (Exception $e) { $err = "Tarih formatı hatalı."; }
}

function keep($extra=[]){ $b=$_GET; foreach($extra as $k=>$v){ $b[$k]=$v; } return h('?'.http_build_query($b)); }
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Uygun Araç Ara</title>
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
  .card{background:#fff;border:1px solid #eee;border-radius:14px;padding:14px;margin-top:12px}
  .filters{display:grid;grid-template-columns:repeat(6,minmax(150px,1fr));gap:8px}
  .filters input,.filters select{padding:8px;border:1px solid #e5e7eb;border-radius:8px}
  table{width:100%;border-collapse:collapse;margin-top:12px;background:#fff;border:1px solid #eee;border-radius:10px;overflow:hidden}
  th,td{padding:8px;border-bottom:1px solid #eee;text-align:left;vertical-align:middle}
  th{background:#f6f6f8;white-space:nowrap}
  .thumb{width:96px;height:64px;object-fit:cover;border:1px solid #eee;border-radius:8px}
  .muted{color:#6b7280;font-size:12px}
  .num{text-align:right;white-space:nowrap}
  @media(max-width:1100px){ .filters{grid-template-columns:repeat(2,minmax(160px,1fr))} }
</style>
</head>
<body>
  <div class="wrap">
    <div class="head">
      <div class="title">Uygun Araç Ara</div>
      <div class="toolbar">
        <a class="btn btn-outline" href="rezervasyonlar.php">Rezervasyonlar</a>
        <a class="btn btn-outline" href="araclar.php">Araçlar</a>
      </div>
    </div>

    <?php if($err): ?>
      <div class="card" style="border-color:#fecaca;background:#fef2f2;color:#991b1b"><?php echo h($err); ?></div>
    <?php endif; ?>

    <div class="card">
      <form class="filters" method="get" action="arac_uygunluk.php" autocomplete="off">
        <div>
          <label>Alış</label>
          <input type="date" name="alis" value="<?php echo h($alis); ?>" required>
        </div>
        <div>
          <label>İade</label>
          <input type="date" name="iade" value="<?php echo h($iade); ?>" required>
        </div>
        <div>
          <label>Marka</label>
          <input name="marka" value="<?php echo h($marka); ?>" placeholder="(opsiyonel)">
        </div>
        <div>
          <label>Model</label>
          <input name="model" value="<?php echo h($model); ?>" placeholder="(opsiyonel)">
        </div>
        <div>
          <label>Yakıt</label>
          <select name="yakit">
            <option value="">Tümü</option>
            <?php foreach(['Benzin','Dizel','Elektrik','Hibrit'] as $y): ?>
              <option value="<?php echo $y; ?>" <?php if($yakit===$y) echo 'selected'; ?>><?php echo $y; ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Vites</label>
          <select name="vites">
            <option value="">Tümü</option>
            <?php foreach(['Manuel','Otomatik'] as $v): ?>
              <option value="<?php echo $v; ?>" <?php if($vites===$v) echo 'selected'; ?>><?php echo $v; ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Max ₺/gün</label>
          <input type="number" step="0.01" name="fiyat_max" value="<?php echo h($fiyat_max); ?>">
        </div>

        <div style="grid-column:1/-1;display:flex;gap:8px;align-items:center">
          <button class="btn btn-primary" type="submit">Ara</button>
          <a class="btn btn-outline" href="arac_uygunluk.php">Temizle</a>
          <?php if($searched): ?>
            <span class="muted">Süre: <strong><?php echo $days; ?></strong> gün</span>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <?php if($searched): ?>
      <table>
        <thead>
          <tr>
            <th>Görsel</th>
            <th>Marka / Model</th>
            <th>Yıl</th>
            <th>Yakıt</th>
            <th>Vites</th>
            <th class="num">₺/gün</th>
            <th class="num">Toplam (<?php echo $days; ?>g)</th>
            <th>İşlem</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($rows)): ?>
            <tr><td colspan="8">Bu kriterlerde uygun araç bulunamadı.</td></tr>
          <?php else: foreach($rows as $r): ?>
            <tr>
              <td>
                <?php if(!empty($r['resim']) && is_file(__DIR__."/uploads/".$r['resim'])): ?>
                  <img class="thumb" src="<?php echo "uploads/".h($r['resim']); ?>" alt="">
                <?php else: ?>
                  <div style="width:96px;height:64px;border:1px dashed #ccc;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#999;">Yok</div>
                <?php endif; ?>
              </td>
              <td><strong><?php echo h($r['marka'].' '.$r['model']); ?></strong></td>
              <td><?php echo (int)$r['yil']; ?></td>
              <td><?php echo h($r['yakit']); ?></td>
              <td><?php echo h($r['vites']); ?></td>
              <td class="num"><?php echo money_tr($r['fiyat']); ?></td>
              <td class="num"><?php echo money_tr($r['fiyat'] * $days); ?></td>
              <td>
                <a class="btn btn-outline"
                   href="<?php
                     echo 'rezervasyon_ekle.php?arac_id='.(int)$r['id'].
                          '&alis_tarih='.h($alis).
                          '&iade_tarih='.h($iade);
                   ?>">Rezervasyon Oluştur</a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    <?php else: ?>
      <div class="muted" style="margin-top:8px;">Arama yapmak için tarih seçin.</div>
    <?php endif; ?>
  </div>
</body>
</html>
