<?php
ini_set('display_errors','0');

require_once __DIR__.'/acl.php';
require_once __DIR__.'/config.php';
require_once __DIR__.'/reports_query.php';

require_cap('reports.export');

$filters = [
  'start_date' => $_GET['start_date'] ?? null,
  'end_date'   => $_GET['end_date']   ?? null,
  'vehicle_id' => $_GET['vehicle_id'] ?? null,
  'customer_id'=> $_GET['customer_id']?? null,
  'q'          => $_GET['q']          ?? null,
  'page'       => 1,
  'page_size'  => 1000000
];
$res = reports_fetch_rentals($pdo,$filters);
$rows = $res['rows'];

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="kiralama_raporu.csv"');

$out = fopen('php://output','w');
fputcsv($out, ['Tarih','Araç','Müşteri','Gün','Tutar'],';');

foreach($rows as $r){
  $veh = implode(' · ', array_filter([
    $r['plate']??'',
    trim(($r['brand']??'').' '.($r['model']??'')) ?: null
  ])) ?: $r['vehicle_id'];
  $cus = $r['customer_name'] ?: $r['customer_id'];
  fputcsv($out, [substr((string)$r['rental_date'],0,10), $veh, $cus, (int)$r['days'], (float)$r['total_price']], ';');
}
fclose($out);
