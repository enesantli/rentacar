takvim.php
<?php
require_once __DIR__.'/auth.php';
require_login();
$pdo = db();

/* ===== Parametreler ===== */
$ym = $_GET['ym'] ?? date('Y-m');                             // YYYY-MM
$aid = $_GET['aid'] ?? '';                                    // Araç filtresi
$state = $_GET['state'] ?? '';                                // Durum filtresi

// Güvenli yıl-ay
if (!preg_match('/^\d{4}-\d{2}$/', $ym)) $ym = date('Y-m');
[$Y,$M] = explode('-', $ym);
try {
  $first = new DateTime("$Y-$M-01");
} catch(Throwable $e) {
  $first = new DateTime(date('Y-m-01'));
  $ym = $first->format('Y-m');
}
$last = (clone $first)->modify('last day of this month');

// Takvim ızgarası: Pazartesi başlasın, Pazar bitsin
$gridStart = (clone $first)->modify('monday this week');
$gridEnd   = (clone $last)->modify('sunday this week');

// Önceki/sonraki ay linkleri
$prevYM = (clone $first)->modify('-1 month')->format('Y-m');
$nextYM = (clone $first)->modify('+1 month')->format('Y-m');

/* ===== Rezervasyonları çek ===== */
$where = ["NOT (r.bitis < :gs OR r.baslangic > :ge)"]; // ay görünümüne çakışanlar
$params = [':gs'=>$gridStart->format('Y-m-d'), ':ge'=>$gridEnd->format('Y-m-d')];
if ($aid !== '') { $where[] = "r.arac_id=:aid"; $params[':aid']=(int)$aid; }
if ($state !== '') { $where[] = "r.durum=:st"; $params[':st']=$state; }

$sql = "
SELECT r.*,
       CONCAT(a.marka,' ',a.model,' ',a.yil) AS arac_adi,
       CONCAT(m.ad,' ',m.soyad) AS musteri_adi
FROM rezervasyonlar r
LEFT JOIN araclar a ON a.id=r.arac_id
LEFT JOIN musteriler m ON m.id=r.musteri_id
WHERE ".implode(' AND ', $where)."
ORDER BY r.baslangic ASC, r.id ASC";
$st = $pdo->prepare($sql); $st->execute($params);
$rows = $st->fetchAll();

/* ===== Gün indeksleri (gün -> rezervasyon listesi) ===== */
$index = []; // 'YYYY-MM-DD' => [events...]
function clamp_date(string $d, DateTime $min, DateTime $max): string {
  $t = new DateTime($d);
  if ($t < $min) $t = clone $min;
  if ($t > $max) $t = clone $max;
  return $t->format('Y-m-d');
}
foreach ($rows as $r) {
  $ds = clamp_date($r['baslangic'], $gridStart, $gridEnd);
  $de = clamp_date($r['bitis'], $gridStart, $gridEnd);
  for ($d = new DateTime($ds); $d <= new DateTime($de); $d->modify('+1 day')) {
    $key = $d->format('Y-m-d');
    $index[$key][] = [
      'id' => (int)$r['id'],
      'aid'=> (int)$r['arac_id'],
      'mid'=> (int)$r['musteri_id'],
      'arac'=> $r['arac_adi'] ?: ('Araç #'.$r['arac_id']),
      'musteri'=> $r['musteri_adi'] ?: ('Müşteri #'.$r['musteri_id']),
      'durum'=> $r['durum'],
      'gunluk'=> (float)$r['gunluk_ucret'],
      'toplam'=> (float)$r['toplam_tutar'],
      'bas'=> $r['baslangic'],
      'bit'=> $r['bitis'],
    ];
  }
}

/* ===== Seçimler ===== */
$pickCars  = $pdo->query("SELECT id, CONCAT(marka,' ',model,' ',yil) AS ad FROM araclar ORDER BY ad")->fetchAll();
$states = ['Taslak','Onaylandı','İptal','Tamamlandı'];

function day_class_for_month(DateTime $d, DateTime $first, DateTime $last): string {
  if ($d < $first || $d > $last) return 'muted-day';
  if ($d->format('Y-m-d') === date('Y-m-d')) return 'today';
  return '';
}
function status_class(string $s): string {
  return $s==='Onaylandı' ? 'ok' : ($s==='Taslak' ? 'warn' : ($s==='İptal' ? 'err' : 'done'));
}
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } // local alias
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Takvim • RentACars</title>
<style>
:root{--bg:#0f172a;--card:#111827;--muted:#94a3b8;--text:#f8fafc;--accent:#22c55e;--danger:#ef4444;--warn:#f59e0b;--done:#3b82f6}
*{box-sizing:border-box} body{margin:0;background:#0b1020;color:var(--text);font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif}
.container{max-width:1200px;margin:32px auto;padding:0 16px}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.12);background:#0b1224;color:#fff;text-decoration:none;cursor:pointer}
.btn-primary{background:var(--accent);border:none;color:#052e12}
.card{background:#111827;border:1px solid rgba(255,255,255,.06);border-radius:16px;padding:16px}
.muted{color:#94a3b8;font-size:12px}
.grid{display:grid;grid-template-columns:repeat(7,1fr);gap:8px}
.header{display:grid;grid-template-columns:1fr auto auto;gap:8px;align-items:center;margin-bottom:8px}
.sel{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px}
select{background:#0b1224;color:#f8fafc;border:1px solid rgba(255,255,255,.12);border-radius:10px;padding:10px 12px;width:100%}
.cal{display:grid;grid-template-columns:repeat(7,1fr);gap:8px}
.cell{background:#0b1224;border:1px solid rgba(255,255,255,.08);border-radius:12px;min-height:120px;padding:10px;display:flex;flex-direction:column}
.cell .day{font-weight:800;font-size:14px}
.cell .day a{color:inherit;text-decoration:none}
.muted-day{opacity:.45}
.today{outline:2px solid var(--accent);outline-offset:2px}
.badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.04)}
.legend{display:flex;gap:8px;flex-wrap:wrap}
.dot{width:8px;height:8px;border-radius:999px;display:inline-block;margin-right:6px}
.dot.ok{background:#22c55e}.dot.warn{background:#f59e0b}.dot.err{background:#ef4444}.dot.done{background:#3b82f6}
.item{display:flex;gap:6px;align-items:center;font-size:12px;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.item .pill{font-size:10px;border-radius:6px;padding:1px 6px;border:1px solid rgba(255,255,255,.12)}
.pill.ok{background:rgba(34,197,94,.15);color:#22c55e}
.pill.warn{background:rgba(245,158,11,.15);color:#f59e0b}
.pill.err{background:rgba(239,68,68,.15);color:#ef4444}
.pill.done{background:rgba(59,130,246,.15);color:#3b82f6}
.more{font-size:12px;color:#cbd5e1;margin-top:4px}
.weekhead{font-weight:700;color:#94a3b8;margin-bottom:4px;text-align:center}
@media (max-width:900px){.sel{grid-template-columns:1fr} .cell{min-height:110px}}
</style>
</head>
<body>
<div class="container">

  <div class="topbar">
    <div style="display:flex;gap:8px;align-items:center;">
      <a class="btn" href="/rentacars/reports.php">Raporlar</a>
      <a class="btn" href="/rentacars/rezervasyonlar.php">Rezervasyonlar</a>
      <a class="btn" href="/rentacars/araclar.php">Araçlar</a>
      <a class="btn" href="/rentacars/musteriler.php">Müşteriler</a>
      <?php if(is_admin()): ?><a class="btn" href="/rentacars/users.php">Kullanıcılar</a><?php endif; ?>
    </div>
    <div><a class="btn" href="/rentacars/logout.php">Çıkış</a></div>
  </div>

  <div class="card header">
    <div style="display:flex;align-items:center;gap:10px;">
      <a class="btn" href="<?php echo h($_SERVER['PHP_SELF']).'?ym='.$prevYM.'&aid='.$aid.'&state='.$state; ?>">‹ Önceki</a>
      <div style="font-size:18px;font-weight:800"><?php echo h(strftime('%B %Y', $first->getTimestamp())); ?></div>
      <a class="btn" href="<?php echo h($_SERVER['PHP_SELF']).'?ym='.$nextYM.'&aid='.$aid.'&state='.$state; ?>">Sonraki ›</a>
    </div>
    <form class="sel" method="get" action="">
      <input type="hidden" name="ym" value="<?php echo h($ym); ?>">
      <div>
        <label class="muted">Araç</label>
        <select name="aid" onchange="this.form.submit()">
          <option value="">Tümü</option>
          <?php foreach($pickCars as $c): ?>
            <option value="<?php echo (int)$c['id']; ?>" <?php echo ($aid!=='' && (int)$aid===(int)$c['id'])?'selected':''; ?>>
              <?php echo h($c['ad']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="muted">Durum</label>
        <select name="state" onchange="this.form.submit()">
          <option value="">Tümü</option>
          <?php foreach($states as $s): ?>
            <option <?php echo $state===$s?'selected':''; ?>><?php echo h($s); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="muted">Ay seç</label>
        <select onchange="location.href='?ym='+this.value+'&aid=<?php echo h($aid); ?>&state=<?php echo h($state); ?>'">
          <?php
            for($i=-6;$i<=6;$i++){
              $opt=(clone $first)->modify("$i month")->format('Y-m');
              $sel=$opt===$ym?'selected':'';
              echo "<option $sel value='".h($opt)."'>".h(strftime('%B %Y',(new DateTime($opt.'-01'))->getTimestamp()))."</option>";
            }
          ?>
        </select>
      </div>
    </form>
    <div class="legend">
      <span><span class="dot ok"></span>Onaylandı</span>
      <span><span class="dot warn"></span>Taslak</span>
      <span><span class="dot err"></span>İptal</span>
      <span><span class="dot done"></span>Tamamlandı</span>
    </div>
  </div>

  <!-- Haftanın günleri -->
  <div class="grid" style="margin:8px 0 6px 0">
    <?php foreach(['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'] as $d): ?>
      <div class="weekhead"><?php echo $d; ?></div>
    <?php endforeach; ?>
  </div>

  <!-- Takvim ızgarası -->
  <div class="cal">
    <?php
      for ($d = clone $gridStart; $d <= $gridEnd; $d->modify('+1 day')):
        $date = $d->format('Y-m-d');
        $cls = day_class_for_month($d,$first,$last);
        $evs = $index[$date] ?? [];
        // aynı gün çok rezervasyon varsa 3 tanesini göster, kalanı "+N"
        $show = array_slice($evs,0,3);
        $more = max(0, count($evs) - count($show));
    ?>
      <div class="cell <?php echo $cls; ?>">
        <div class="day">
          <a href="/rentacars/rezervasyonlar.php?sd=<?php echo h($date); ?>&ed=<?php echo h($date); ?>">
            <?php echo (int)$d->format('j'); ?>
          </a>
          <?php if($evs): ?><span class="badge" style="margin-left:6px"><?php echo count($evs); ?> rez.</span><?php endif; ?>
        </div>
        <?php foreach($show as $e): ?>
          <div class="item" title="<?php echo h($e['arac'].' • '.$e['musteri'].' • '.$e['durum']); ?>">
            <span class="pill <?php echo status_class($e['durum']); ?>"><?php echo h(mb_substr($e['durum'],0,3,'UTF-8')); ?></span>
            <span style="overflow:hidden;text-overflow:ellipsis"><?php echo h($e['arac']); ?></span>
          </div>
        <?php endforeach; ?>
        <?php if($more>0): ?>
          <div class="more">+<?php echo $more; ?> daha</div>
        <?php endif; ?>
      </div>
    <?php endfor; ?>
  </div>

</div>
</body>
</html>
