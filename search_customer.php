search_customer.php
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';

// SCHEMA MAP
$TBL_CUSTOMERS = 'customers';
$COL_CUST_NAME = 'name';

header('Content-Type: application/json; charset=UTF-8');

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if($q === '' || mb_strlen($q) < 2){ echo json_encode([]); exit; }

$sql = "SELECT DISTINCT $COL_CUST_NAME AS name
        FROM $TBL_CUSTOMERS
        WHERE $COL_CUST_NAME LIKE ?
        ORDER BY $COL_CUST_NAME ASC
        LIMIT 20";
$stmt = $conn->prepare($sql);
$like = "%$q%";
$stmt->bind_param('s', $like); $stmt->execute();
$res = $stmt->get_result();

$out = [];
while($row = $res->fetch_assoc()){ if(!empty($row['name'])) $out[] = ['name'=>$row['name']]; }
echo json_encode($out, JSON_UNESCAPED_UNICODE);
