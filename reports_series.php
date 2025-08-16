<?php
ini_set('display_errors','0');
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/acl.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/reports_query.php';

$filters = [
  'start_date' => $_GET['start_date'] ?? null,
  'end_date'   => $_GET['end_date']   ?? null,
  'vehicle_id' => $_GET['vehicle_id'] ?? null,
  'customer_id'=> $_GET['customer_id']?? null,
  'q'          => $_GET['q']          ?? null,
];
$series = reports_fetch_series($pdo,$filters);
echo json_encode(['filters'=>$filters,'series'=>$series], JSON_UNESCAPED_UNICODE);
