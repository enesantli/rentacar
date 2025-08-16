araclar_export_print.php
<?php
// htdocs/rentacars/araclar_export_print.php
session_start();
if (empty($_SESSION['admin_logged_in'])) { http_response_code(403); exit("Yetkisiz erişim"); }
require_once __DIR__ . "/baglan.php";

/* Ortak yardımcı */
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fmt_money($n){ return number_format((float)$n, 2, ',', '.'); }

/* Mod tespiti: POST->ids[] gelirse "seçili"; aksi halde GET filtreli */
$mode = 'filter';
$ids = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ids'])) {
  foreach ((array)$_POST['ids'] as $id) if (ctype_digit((string)$id)) $ids[] = (int)$id;
  if ($ids) $mode = 'selected';
}

/* Sıralama */
$valid_cols = ['marka','model','yil','yakit','vites','fiyat','eklenme_tarihi'];
$sort = isset($_GET['sort']) && in_array($_GET['sort'], $valid_cols, true) ? $_GET['sort'] : 'eklenme_tarihi';
$dir  = isset($_GET['dir'])  && in_array(strtolower($_GET['dir']), ['asc','desc'], true) ? strtolower($_GET['dir']) : 'desc';

/* Sorgu kur */
$params=[]; $types='';
if ($mode === 'selected') {
  $ph = implode(',', array_fill(0, count($ids), '?'));
  $types = str_repeat('i', count($ids));
  $sql = "SELECT marka, model, yil, yakit, vites, fiyat, eklenme_tarihi, resim
          FROM araclar WHERE id IN ($ph)
          ORDER BY $sort $dir";
  $stmt = $baglan->prepare($sql);
  $stmt->bind_param($types, ...$ids);
} else {
  // Filtreler
  $marka    = isset($_GET['marka']) ? trim($_GET['marka']) : '';
  $model    = isset($_GET['model']) ? trim($_GET['model']) : '';
  $yil_min  = isset($_GET['yil_min']) && $_GET['yil_min'] !== '' ? (int)$_GET['yil_min'] : '';
  $yil_max  = isset($_GET['yil_max']) && $_GET['yil_max'] !== '' ? (int)$_GET['yil_max'] : '';
  $fiyat_min= isset($_GET['fiyat_min']) && $_GET['fiyat_min'] !== '' ? (float)$_GET['fiyat_min'] : '';
  $fiyat_max= isset($_GET['fiyat_max']) && $_GET['fiyat_max'] !== '' ? (float)$_GET['fiyat_max'] : '';
  $yakit    = isset($_GET['yakit']) ? trim($_GET['yakit']) : '';
  $vites    = isset($_GET['vites']) ? trim($_GET['vites']) : '';

  $where = " WHERE 1=1 ";
  if ($marka !== "")     { $where .= " AND marka LIKE ?"; $params[]="%$marka%"; $types.="s"; }
  if ($model !== "")     { $where .= " AND model LIKE ?"; $params[]="%$model%"; $types.="s"; }
  if ($yil_min !== "")   { $where .= " AND yil >= ?";     $params[]=$yil_min;   $types.="i"; }
  if ($yil_max !== "")   { $where .= " AND yil <= ?";     $params[]=$yil_max;   $types.="i"; }
  if ($fiyat_min !== "") { $where .= " AND fiyat >= ?";   $params[]=$fiyat_min; $types.="d"; }
  if ($fiyat_max !== "") { $where .= " AND fiyat <= ?";   $params[]=$fiyat_max; $types.="d"; }
  if ($yakit !== "")     { $where .= " AND yakit = ?";    $params[]=$yakit;     $types.="s"; }
  if ($vites !== "")     { $where .= " AND vites = ?";    $params[]=$vites;     $types.="s"; }

  $sql = "SELECT marka, model, yil, yakit, vites, fiyat, eklenme_tarihi, resim
          FROM araclar $where ORDER BY $sort $dir";
  $stmt = $baglan->prepare($sql);
  if ($types!=='') $stmt->bind_param($types, ...$params);
}

/* Çek */
$stmt->execute();
$res = $stmt->get_result();
$rows = [];
while($r=$res->fetch_assoc()){ $rows[]=$r; }
$stmt->close();

/* Çıktı */
$now = date('d.m.Y H:i');
$title = ($mode==='selected') ? "Seçilen Araçlar" : "Filtreli Araç Listesi";
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title><?php echo h($title); ?> — Çıktı</title>
<style>
  @media print { .no-print{ display:none !important; } }
  :root{ --ink:#111; --muted:#6b7280; --border:#e5e7eb; }
  body{ font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu; color:var(--ink); margin:24px; }
  .head{ display:flex; justify-content:space-between; gap:12px; align-items:flex-start; }
  .head h1{ font-size:20px; margin:0 0 6px; }
  .meta{ color:var(--muted); font-size:12px; }
  .filters{ margin-top:6px; font-size:12px; color:#374151; }
  .btn{ padding:8px 10px; border:1px solid var(--border); border-radius:8px; background:#fff; cursor:pointer; }
  table{ width:100%; border-collapse:collapse; margin-top:14px; font-size:12px; }
  th,td{ border:1px solid var(--border); padding:8px; text-align:left; vertical-align:top; }
  th{ background:#f8fafc; }
  .num{ text-align:right; white-space:nowrap; }
  .thumb{ width:60px; height:40px; object-fit:cover; border:1px solid var(--border); border-radius:4px; }
  .footer{ margin-top:14px; font-size:11px; color:var(--muted); display:flex; justify-content:space-between; }
  @page{ size:A4; margin:16mm; }
  .brand{ font-weight:700; }
</style>
</head>
<body onload="window.print()">
  <div class="head">
    <div>
      <h1><?php echo h($title); ?></h1>
      <div class="meta">Tarih: <?php echo h($now); ?> • Kullanıcı: <?php echo h($_SESSION['admin_username'] ?? ''); ?></div>
      <?php if($mode==='selected'): ?>
        <div class="filters">Seçili kayıt sayısı: <strong><?php echo count($rows); ?></strong></div>
      <?php else: ?>
        <div class="filters">Sıralama: <strong><?php echo h($sort.' '.$dir); ?></strong></div>
      <?php endif; ?>
    </div>
    <div class="no-print">
      <button class="btn" onclick="window.print()">Yazdır / PDF</button>
      <button class="btn" onclick="history.back()">Geri</button>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th>Görsel</th>
        <th>Marka / Model</th>
        <th>Yıl</th>
        <th>Yakıt</th>
        <th>Vites</th>
        <th class="num">Fiyat (₺/gün)</th>
        <th>Eklenme</th>
      </tr>
    </thead>
    <tbody>
      <?php if(empty($rows)): ?>
        <tr><td colspan="7">Kayıt bulunamadı.</td></tr>
      <?php else: foreach($rows as $r): ?>
        <tr>
          <td>
            <?php
              $p = __DIR__ . "/uploads/" . ($r['resim'] ?? '');
              if (!empty($r['resim']) && is_file($p)) {
                echo '<img class="thumb" src="uploads/'.h($r['resim']).'" alt="">';
              } else {
                echo '<span style="color:#9ca3af">—</span>';
              }
            ?>
          </td>
          <td><span class="brand"><?php echo h($r['marka']); ?></span> <?php echo h($r['model']); ?></td>
          <td><?php echo h($r['yil']); ?></td>
          <td><?php echo h($r['yakit']); ?></td>
          <td><?php echo h($r['vites']); ?></td>
          <td class="num"><?php echo fmt_money($r['fiyat']); ?></td>
          <td><?php echo h($r['eklenme_tarihi']); ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>

  <div class="footer">
    <div>Toplam: <strong><?php echo count($rows); ?></strong> kayıt</div>
    <div>© <?php echo date('Y'); ?> RentACars</div>
  </div>
</body>
</html>
