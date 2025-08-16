arac_takvim.php
<?php
// htdocs/rentacars/arac_takvim.php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
require_once __DIR__ . "/baglan.php";

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* Araç listesi */
$carsRes = $baglan->query("SELECT id, marka, model FROM araclar ORDER BY marka, model");
$cars = [];
while($row = $carsRes->fetch_assoc()) $cars[] = $row;
if (!$cars) { die("Önce araç ekleyin."); }

/* Parametreler */
$arac_id = isset($_GET['arac_id']) && ctype_digit($_GET['arac_id']) ? (int)$_GET['arac_id'] : (int)$cars[0]['id'];
$year    = isset($_GET['y']) && ctype_digit($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
$month   = isset($_GET['m']) && ctype_digit($_GET['m']) ? (int)$_GET['m'] : (int)date('n');
if ($month < 1 || $month > 12) { $month = (int)date('n'); }

/* Ay sınırları */
$firstDay = new DateTime(sprintf('%04d-%02d-01', $year, $month));
$firstNext = (clone $firstDay)->modify('first day of next month');
$lastDay = (clone $firstNext)->modify('-1 day');
$daysInMonth = (int)$lastDay->format('j');

/* Önceki/sonraki ay linkleri */
$prev = (clone $firstDay)->modify('-1 month');
$next = (clone $firstDay)->modify('+1 month');

function keep($extra) {
  $base = $_GET;
  foreach($extra as $k=>$v) $base[$k]=$v;
  return h('?'.http_build_query($base));
}

/* Ay içini kesişen rezervasyonlar (pending+confirmed) */
$sql = "SELECT r.id, r.musteri_adsoyad, r.alis_tarih, r.iade_tarih, r.durum
        FROM rezervasyonlar r
        WHERE r.arac_id=?
          AND NOT (r.iade_tarih <= ? OR r.alis_tarih >= ?)
        ORDER BY r.alis_tarih";
$st = $baglan->prepare($sql);
$startStr = $firstDay->format('Y-m-d');
$endStr = $firstNext->format('Y-m-d');
$st->bind_param("iss", $arac_id, $startStr, $endStr);
$st->execute();
$res = $st->get_result();
$rez = [];
while($r = $res->fetch_assoc()) $rez[] = $r;
$st->close();

/* Gün -> o gün taşan rezervasyonlar */
$byDay = []; // Y-m-d => [rez...]
for ($d=1; $d<=$daysInMonth; $d++) {
  $k = sprintf('%04d-%02d-%02d', $year, $month, $d);
  $byDay[$k] = [];
}
foreach($rez as $r){
  $a = new DateTime($r['alis_tarih']);
  $i = new DateTime($r['iade_tarih']); // iade günü dahil DEĞİL (gece 00:00)
  $cur = max($a, $firstDay);
  $end = min($i, $firstNext);
  while($cur < $end){
    $key = $cur->format('Y-m-d');
    if (isset($byDay[$key])) $byDay[$key][] = $r;
    $cur->modify('+1 day');
  }
}

/* Doluluk (confirmed günleri) */
$occupiedDays = 0;
foreach($byDay as $k=>$items){
  $hasConfirmed = false;
  foreach($items as $it){ if ($it['durum']==='confirmed') { $hasConfirmed = true; break; } }
  if ($hasConfirmed) $occupiedDays++;
}
$occRate = $daysInMonth>0 ? round($occupiedDays*100/$daysInMonth, 1) : 0.0;

/* Seçili aracın adı */
$carName = '';
foreach($cars as $c){ if((int)$c['id'] === $arac_id){ $carName = $c['marka'].' '.$c['model']; break; } }

/* Takvim haftaları (Pzt başlangıç) */
$startWeekday = (int)$firstDay->format('N'); // 1=Pzt...7=Paz
$weeks = [];
$week = [];
// Boşluklar
for ($i=1; $i<$startWeekday; $i++) $week[] = null;
for ($d=1; $d<=$daysInMonth; $d++){
  $week[] = $d;
  if (count($week) === 7){
    $weeks[] = $week;
    $week = [];
  }
}
if ($week) { while(count($week)<7) $week[] = null; $weeks[] = $week; }

?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Takvim — <?php echo h($carName); ?></title>
<link rel="stylesheet" href="style.css">
<style>
  body{background:#f8fafc;margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto}
  .wrap{max-width:1200px;margin:24px auto;padding:0 16px}
  .head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap}
  .title{font-size:22px;font-weight:700}
  .muted{color:#6b7280}
  .toolbar{display:flex;gap:8px;flex-wrap:wrap}
  .btn{padding:8px 10px;border:none;border-radius:10px;cursor:pointer}
  .btn-outline{background:#fff;color:#2563eb;border:1px solid #2563eb}
  .btn-primary{background:#2563eb;color:#fff}
  .card{background:#fff;border:1px solid #eee;border-radius:14px;padding:14px;margin-top:12px}
  .controls{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
  .controls select{padding:8px;border:1px solid #e5e7eb;border-radius:8px;background:#fff}
  .legend{display:flex;gap:8px;flex-wrap:wrap;font-size:12px}
  .tag{padding:2px 8px;border:1px solid #ddd;border-radius:999px}
  .tag.pending{background:#fff7ed;border-color:#fed7aa;color:#9a3412}
  .tag.confirmed{background:#ecfdf5;border-color:#a7f3d0;color:#065f46}
  .tag.cancelled{background:#fef2f2;border-color:#fecaca;color:#991b1b}
  .grid{width:100%;border-collapse:collapse;margin-top:10px}
  .grid th,.grid td{border:1px solid #eee;padding:8px;vertical-align:top}
  .grid th{background:#f6f6f8}
  .dayhead{display:flex;justify-content:space-between;align-items:center}
  .dnum{font-weight:700}
  .items{display:flex;flex-direction:column;gap:4px;margin-top:6px}
  .pill{font-size:12px;border-radius:8px;padding:4px 6px;border:1px solid #e5e7eb;display:flex;justify-content:space-between;gap:6px}
  .pill.pending{background:#fff7ed;border-color:#fed7aa;color:#9a3412}
  .pill.confirmed{background:#ecfdf5;border-color:#a7f3d0;color:#065f46}
  .pill.cancelled{background:#fef2f2;border-color:#fecaca;color:#991b1b}
  .empt{color:#9ca3af}
  .meta{display:flex;gap:10px;align-items:center}
</style>
<script>
  function go(selIdArac, selIdAy, selIdYil){
    const a = document.getElementById(selIdArac).value;
    const m = document.getElementById(selIdAy).value;
    const y = document.getElementById(selIdYil).value;
    const qs = new URLSearchParams({arac_id:a, m:m, y:y});
    window.location = 'arac_takvim.php?' + qs.toString();
  }
</script>
</head>
<body>
  <div class="wrap">
    <div class="head">
      <div>
        <div class="title">Takvim — <?php echo h($carName); ?></div>
        <div class="meta muted">
          Ay: <strong><?php echo h($firstDay->format('F Y')); ?></strong> •
          Doluluk (confirmed): <strong>%<?php echo h(number_format($occRate,1,',','.')); ?></strong> (<?php echo $occupiedDays; ?>/<?php echo $daysInMonth; ?> gün)
        </div>
      </div>
      <div class="toolbar">
        <a class="btn btn-outline" href="araclar.php">Araçlar</a>
        <a class="btn btn-outline" href="rezervasyonlar.php">Rezervasyonlar</a>
        <a class="btn btn-primary" href="rezervasyon_ekle.php?arac_id=<?php echo (int)$arac_id; ?>">+ Yeni Rezervasyon</a>
      </div>
    </div>

    <div class="card">
      <div class="controls">
        <label>Araç</label>
        <select id="sArac" onchange="go('sArac','sAy','sYil')">
          <?php foreach($cars as $c): ?>
            <option value="<?php echo (int)$c['id']; ?>" <?php if((int)$c['id']===$arac_id) echo 'selected'; ?>>
              <?php echo h($c['marka'].' '.$c['model']); ?>
            </option>
          <?php endforeach; ?>
        </select>

        <label>Ay</label>
        <select id="sAy" onchange="go('sArac','sAy','sYil')">
          <?php for($m=1;$m<=12;$m++): ?>
            <option value="<?php echo $m; ?>" <?php if($m===$month) echo 'selected'; ?>><?php echo $m; ?></option>
          <?php endfor; ?>
        </select>

        <label>Yıl</label>
        <select id="sYil" onchange="go('sArac','sAy','sYil')">
          <?php $yy=(int)date('Y'); for($y=$yy-2;$y<=$yy+2;$y++): ?>
            <option value="<?php echo $y; ?>" <?php if($y===$year) echo 'selected'; ?>><?php echo $y; ?></option>
          <?php endfor; ?>
        </select>

        <a class="btn btn-outline" href="<?php echo keep(['arac_id'=>$arac_id,'y'=>$prev->format('Y'),'m'=>$prev->format('n')]); ?>">‹ Önceki</a>
        <a class="btn btn-outline" href="<?php echo keep(['arac_id'=>$arac_id,'y'=>$next->format('Y'),'m'=>$next->format('n')]); ?>">Sonraki ›</a>

        <div style="margin-left:auto" class="legend">
          <span class="tag confirmed">confirmed</span>
          <span class="tag pending">pending</span>
          <span class="tag cancelled">cancelled</span>
        </div>
      </div>

      <table class="grid">
        <thead>
          <tr>
            <th>Pzt</th><th>Sal</th><th>Çar</th><th>Per</th><th>Cum</th><th>Cmt</th><th>Paz</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($weeks as $w): ?>
            <tr>
              <?php foreach($w as $d): ?>
                <?php if($d===null): ?>
                  <td class="empt"></td>
                <?php else:
                  $key = sprintf('%04d-%02d-%02d', $year, $month, $d);
                  $items = $byDay[$key] ?? [];
                ?>
                  <td>
                    <div class="dayhead">
                      <div class="dnum"><?php echo $d; ?></div>
                      <a href="rezervasyon_ekle.php?arac_id=<?php echo (int)$arac_id; ?>&alis_tarih=<?php echo h($key); ?>" class="muted" title="Bu güne rezervasyon başlat">+ ekle</a>
                    </div>
                    <?php if(empty($items)): ?>
                      <div class="empt" style="margin-top:6px;">—</div>
                    <?php else: ?>
                      <div class="items">
                        <?php foreach($items as $it):
                          $cls = in_array($it['durum'],['pending','confirmed','cancelled'],true) ? $it['durum'] : 'pending';
                          $nm = trim($it['musteri_adsoyad']) !== '' ? $it['musteri_adsoyad'] : 'Müşteri';
                          $nmShort = mb_substr($nm,0,20);
                        ?>
                          <div class="pill <?php echo h($cls); ?>">
                            <span><?php echo h($nmShort); ?></span>
                            <span class="muted"><?php echo h($it['durum']); ?></span>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </td>
                <?php endif; ?>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
