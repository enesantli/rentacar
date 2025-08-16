takvim_gantt.php
<?php
// htdocs/rentacars/takvim_gantt.php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
require_once __DIR__ . "/baglan.php";

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* Parametreler */
$year  = (isset($_GET['y']) && ctype_digit($_GET['y'])) ? (int)$_GET['y'] : (int)date('Y');
$month = (isset($_GET['m']) && ctype_digit($_GET['m'])) ? (int)$_GET['m'] : (int)date('n');
if ($month<1 || $month>12) $month = (int)date('n');
$statusFilter = isset($_GET['durum']) ? trim($_GET['durum']) : ''; // '' | pending | confirmed | cancelled

/* Ay sınırları */
$firstDay  = new DateTime(sprintf('%04d-%02d-01', $year, $month));
$firstNext = (clone $firstDay)->modify('first day of next month');
$lastDay   = (clone $firstNext)->modify('-1 day');
$daysInMonth = (int)$lastDay->format('j');

$prev = (clone $firstDay)->modify('-1 month');
$next = (clone $firstDay)->modify('+1 month');

$cellPx = 28;        // hücre genişliği (px)
$laneH  = 24;        // bir şerit yüksekliği (px)
$nameColW = 260;     // sol isim kolon genişliği

/* Araçlar */
$cars = [];
$carRes = $baglan->query("SELECT id, marka, model FROM araclar ORDER BY marka, model");
while($row = $carRes->fetch_assoc()) {
  $cars[(int)$row['id']] = ['id'=>(int)$row['id'],'name'=>$row['marka'].' '.$row['model']];
}
if (!$cars) { die("Önce araç ekleyin."); }

/* Ay içinde kesişen rezervasyonlar (iade_tarih dahil değil) */
$startStr = $firstDay->format('Y-m-d');
$endStr   = $firstNext->format('Y-m-d');

$sql = "SELECT r.id, r.arac_id, r.musteri_adsoyad, r.alis_tarih, r.iade_tarih, r.durum
        FROM rezervasyonlar r
        WHERE NOT (r.iade_tarih <= ? OR r.alis_tarih >= ?)";
$params = [$startStr, $endStr];
$types  = "ss";
if ($statusFilter !== '' && in_array($statusFilter, ['pending','confirmed','cancelled'], true)) {
  $sql .= " AND r.durum = ?";
  $params[] = $statusFilter;
  $types   .= "s";
}
$sql .= " ORDER BY r.arac_id, r.alis_tarih";

$st = $baglan->prepare($sql);
$st->bind_param($types, ...$params);
$st->execute();
$res = $st->get_result();

/* Rezervasyonları araçlara grupla ve şerit ata (çakışmayan lane) */
$byCar = []; // car_id => [bars=>[...], lanes=>N]
while($r = $res->fetch_assoc()){
  $carId = (int)$r['arac_id'];
  if (!isset($cars[$carId])) continue;

  // Görünen aralık: [from, to) iade dahil değil
  $from = new DateTime($r['alis_tarih']);
  $to   = new DateTime($r['iade_tarih']);
  if ($to <= $firstDay || $from >= $firstNext) continue;

  if ($from < $firstDay) $from = clone $firstDay;
  if ($to   > $firstNext) $to   = clone $firstNext;

  // piksel konumu/uzunluğu
  $startIdx = (int)((int)$from->format('d')); // 1..days
  $endIdxEx = (int)((int)$to->format('d'));   // exclusive gün index (aynı ayda ise)
  // Eğer to ay sonrasına taştıysa endIdxEx = daysInMonth+1 olur:
  if ((int)$to->format('m') != $month) $endIdxEx = $daysInMonth + 1;
  if ((int)$from->format('m') != $month) $startIdx = 1;

  $startPx = ($startIdx - 1) * $cellPx;
  $daysLen = max(1, $endIdxEx - $startIdx);
  $widthPx = $daysLen * $cellPx - 4; // -4 görsel boşluk

  $bar = [
    'id'   => (int)$r['id'],
    'name' => trim($r['musteri_adsoyad']) !== '' ? $r['musteri_adsoyad'] : 'Müşteri',
    'durum'=> $r['durum'],
    'left' => $startPx,
    'width'=> $widthPx,
    'from' => $from->format('Y-m-d'),
    'to'   => $to->format('Y-m-d'),
  ];

  $byCar[$carId]['bars'][] = $bar;
}

/* Şerit yerleşimi (greedy lane assignment) */
foreach($byCar as $cid => $data){
  $bars = $data['bars'];
  usort($bars, function($a,$b){ return strcmp($a['from'], $b['from']); });
  $lanes = []; // laneIndex => laneEndLeftPx (son barın bitiş px)
  foreach($bars as &$b){
    $placed = false;
    for($i=0; $i<count($lanes); $i++){
      if ($b['left'] >= $lanes[$i]) { // çakışmıyor
        $b['lane'] = $i;
        $lanes[$i] = $b['left'] + $b['width'] + 4; // ufak boşluk
        $placed = true; break;
      }
    }
    if (!$placed){
      $b['lane'] = count($lanes);
      $lanes[] = $b['left'] + $b['width'] + 4;
    }
  }
  $byCar[$cid]['bars'] = $bars;
  $byCar[$cid]['lanes'] = max(1, count($lanes));
}

/* Yardımcılar */
function keep($extra=[]){
  $b = $_GET;
  foreach($extra as $k=>$v){ $b[$k]=$v; }
  return h('?'.http_build_query($b));
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Gantt — Tüm Araçlar (<?php echo h($firstDay->format('F Y')); ?>)</title>
<link rel="stylesheet" href="style.css">
<style>
  :root{
    --nameW: <?php echo $nameColW; ?>px;
    --cellW: <?php echo $cellPx; ?>px;
  }
  body{background:#f8fafc;margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto}
  .wrap{max-width:100%;margin:16px auto}
  .head{max-width:1200px;margin:0 auto 8px;padding:0 16px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center}
  .title{font-size:22px;font-weight:700}
  .toolbar{display:flex;gap:8px;flex-wrap:wrap}
  .btn{padding:8px 10px;border:none;border-radius:10px;cursor:pointer}
  .btn-outline{background:#fff;color:#2563eb;border:1px solid #2563eb}
  .btn-primary{background:#2563eb;color:#fff}
  .controls{max-width:1200px;margin:0 auto 8px;padding:0 16px;display:flex;gap:8px;align-items:center;flex-wrap:wrap}
  .controls select{padding:8px;border:1px solid #e5e7eb;border-radius:8px;background:#fff}
  .legend{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap;font-size:12px}
  .tag{padding:2px 8px;border:1px solid #ddd;border-radius:999px}
  .tag.pending{background:#fff7ed;border-color:#fed7aa;color:#9a3412}
  .tag.confirmed{background:#ecfdf5;border-color:#a7f3d0;color:#065f46}
  .tag.cancelled{background:#fef2f2;border-color:#fecaca;color:#991b1b}

  .board{border-top:1px solid #e5e7eb;border-bottom:1px solid #e5e7eb;background:#fff}
  .header, .row{display:flex;position:relative}
  .name{flex:0 0 var(--nameW); border-right:1px solid #eee; padding:8px; background:#f8fafc}
  .timeline{overflow-x:auto; -webkit-overflow-scrolling:touch; flex:1}
  .days{display:flex; position:relative}
  .day{width:var(--cellW); flex:0 0 var(--cellW); border-left:1px solid #f1f1f3; text-align:center; font-size:12px; padding:4px 0; color:#374151}
  .day.weekend{background:#fafafa}
  .day.today{outline:2px solid #2563eb; outline-offset:-2px; background:#eef2ff}
  .row .name{border-top:1px solid #eee}
  .laneWrap{position:relative; border-top:1px solid #f3f4f6}
  .bar{position:absolute; height:20px; border-radius:6px; padding:2px 6px; display:flex; align-items:center; gap:6px; overflow:hidden; white-space:nowrap; border:1px solid #e5e7eb; font-size:12px}
  .bar.pending{background:#fff7ed; border-color:#fed7aa; color:#9a3412}
  .bar.confirmed{background:#ecfdf5; border-color:#a7f3d0; color:#065f46}
  .bar.cancelled{background:#fef2f2; border-color:#fecaca; color:#991b1b}
  .small{font-size:11px;color:#6b7280}
  .gridline{position:absolute; top:0; bottom:0; width:1px; background:#f1f1f3}
</style>
<script>
  function go(selIdMonth, selIdYear, selIdStatus){
    const m = document.getElementById(selIdMonth).value;
    const y = document.getElementById(selIdYear).value;
    const d = document.getElementById(selIdStatus).value;
    const qs = new URLSearchParams({m, y});
    if (d) qs.set('durum', d);
    window.location = 'takvim_gantt.php?' + qs.toString();
  }
</script>
</head>
<body>
  <div class="head">
    <div class="title">Gantt — Tüm Araçlar (<?php echo h($firstDay->format('F Y')); ?>)</div>
    <div class="toolbar">
      <a class="btn btn-outline" href="rezervasyonlar.php">Rezervasyonlar</a>
      <a class="btn btn-outline" href="araclar.php">Araçlar</a>
      <a class="btn btn-primary" href="rezervasyon_ekle.php">+ Rezervasyon</a>
    </div>
  </div>

  <div class="controls">
    <label>Ay</label>
    <select id="mSel" onchange="go('mSel','ySel','stSel')">
      <?php for($m=1;$m<=12;$m++): ?>
        <option value="<?php echo $m; ?>" <?php if($m===$month) echo 'selected'; ?>><?php echo $m; ?></option>
      <?php endfor; ?>
    </select>

    <label>Yıl</label>
    <select id="ySel" onchange="go('mSel','ySel','stSel')">
      <?php $yy=(int)date('Y'); for($y=$yy-2;$y<=$yy+2;$y++): ?>
        <option value="<?php echo $y; ?>" <?php if($y===$year) echo 'selected'; ?>><?php echo $y; ?></option>
      <?php endfor; ?>
    </select>

    <label>Durum</label>
    <select id="stSel" onchange="go('mSel','ySel','stSel')">
      <option value="">Hepsi</option>
      <?php foreach(['pending','confirmed','cancelled'] as $d): ?>
        <option value="<?php echo $d; ?>" <?php if($statusFilter===$d) echo 'selected'; ?>><?php echo $d; ?></option>
      <?php endforeach; ?>
    </select>

    <a class="btn btn-outline" href="<?php echo keep(['y'=>$prev->format('Y'),'m'=>$prev->format('n')]); ?>">‹ Önceki</a>
    <a class="btn btn-outline" href="<?php echo keep(['y'=>$next->format('Y'),'m'=>$next->format('n')]); ?>">Sonraki ›</a>

    <div class="legend">
      <span class="tag confirmed">confirmed</span>
      <span class="tag pending">pending</span>
      <span class="tag cancelled">cancelled</span>
    </div>
  </div>

  <div class="board">
    <!-- Gün başlıkları -->
    <div class="header">
      <div class="name"><strong>Araç</strong></div>
      <div class="timeline">
        <div class="days" style="width: <?php echo $daysInMonth*$cellPx; ?>px;">
          <?php for($d=1; $d<=$daysInMonth; $d++):
            $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
            $dow = (int)date('N', strtotime($dateStr)); // 6=Cumartesi,7=Pazar
            $isWeekend = ($dow>=6);
            $isToday = ($dateStr === date('Y-m-d'));
          ?>
            <div class="day <?php echo $isWeekend?'weekend':''; ?> <?php echo $isToday?'today':''; ?>">
              <div><?php echo $d; ?></div>
              <div class="small"><?php echo ['','Pzt','Sal','Çar','Per','Cum','Cmt','Paz'][$dow]; ?></div>
            </div>
          <?php endfor; ?>
        </div>
      </div>
    </div>

    <!-- Satırlar -->
    <?php foreach($cars as $cid=>$c): 
      $bars = $byCar[$cid]['bars'] ?? [];
      $lanes= $byCar[$cid]['lanes'] ?? 1;
      $rowH = $lanes * $laneH + 10; // 10px iç boşluk
    ?>
      <div class="row" style="min-height: <?php echo $rowH; ?>px;">
        <div class="name">
          <div><strong><?php echo h($c['name']); ?></strong></div>
          <div class="small"><a href="arac_takvim.php?arac_id=<?php echo (int)$cid; ?>&y=<?php echo $year; ?>&m=<?php echo $month; ?>">aylık görünüm</a></div>
        </div>
        <div class="timeline">
          <div class="laneWrap" style="height: <?php echo $rowH; ?>px; width: <?php echo $daysInMonth*$cellPx; ?>px; position:relative;">
            <?php
              // Dikey gün çizgileri (göz hizası için)
              for($d=1;$d<=$daysInMonth;$d++):
                $x = ($d-1)*$cellPx;
                echo '<div class="gridline" style="left:'.$x.'px"></div>';
              endfor;

              foreach($bars as $b):
                $top = 5 + $b['lane'] * $laneH;
                $cls = in_array($b['durum'],['pending','confirmed','cancelled'],true) ? $b['durum'] : 'pending';
                $tt  = h($b['name'].' • '.$b['durum'].' • '.$b['from'].' → '.$b['to']);
                $link = 'rezervasyon_duzenle.php?id='.$b['id'];
            ?>
              <a class="bar <?php echo $cls; ?>" href="<?php echo $link; ?>"
                 title="<?php echo $tt; ?>"
                 style="left: <?php echo $b['left']; ?>px; width: <?php echo $b['width']; ?>px; top: <?php echo $top; ?>px;">
                <span><?php echo h(mb_strimwidth($b['name'],0,22,'…','UTF-8')); ?></span>
                <span class="small"><?php echo h(substr($b['from'],5)); ?>→<?php echo h(substr($b['to'],5)); ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</body>
</html>
