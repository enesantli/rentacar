admin/firma_listesi.php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/roles.php';
require_min_role('viewer'); // girişli herkes görebilir

if (session_status() === PHP_SESSION_NONE) session_start();

$csrf = csrf_token_generate();
$q = trim($_GET['q'] ?? ''); $il = trim($_GET['il'] ?? ''); $ilce = trim($_GET['ilce'] ?? '');
$durum = $_GET['durum'] !== '' ? (int)$_GET['durum'] : -1;
$sort = $_GET['sort'] ?? 'created_at'; $dir = strtolower($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
$page = max(1,(int)($_GET['page'] ?? 1)); $perPage = 10;
$sortable=['created_at'=>'created_at','firma_adi'=>'firma_adi','il'=>'il','ilce'=>'ilce','durum'=>'durum'];
$orderBy = $sortable[$sort] ?? 'created_at';
$where=[];$params=[];$types='';
if($q!==''){ $where[]="(firma_adi LIKE CONCAT('%', ?, '%') OR vergi_no LIKE CONCAT('%', ?, '%') OR email LIKE CONCAT('%', ?, '%') OR telefon LIKE CONCAT('%', ?, '%'))"; array_push($params,$q,$q,$q,$q); $types.='ssss';}
if($il!==''){ $where[]="il LIKE CONCAT('%', ?, '%')"; $params[]=$il; $types.='s';}
if($ilce!==''){ $where[]="ilce LIKE CONCAT('%', ?, '%')"; $params[]=$ilce; $types.='s';}
if($durum!==-1){ $where[]="durum=?"; $params[]=$durum; $types.='i';}
$whereSql = $where?('WHERE '.implode(' AND ',$where)):'';
$sqlCount="SELECT COUNT(*) c FROM firmalar $whereSql";
$stmtC=$conn->prepare($sqlCount); if($params)$stmtC->bind_param($types,...$params); $stmtC->execute();
$total=(int)$stmtC->get_result()->fetch_assoc()['c'];
$lastPage=max(1,(int)ceil($total/$perPage)); if($page>$lastPage)$page=$lastPage; $offset=($page-1)*$perPage;
$sql="SELECT id, firma_adi, il, ilce, vergi_no, email, telefon, durum, logo_path, created_at, updated_at
      FROM firmalar $whereSql ORDER BY $orderBy $dir LIMIT ? OFFSET ?";
$typesList=$types.'ii'; $paramsList=$params; $paramsList[]=$perPage; $paramsList[]=$offset;
$stmt=$conn->prepare($sql); $stmt->bind_param($typesList,...$paramsList); $stmt->execute();
$rs=$stmt->get_result(); $rows=[]; while($row=$rs->fetch_assoc()) $rows[]=$row;
function urlWith(array $m){$qs=array_merge($_GET,$m);return '?'.http_build_query($qs);}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8"><title>Firma Listesi</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{--bg:#f6f7fb;--card:#fff;--muted:#6b7280;--primary:#2563eb;--danger:#ef4444;--border:#e5e7eb;--shadow:0 6px 18px rgba(0,0,0,.06)}
  *{box-sizing:border-box} body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:var(--bg);margin:0;padding:20px}
  .container{max-width:1200px;margin:0 auto}.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
  h1{margin:0 0 8px}.card{background:var(--card);border-radius:16px;box-shadow:var(--shadow);padding:16px}
  form.filter{display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:8px;margin-bottom:12px}
  input,select{width:100%;padding:10px;border:1px solid var(--border);border-radius:10px;background:#fff}
  .btn{border:0;border-radius:10px;padding:10px 14px;cursor:pointer;font-weight:700}.btn-primary{background:var(--primary);color:#fff}.btn-secondary{background:#e5e7eb}
  .btn-danger{background:var(--danger);color:#fff}.table-responsive{overflow:auto;border:1px solid var(--border);border-radius:14px}
  table{border-collapse:separate;border-spacing:0;width:100%;min-width:900px} th,td{padding:12px;border-bottom:1px solid var(--border);text-align:left;font-size:14px}
  th{background:#f8fafc;position:sticky;top:0}.logo{height:36px;border:1px solid var(--border);border-radius:8px;background:#fafafa}
  .badge{display:inline-block;padding:4px 8px;border-radius:999px;font-size:12px;font-weight:700}.badge-ok{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
  .badge-no{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}.actions{display:flex;gap:6px;flex-wrap:wrap}
  .pagination{display:flex;gap:6px;flex-wrap:wrap;margin-top:12px}.page{padding:8px 12px;border:1px solid var(--border);border-radius:10px;background:#fff;text-decoration:none;color:#111}
  .page.active{background:var(--primary);color:#fff;border-color:var(--primary)} .right{display:flex;gap:8px;align-items:center}.sortlink{color:#111;text-decoration:none}
</style>
</head>
<body>
<div class="container">
  <?php include __DIR__ . '/_navbar.php'; ?>

  <div class="topbar">
    <div>
      <h1>Firma Listesi</h1>
      <div class="muted">Toplam <strong><?php echo (int)$total; ?></strong> kayıt • Sayfa <?php echo (int)$page; ?>/<?php echo (int)$lastPage; ?></div>
    </div>
    <div class="right">
      <a class="btn btn-secondary" href="/rentacars/admin">Admin Ana Sayfa</a>
    </div>
  </div>

  <div class="card">
    <form class="filter" method="get">
      <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Firma adı / vergi no / e-posta / telefon">
      <input type="text" name="il" value="<?php echo htmlspecialchars($il); ?>" placeholder="İl">
      <input type="text" name="ilce" value="<?php echo htmlspecialchars($ilce); ?>" placeholder="İlçe">
      <select name="durum">
        <option value="-1" <?php echo $durum===-1?'selected':''; ?>>Durum (Hepsi)</option>
        <option value="1"  <?php echo $durum===1?'selected':''; ?>>Aktif</option>
        <option value="0"  <?php echo $durum===0?'selected':''; ?>>Pasif</option>
      </select>
      <div class="right">
        <button class="btn btn-primary" type="submit">Filtrele</button>
        <a class="btn btn-secondary" href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">Sıfırla</a>
      </div>
    </form>

    <div class="table-responsive">
      <table>
        <thead>
          <?php $nextDir=($dir==='ASC')?'desc':'asc'; function sortUrl($f,$d){return urlWith(['sort'=>$f,'dir'=>$d,'page'=>1]);}
                function caret($active,$dir,$me){if($active!==$me)return '';return $dir==='ASC'?'↑':'↓';} ?>
          <tr>
            <th>Logo</th>
            <th><a class="sortlink" href="<?php echo sortUrl('firma_adi',$nextDir); ?>">Firma Adı <?php echo caret($orderBy,$dir,'firma_adi'); ?></a></th>
            <th><a class="sortlink" href="<?php echo sortUrl('il',$nextDir); ?>">İl <?php echo caret($orderBy,$dir,'il'); ?></a></th>
            <th><a class="sortlink" href="<?php echo sortUrl('ilce',$nextDir); ?>">İlçe <?php echo caret($orderBy,$dir,'ilce'); ?></a></th>
            <th>Vergi No</th><th>E-posta</th><th>Telefon</th>
            <th><a class="sortlink" href="<?php echo sortUrl('durum',$nextDir); ?>">Durum <?php echo caret($orderBy,$dir,'durum'); ?></a></th>
            <th><a class="sortlink" href="<?php echo sortUrl('created_at',$nextDir); ?>">Kayıt Tarihi <?php echo caret($orderBy,$dir,'created_at'); ?></a></th>
            <th style="width:200px">İşlemler</th>
          </tr>
        </thead>
        <tbody>
          <?php if(!$rows): ?>
            <tr><td colspan="10" class="muted">Kayıt bulunamadı.</td></tr>
          <?php else: foreach($rows as $r): ?>
            <tr>
              <td><?php if(!empty($r['logo_path'])): ?><img class="logo" src="<?php echo htmlspecialchars($r['logo_path']); ?>" alt=""><?php else: ?><span class="muted">—</span><?php endif; ?></td>
              <td><strong><?php echo htmlspecialchars($r['firma_adi']); ?></strong></td>
              <td><?php echo htmlspecialchars($r['il']??''); ?></td>
              <td><?php echo htmlspecialchars($r['ilce']??''); ?></td>
              <td><?php echo htmlspecialchars($r['vergi_no']??''); ?></td>
              <td><?php echo htmlspecialchars($r['email']??''); ?></td>
              <td><?php echo htmlspecialchars($r['telefon']??''); ?></td>
              <td><?php if((int)$r['durum']===1): ?><span class="badge badge-ok">Aktif</span><?php else: ?><span class="badge badge-no">Pasif</span><?php endif; ?></td>
              <td><span class="muted"><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($r['created_at']))); ?></span></td>
              <td>
                <div class="actions">
                  <a class="btn btn-secondary" href="/rentacars/admin/firma_duzenle.php?id=<?php echo (int)$r['id']; ?>">Düzenle</a>
                  <form action="/rentacars/admin/firma_sil.php" method="post" onsubmit="return confirm('Bu firmayı silmek istediğinize emin misiniz?');" style="display:inline">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
                    <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                    <button class="btn btn-danger" type="submit">Sil</button>
                  </form>
                  <a class="btn btn-secondary" href="/rentacars/admin/arac_resim_yukle.php?arac_id=0">Resimler</a>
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
