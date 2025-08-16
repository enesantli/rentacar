<?php
ini_set('display_errors','0');

require_once __DIR__ . '/acl.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/reports_query.php';

$filters = [
  'start_date' => $_GET['start_date'] ?? null,
  'end_date'   => $_GET['end_date']   ?? null,
  'vehicle_id' => $_GET['vehicle_id'] ?? null,
  'customer_id'=> $_GET['customer_id']?? null,
  'q'          => $_GET['q']          ?? null,
  'page'       => 1, 'page_size' => 1000000
];
$res = reports_fetch_rentals($pdo,$filters);
$rows = $res['rows']; $st = $res['stats'];

if (file_exists(__DIR__.'/vendor/autoload.php')) {
  require __DIR__.'/vendor/autoload.php';
} elseif (file_exists(__DIR__.'/dompdf/autoload.inc.php')) {
  require __DIR__.'/dompdf/autoload.inc.php';
} else {
  header('Content-Type: text/html; charset=UTF-8');
  echo '<h3>PDF motoru bulunamadı</h3><p>Terminalde <code>composer require dompdf/dompdf</code> çalıştır.</p>';
  exit;
}
use Dompdf\Dompdf; use Dompdf\Options;

function trCur($n){ return number_format((float)$n,2,',','.').' ₺'; }

$rowsHtml='';
foreach($rows as $r){
  $veh = implode(' · ', array_filter([
    $r['plate']??'',
    trim(($r['brand']??'').' '.($r['model']??'')) ?: null
  ])) ?: $r['vehicle_id'];
  $cus = $r['customer_name'] ?: $r['customer_id'];
  $rowsHtml .= '<tr>
    <td>'.htmlspecialchars(substr((string)$r['rental_date'],0,10),ENT_QUOTES,'UTF-8').'</td>
    <td>'.htmlspecialchars($veh,ENT_QUOTES,'UTF-8').'</td>
    <td>'.htmlspecialchars($cus,ENT_QUOTES,'UTF-8').'</td>
    <td style="text-align:right">'.(int)$r['days'].'</td>
    <td style="text-align:right">'.htmlspecialchars(trCur($r['total_price']),ENT_QUOTES,'UTF-8').'</td>
  </tr>';
}

$html='<!doctype html><html><head><meta charset="utf-8"><style>
@page{margin:24px} body{font-family:DejaVu Sans,Arial,sans-serif;font-size:12px;color:#0b1220}
h1{font-size:18px;margin:0 0 8px} .kpis{display:flex;gap:10px;margin:8px 0 12px}
.kpi{border:1px solid #e6e8eb;border-radius:8px;padding:8px 10px}
table{width:100%;border-collapse:collapse} th,td{padding:6px 8px;border-bottom:1px solid #e6e8eb}
thead th{background:#f6f8fa;text-align:left}
</style></head><body>
<h1>Kiralama Raporu (PDF)</h1>
<div class="kpis">
  <div class="kpi">Kayıt: <b>'.(int)$st['cnt'].'</b></div>
  <div class="kpi">Gün: <b>'.(int)$st['days_sum'].'</b></div>
  <div class="kpi">Toplam: <b>'.trCur($st['amount_sum']).'</b></div>
</div>
<table><thead><tr><th>Tarih</th><th>Araç</th><th>Müşteri</th><th>Gün</th><th>Tutar</th></tr></thead>
<tbody>'.$rowsHtml.'</tbody></table></body></html>';

$opts=new Options(); $opts->set('isRemoteEnabled',true); $opts->set('defaultPaperSize','a4');
$dom=new Dompdf($opts); $dom->loadHtml($html,'UTF-8'); $dom->render();
$dom->stream('kiralama_raporu.pdf',['Attachment'=>true]);
