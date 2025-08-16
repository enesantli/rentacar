search_vehicle.php
<?php
// search_vehicle.php — JSON: [{id, plate, brand, model}]
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';

// SCHEMA MAP
$TBL_VEHICLES  = 'vehicles';
$COL_VEH_ID    = 'id';
$COL_VEH_PLATE = 'plate';       // gerekirse değiştir
$COL_VEH_BRAND = 'brand';
$COL_VEH_MODEL = 'model';

header('Content-Type: application/json; charset=UTF-8');

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if($q === '' || mb_strlen($q) < 2){ echo json_encode([]); exit; }

$sql = "
  SELECT $COL_VEH_ID AS id, $COL_VEH_PLATE AS plate, $COL_VEH_BRAND AS brand, $COL_VEH_MODEL AS model
  FROM $TBL_VEHICLES
  WHERE ($COL_VEH_PLATE LIKE ? OR $COL_VEH_BRAND LIKE ? OR $COL_VEH_MODEL LIKE ? OR CONCAT($COL_VEH_BRAND,' ',$COL_VEH_MODEL) LIKE ?)
  ORDER BY $COL_VEH_PLATE IS NULL, $COL_VEH_PLATE ASC, $COL_VEH_BRAND ASC, $COL_VEH_MODEL ASC
  LIMIT 20
";
$stmt = $conn->prepare($sql);
$like = "%$q%";
$stmt->bind_param('ssss', $like, $like, $like, $like);
$stmt->execute();
$res = $stmt->get_result();

$out = [];
while($row = $res->fetch_assoc()){
  $out[] = [
    'id'    => (int)$row['id'],
    'plate' => $row['plate'] ?? '',
    'brand' => $row['brand'] ?? '',
    'model' => $row['model'] ?? ''
  ];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
