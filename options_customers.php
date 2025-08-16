<?php
ini_set('display_errors','0');
header('Content-Type: application/json; charset=UTF-8');
ob_start();

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';

$cid = $_SESSION['company_id'] ?? null;
$q   = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$lim = isset($_GET['limit']) ? max(1, min(100,(int)$_GET['limit'])) : 50;

$w=[]; $a=[];
if ($cid!==null && $cid!=='') { $w[]='company_id=:cid'; $a[':cid']=$cid; }
if ($q!=='') { $w[]='(full_name LIKE :q OR CAST(id AS CHAR) LIKE :q)'; $a[':q']='%'.$q.'%'; }

$sql='SELECT id, full_name FROM customers'
   .($w?' WHERE '.implode(' AND ',$w):'')
   .' ORDER BY full_name ASC, id ASC LIMIT :l';

$st=$pdo->prepare($sql);
foreach($a as $k=>$v){$st->bindValue($k,$v);}
$st->bindValue(':l',$lim,PDO::PARAM_INT);
$st->execute();

$out=[];
while($r=$st->fetch()){
  $name=trim((string)($r['full_name']??''));
  $out[]=['id'=>(int)$r['id'],'label'=>$name!==''?$name:('#'.$r['id'])];
}

ob_clean(); echo json_encode($out, JSON_UNESCAPED_UNICODE); exit;
