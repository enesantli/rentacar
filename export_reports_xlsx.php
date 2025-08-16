export_reports_xlsx.php
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// SCHEMA MAP
$TBL_RENTALS='rentals'; $TBL_VEHICLES='vehicles'; $TBL_CUSTOMERS='customers';
$COL_RENTAL_ID='id'; $COL_RENTAL_START='start_date'; $COL_RENTAL_END='end_date'; $COL_RENTAL_PRICE='total_price'; $COL_RENTAL_STATUS='status'; $COL_RENTAL_VEH_ID='vehicle_id'; $COL_RENTAL_CUST_ID='customer_id';
$COL_VEH_ID='id'; $COL_VEH_BRAND='brand'; $COL_VEH_MODEL='model'; $COL_VEH_FUEL='fuel_type'; $COL_VEH_TRANS='transmission';
$COL_CUST_ID='id'; $COL_CUST_NAME='name';

date_default_timezone_set('Europe/Istanbul');
$today = new DateTime('today');
$defaultFrom = (clone $today)->modify('-29 days')->format('Y-m-d');
$defaultTo   = $today->format('Y-m-d');

$from        = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : $defaultFrom;
$to          = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to']   ?? '') ? $_GET['to']   : $defaultTo;
$brand       = trim($_GET['brand']       ?? '');
$status      = trim($_GET['status']      ?? '');
$customer    = trim($_GET['customer']    ?? '');
$vehicle_id  = trim($_GET['vehicle_id']  ?? '');
$customer_id = trim($_GET['customer_id'] ?? '');
$toEnd = $to.' 23:59:59';

// WHERE
class WhereBuilder{public array $parts=[];public string $types='';public array $params=[];function add($c,$t=null,$v=null){$this->parts[]=$c;if($t){$this->types.=$t;$this->params[]=$v;}}function sql(){return count($this->parts)?(' WHERE '.implode(' AND ',$this->parts)) : '';}}
$wb=new WhereBuilder();
$wb->add("r.$COL_RENTAL_START >= ?",'s',$from);
$wb->add("r.$COL_RENTAL_START <= ?",'s',$toEnd);
if($brand       !== '') $wb->add("v.$COL_VEH_BRAND = ?",'s',$brand);
if($status      !== '') $wb->add("r.$COL_RENTAL_STATUS = ?",'s',$status);
if($customer    !== '') $wb->add("c.$COL_CUST_NAME LIKE ?",'s',"%$customer%");
if($vehicle_id  !== '') $wb->add("r.$COL_RENTAL_VEH_ID = ?",'s',$vehicle_id);
if($customer_id !== '') $wb->add("r.$COL_RENTAL_CUST_ID = ?",'s',$customer_id);

// Data
$sql="
SELECT 
 r.$COL_RENTAL_ID AS rental_id, r.$COL_RENTAL_START AS start_date, r.$COL_RENTAL_END AS end_date,
 r.$COL_RENTAL_CUST_ID AS customer_id, c.$COL_CUST_NAME AS customer,
 r.$COL_RENTAL_VEH_ID AS vehicle_id, v.$COL_VEH_BRAND AS brand, v.$COL_VEH_MODEL AS model, v.$COL_VEH_FUEL AS fuel, v.$COL_VEH_TRANS AS trans,
 r.$COL_RENTAL_STATUS AS status, r.$COL_RENTAL_PRICE AS price
FROM $TBL_RENTALS r
LEFT JOIN $TBL_VEHICLES  v ON v.$COL_VEH_ID  = r.$COL_RENTAL_VEH_ID
LEFT JOIN $TBL_CUSTOMERS c ON c.$COL_CUST_ID = r.$COL_RENTAL_CUST_ID
{$wb->sql()}
ORDER BY r.$COL_RENTAL_START DESC
LIMIT 20000";
$stmt=$conn->prepare($sql); if($wb->types) $stmt->bind_param($wb->types,...$wb->params); $stmt->execute(); $res=$stmt->get_result();
$data=[]; while($row=$res->fetch_assoc()) $data[]=$row; $stmt->close();

$spreadsheet = new Spreadsheet(); $sheet = $spreadsheet->getActiveSheet(); $sheet->setTitle('Kiralama Raporu');
$headers = ['ID','Başlangıç','Bitiş','Müşteri ID','Müşteri','Araç ID','Marka','Model','Yakıt','Vites','Durum','Tutar (₺)'];
$sheet->fromArray($headers, null, 'A1');
$sheet->getStyle('A1:L1')->getFont()->setBold(true);
$sheet->getStyle('A1:L1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('A1:L1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE8EEF9');

$rowIndex=2; $total=0.0;
foreach($data as $r){
  $sheet->fromArray([
    $r['rental_id'],$r['start_date'],$r['end_date'],$r['customer_id'],$r['customer'] ?? '—',
    $r['vehicle_id'],$r['brand'] ?? '—',$r['model'] ?? '—',$r['fuel'] ?? '—',$r['trans'] ?? '—',$r['status'] ?? '—',(float)$r['price']
  ], null, 'A'.$rowIndex);
  $total += (float)$r['price']; $rowIndex++;
}
$sheet->setCellValue('K'.$rowIndex, 'Toplam'); $sheet->setCellValue('L'.$rowIndex, $total);
$sheet->getStyle('K'.$rowIndex.':L'.$rowIndex)->getFont()->setBold(true);
foreach(range('A','L') as $col){ $sheet->getColumnDimension($col)->setAutoSize(true); }

$filename='rapor_'.$from.'_'.$to.( $brand?('_'.preg_replace('/\W+/', '-', $brand)):'').( $status?('_'.$status):'' ).( $customer_id?('_cust'.$customer_id):'' ).( $vehicle_id?('_veh'.$vehicle_id):'' ).'.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="'.$filename.'"');
$writer=new Xlsx($spreadsheet); $writer->save('php://output');
