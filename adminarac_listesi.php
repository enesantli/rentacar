admin/arac_listesi.php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/roles.php';
require_min_role('viewer');

if (session_status() === PHP_SESSION_NONE) session_start();
$csrf = csrf_token_generate();

$q=trim($_GET['q']??''); $yakit=trim($_GET['yakit']??''); $vites=trim($_GET['vites']??''); $sinif=trim($_GET['sinif']??'');
$durum=isset($_GET['durum']) && $_GET['durum']!=='' ? (int)$_GET['durum'] : -1;
$sort=$_GET['sort']??'created_at'; $dir=strtolower($_GET['dir']??'desc')==='asc'?'ASC':'DESC';
$page=max(1,(int)($_GET['page']??1)); $perPage=10;

$sortable=['created_at'=>'a.created_at','marka'=>'a.marka','model'=>'a.model','yil'=>'a.yil','plaka'=>'a.plaka','fiyat_gunluk'=>'a.fiyat_gunluk','durum'=>'a.durum'];
$orderBy=$sortable[$sort]??'a.created_at';

$where=[];$params=[];$types='';
if($q!==''){ $where[]="(a.marka LIKE CONCAT('%', ?, '%') OR a.model LIKE CONCAT('%', ?, '%') OR a.plaka LIKE CONCAT('%', ?, '%'))"; array_push($params,$q,$q,$q); $types.='sss'; }
if($yakit!==''){ $where[]="a.yakit=?"; $params[]=$yakit; $types.='s'; }
if($vites!==''){ $where[]="a.vites=?"; $params[]=$vites; $types.='s'; }
if($sinif!==''){ $where[]="a.sinif=?"; $params[]=$sinif; $types.='s'; }
if($durum!==-1){ $where[]="a.durum=?"; $params[]=$durum; $types.='i'; }
$whereSql=$where?('WHERE '.implode(' AND ',$where)):'';

$stmtC=$conn->prepare("SELECT COUNT(*) c FROM araclar a LEFT JOIN firmalar f ON f.id=a.firma_id $whereSql");
if($params)$stmtC->bind_param($types,...$params); $stmtC->execute(); $total=(int)$stmtC->get_result()->fetch_assoc()['c'];
$lastPage=max(1,(int)ceil($total/$perPage)); if($page>$lastPage)$page=$lastPage; $offset=($page-1)*$perPage;

$sql="SELECT a.id,a.firma_id,a.plaka,a.marka,a.model,a.yil,a.yakit,a.vites,a.sinif,a.fiyat_gunluk,a.durum,a.created_at,a.updated_at,f.firma_adi
      FROM araclar a LEFT JOIN firmalar f ON f.id=a.firma_id $whereSql ORDER BY $orderBy $dir LIMIT ? OFFSET ?";
$typesList=$types.'ii'; $paramsList=$params; $paramsList[]=$perPage; $paramsList[]=$offset;
$stmt=$conn->prepare($sql); $stmt->bind_param($typesList,...$paramsList); $stmt->execute(); $rs=$stmt->get_result();
$rows=[]; while($row=$rs->fetch_assoc()) $rows[]=$row;

function urlWith(array $m){$qs=array_merge($_GET,$m);return '?'.http_build_query($qs);}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8"><title>Araç Listesi</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{--bg:#f6f7fb;--card:#fff;--muted:#6b7280;--primary:#2563eb;--danger:#ef4444;--border:#e5e7eb;--shadow:0 6px 18px rgba(0,0,0,.06)}
  *{box-sizing:border-box} body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:var(--bg);margin:0;padding:20px}
  .container{max-width:1200px;margin:0 auto}.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
  h1{margin:0 0 6px}.muted{color:var(--muted)} .card{background:var(--card);border-radius:16px;box-shadow:var(--shadow);padding:16px}
  form.filter{display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr auto;gap:8px;margin-bottom:12px}
  input,select{width:100%;padding:10px;border:1px solid var(--border);border-radius:10px;background:#fff}
  .btn{border:0;border-radius:10px;padding:10px 14px;cursor:pointer;font-weight:700}.btn-primary{background:var(--primary);color:#fff}.btn-secondary{background:#e5e7eb}
  .btn-danger{background:var(--danger);color:#fff}.table-responsive{overflow:auto;border:1px solid var(--border);border-radius:14px}
  table{border-collapse:separate;border-spacing:0;width:100%;min-width:1000px} th,td{padding:12px;border-bottom:1px solid var(--border);text-align:left;font-size:14px}
  th{background:#f8fafc;position:sticky;top:0} .badge{display:inline-block;padding:4px 8px;border-radius:999px;font-size:12px;font-weight:700}
  .badge-ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}.badge-no{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
  .actions{display:flex;gap:6px;flex-wrap:wrap}.pagination{display:flex;gap:6px;flex-wrap:wrap;margin-top:12px}
  .page{padding:8px 12px;border:1px solid var(--border);border-radius:10px;background:#fff;text-decoration:none;color:#111}
  .page.active{background:var(--primary);color:#fff;border-color:var(--primary)} .right{display:flex;gap:8px;align-items:center}.sortlink{color:#111;text-decoration:none}
</style>
</head>
<body>
<div class="container">
  <?php include __DIR__ . '/_navbar.php'; ?>

  <div class="topbar">
    <div>
      <h1>Araç Listesi</h1>
      <div class="muted">Toplam <strong><?php echo (int)$total; ?></strong> kayıt • Sayfa <?php echo (int)$page; ?>/<?php echo (int)$lastPage; ?></div>
    </div>
    <div class="right"><a class="btn btn-secondary" href="/rentacars/admin">Admin Ana Sayfa</a></div>
  </div>

  <div class="card">
    <form class="filter" method="get">
      <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Marka / Model / Plaka">
      <select name="yakit"><?php $opts=[''=>'Yakıt (Hepsi)','Benzin'=>'Benzin','Dizel'=>'Dizel','Hibrit'=>'Hibrit','Elektrik'=>'Elektrik','LPG'=>'LPG']; foreach($opts as $k=>$v){$sel=$yakit===$k?'selected':'';echo "<option value=\"".htmlspecialchars($k)."\" $sel>$v</option>";} ?></select>
      <select name="vites"><?php $vopts=[''=>'Vites (Hepsi)','Manuel'=>'Manuel','Otomatik'=>'Otomatik']; foreach($vopts as $k=>$v){$sel=$vites===$k?'selected':'';echo "<option value=\"".htmlspecialchars($k)."\" $sel>$v</option>";} ?></select>
      <select name="sinif"><?php $sopts=[''=>'Sınıf (Hepsi)','Ekonomi'=>'Ekonomi','Orta'=>'Orta','SUV'=>'SUV','Lüks'=>'Lüks','Premium'=>'Premium','Minivan'=>'Minivan']; foreach($sopts as $k=>$v){$sel=$sinif===$k?'selected':'';echo "<option value=\"".htmlspecialchars($k)."\" $sel>$v</option>";} ?></select>
      <select name="durum"><option value="-1" <?php echo $durum===-1?'selected':''; ?>>Durum (Hepsi)</option><option value="1" <?php echo $durum===1?'selected':''; ?>>Aktif</option><option value="0" <?php echo $durum===0?'selected':''; ?>>Pasif</option></select>
      <div class="right"><button class="btn btn-primary" type="submit">Filtrele</button><a class="btn btn-secondary" href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">Sıfırla</a></div>
    </form>

    <div class="table-responsive">
      <table>
        <thead>
          <?php $nextDir=($dir==='ASC')?'desc':'asc'; function sortUrl2($f,$d){return urlWith(['sort'=>$f,'dir'=>$d,'page'=>1]);}
                function caret2($active,$dir,$me){if($active!==$me)return '';return $dir==='ASC'?'↑':'↓';} ?>
          <tr>
            <th><a class="sortlink" href="<?php echo sortUrl2('marka',$nextDir); ?>">Marka <?php echo caret2($orderBy,$dir,'a.marka'); ?></a></th>
            <th><a class="sortlink" href="<?php echo sortUrl2('model',$nextDir); ?>">Model <?php echo caret2($orderBy,$dir,'a.model'); ?></a></th>
            <th><a class="sortlink" href="<?php echo sortUrl2('yil',$nextDir); ?>">Yıl <?php echo caret2($orderBy,$dir,'a.yil'); ?></a></th>
            <th><a class="sortlink" href="<?php echo sortUrl2('plaka',$nextDir); ?>">Plaka <?php echo caret2($orderBy,$dir,'a.plaka'); ?></a></th>
            <th>Firma</th><th>Yakıt</th><th>Vites</th><th>Sınıf</th>
            <th><a class="sortlink" href="<?php echo sortUrl2('fiyat_gunluk',$nextDir); ?>">Günlük ₺ <?php echo caret2($orderBy,$dir,'a.fiyat_gunluk'); ?></a></th>
            <th><a class="sortlink" href="<?php echo sortUrl2('durum',$nextDir); ?>">Durum <?php echo caret2($orderBy,$dir,'a.durum'); ?></a></th>
            <th style="width:260px">İşlemler</th>
          </tr>
        </thead>
        <tbody>
          <?php if(!$rows): ?><tr><td colspan="11" class="muted">Kayıt bulunamadı.</td></tr>
          <?php else: foreach($rows as $r): ?>
            <tr>
              <td><strong><?php echo htmlspecialchars($r['marka']??''); ?></strong></td>
              <td><?php echo htmlspecialchars($r['model']??''); ?></td>
              <td><?php echo htmlspecialchars((string)($r['yil']??'')); ?></td>
              <td><?php echo htmlspecialchars($r['plaka']??''); ?></td>
              <td><?php echo htmlspecialchars($r['firma_adi']??'—'); ?></td>
              <td><?php echo htmlspecialchars($r['yakit']??''); ?></td>
              <td><?php echo htmlspecialchars($r['vites']??''); ?></td>
              <td><?php echo htmlspecialchars($r['sinif']??''); ?></td>
              <td><?php echo htmlspecialchars($r['fiyat_gunluk']!==null?number_format((float)$r['fiyat_gunluk'],2,',','.'): '—'); ?></td>
              <td><?php if((int)$r['durum']===1): ?><span class="badge badge-ok">Aktif</span><?php else: ?><span class="badge badge-no">Pasif</span><?php endif; ?></td>
              <td>
                <div class="actions">
                  <a class="btn btn-secondary" href="/rentacars/admin/arac_detay.php?id=<?php echo (int)$r['id']; ?>">Detay</a>
                  <a class="btn btn-secondary" href="/rentacars/admin/arac_duzenle.php?id=<?php echo (int)$r['id']; ?>">Düzenle</a>
                  <a class="btn btn-secondary" href="/rentacars/admin/arac_resim_yukle.php?arac_id=<?php echo (int)$r['id']; ?>">Resimler</a>
                  <form action="/rentacars/admin/arac_sil.php" method="post" onsubmit="return confirm('Bu aracı silmek istediğinize emin misiniz?');" style="display:inline">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
                    <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                    <button class="btn btn-danger" type="submit">Sil</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <div class="pagination">
      <?php
        $start=max(1,$page-2); $end=min($lastPage,$page+2);
        if($page>1){ echo '<a class="page" href="'.htmlspecialchars(urlWith(['page'=>1])).'">« İlk</a>';
                     echo '<a class="page" href="'.htmlspecialchars(urlWith(['page'=>$page-1])).'">‹ Önceki</a>'; }
        for($p=$start;$p<=$end;$p++){ $cls=$p===$page?'page active':'page'; echo '<a class="'.$cls.'" href="'.htmlspecialchars(urlWith(['page'=>$p])).'">'.(int)$p.'</a>'; }
        if($page<$lastPage){ echo '<a class="page" href="'.htmlspecialchars(urlWith(['page'=>$page+1])).'">Sonraki ›</a>';
                              echo '<a class="page" href="'.htmlspecialchars(urlWith(['page'=>$lastPage])).'">Son »</a>'; }
      ?>
    </div>
  </div>
</div>
</body>
</html>
