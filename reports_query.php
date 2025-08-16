<?php
require_once __DIR__ . '/auth.php';

function _filters_where(array $filters): array {
  $cid = $_SESSION['company_id'] ?? null;
  $w=[]; $a=[];
  if ($cid!==null && $cid!=='') { $w[]='r.company_id = :cid'; $a[':cid']=$cid; }
  if (!empty($filters['start_date'])) { $w[]='r.rental_date >= :sd'; $a[':sd']=$filters['start_date'].' 00:00:00'; }
  if (!empty($filters['end_date']))   { $w[]='r.rental_date <= :ed'; $a[':ed']=$filters['end_date'].' 23:59:59'; }
  if (!empty($filters['vehicle_id'])) { $w[]='r.vehicle_id = :vid'; $a[':vid']=(int)$filters['vehicle_id']; }
  if (!empty($filters['customer_id'])){ $w[]='r.customer_id = :cst'; $a[':cst']=(int)$filters['customer_id']; }
  if (!empty($filters['q'])) {
    $w[]='(v.plate LIKE :q OR v.brand LIKE :q OR v.model LIKE :q OR c.full_name LIKE :q)';
    $a[':q'] = '%'.$filters['q'].'%';
  }
  $where = $w ? ('WHERE '.implode(' AND ',$w)) : '';
  return [$where,$a];
}

function reports_fetch_rentals(PDO $pdo, array $filters): array {
  list($where,$a) = _filters_where($filters);

  $page = max(1,(int)($filters['page']??1));
  $ps   = min(1000,max(1,(int)($filters['page_size']??50)));
  $off  = ($page-1)*$ps;

  $sql = "SELECT r.id, r.rental_date, r.return_date, r.days, r.total_price,
                 r.vehicle_id, r.customer_id,
                 v.plate, v.brand, v.model,
                 c.full_name AS customer_name
          FROM rentals r
          LEFT JOIN vehicles v ON v.id=r.vehicle_id
          LEFT JOIN customers c ON c.id=r.customer_id
          $where
          ORDER BY r.rental_date DESC, r.id DESC
          LIMIT :ps OFFSET :off";
  $st = $pdo->prepare($sql);
  foreach ($a as $k=>$v) $st->bindValue($k,$v);
  $st->bindValue(':ps',$ps,PDO::PARAM_INT);
  $st->bindValue(':off',$off,PDO::PARAM_INT);
  $st->execute();
  $rows = $st->fetchAll();

  $sql2 = "SELECT COUNT(*) AS cnt,
                  COALESCE(SUM(r.days),0) AS days_sum,
                  COALESCE(SUM(r.total_price),0) AS amount_sum
           FROM rentals r
           LEFT JOIN vehicles v ON v.id=r.vehicle_id
           LEFT JOIN customers c ON c.id=r.customer_id
           $where";
  $st2=$pdo->prepare($sql2);
  foreach ($a as $k=>$v) $st2->bindValue($k,$v);
  $st2->execute();
  $stats = $st2->fetch() ?: ['cnt'=>0,'days_sum'=>0,'amount_sum'=>0];

  $pages = (int)ceil(($stats['cnt']?:0)/$ps);
  return ['rows'=>$rows,'stats'=>$stats,'meta'=>['page'=>$page,'page_size'=>$ps,'pages'=>$pages,'total'=>(int)$stats['cnt']]];
}

function reports_fetch_series(PDO $pdo, array $filters): array {
  list($where,$a) = _filters_where($filters);

  // Günlük seri (adet + gelir)
  $s1 = $pdo->prepare("SELECT DATE(r.rental_date) AS d,
                              COUNT(*) AS cnt, COALESCE(SUM(r.total_price),0) AS rev
                       FROM rentals r
                       LEFT JOIN vehicles v ON v.id=r.vehicle_id
                       LEFT JOIN customers c ON c.id=r.customer_id
                       $where
                       GROUP BY DATE(r.rental_date)
                       ORDER BY DATE(r.rental_date)");
  foreach ($a as $k=>$v) $s1->bindValue($k,$v);
  $s1->execute();
  $daily=[]; while($r=$s1->fetch()){ $daily[]=['date'=>$r['d'],'count'=>(int)$r['cnt'],'revenue'=>(float)$r['rev']]; }

  // Aylık özet (gelir)
  $s2 = $pdo->prepare("SELECT DATE_FORMAT(r.rental_date,'%Y-%m') AS m,
                              COALESCE(SUM(r.total_price),0) AS rev
                       FROM rentals r
                       LEFT JOIN vehicles v ON v.id=r.vehicle_id
                       LEFT JOIN customers c ON c.id=r.customer_id
                       $where
                       GROUP BY DATE_FORMAT(r.rental_date,'%Y-%m')
                       ORDER BY DATE_FORMAT(r.rental_date,'%Y-%m')");
  foreach ($a as $k=>$v) $s2->bindValue($k,$v);
  $s2->execute();
  $monthly=[]; while($r=$s2->fetch()){ $monthly[]=['month'=>$r['m'],'revenue'=>(float)$r['rev']]; }

  // En çok kazandıran araçlar
  $s3 = $pdo->prepare("SELECT v.id AS key_id,
                              CONCAT(IFNULL(v.plate,''), ' · ', TRIM(CONCAT(IFNULL(v.brand,''),' ',IFNULL(v.model,'')))) AS label,
                              COALESCE(SUM(r.total_price),0) AS rev
                       FROM rentals r
                       LEFT JOIN vehicles v ON v.id=r.vehicle_id
                       $where
                       GROUP BY v.id, v.plate, v.brand, v.model
                       ORDER BY rev DESC
                       LIMIT 6");
  foreach ($a as $k=>$v) $s3->bindValue($k,$v);
  $s3->execute();
  $top_vehicle=[]; while($r=$s3->fetch()){ $top_vehicle[]=['key'=>(int)$r['key_id'],'label'=>trim($r['label'],' · '),'revenue'=>(float)$r['rev']]; }

  // En çok kazandıran müşteriler
  $s4 = $pdo->prepare("SELECT c.id AS key_id, c.full_name AS label,
                              COALESCE(SUM(r.total_price),0) AS rev
                       FROM rentals r
                       LEFT JOIN customers c ON c.id=r.customer_id
                       $where
                       GROUP BY c.id, c.full_name
                       ORDER BY rev DESC
                       LIMIT 6");
  foreach ($a as $k=>$v) $s4->bindValue($k,$v);
  $s4->execute();
  $top_customer=[]; while($r=$s4->fetch()){ $top_customer[]=['key'=>(int)$r['key_id'],'label'=>$r['label']?:('#'.$r['key_id']),'revenue'=>(float)$r['rev']]; }

  return ['daily'=>$daily,'monthly'=>$monthly,'top_vehicle'=>$top_vehicle,'top_customer'=>$top_customer];
}
