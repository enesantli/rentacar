müsteriler.php
<?php
// htdocs/rentacars/musteriler.php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
require_once __DIR__ . "/baglan.php";

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_token'];

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* Filtreler */
$q      = isset($_GET['q']) ? trim($_GET['q']) : '';
$sorts  = ['adsoyad','email','created_at'];
$sort   = (isset($_GET['sort']) && in_array($_GET['sort'],$sorts,true)) ? $_GET['sort'] : 'created_at';
$dir    = (isset($_GET['dir'])  && in_array(strtolower($_GET['dir']),['asc','desc'],true)) ? strtolower($_GET['dir']) : 'desc';
$next   = $dir==='asc'?'desc':'asc';
$per    = isset($_GET['per']) ? max(1, min(100, (int)$_GET['per'])) : 20;
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page-1)*$per;

/* WHERE */
$where=" WHERE 1=1 "; $types=""; $params=[];
if ($q!==''){ $where.=" AND (adsoyad LIKE ? OR tel LIKE ? OR email LIKE ?)"; $types.="sss"; $params[]="%$q%"; $params[]="%$q%"; $params[]="%$q%"; }

/* Toplam */
$csql="SELECT COUNT(*) c FROM musteriler $where";
$st=$baglan->prepare($csql);
if($types) $st->bind_param($types, ...$params);
$st->execute(); $total=(int)$st->get_result()->fetch_assoc()['c']; $st->close();
$pages=max(1,(int)ceil($total/$per));

/* Liste */
$sql="SELECT * FROM musteriler $where ORDER BY $sort $dir LIMIT ? OFFSET ?";
$st=$baglan->prepare($sql);
$btypes=$types."ii"; $bparams=array_merge($params,[$per,$offset]);
$st->bind_param($btypes, ...$bparams);
$st->execute(); $rs=$st->get_result();

function keep($extra=[]){ $b=$_GET; foreach($extra as $k=>$v){ $b[$k]=$v; } return h('?'.http_build_query($b)); }
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Müşteriler</title>
<link rel="stylesheet" href="style.css">
<style>
  body{background:#f8fafc;margin:0;font-family:system-ui}
  .wrap{max-width:1200px;margin:24px auto;padding:0 16px}
  .head{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
  .title{font-size:22px;font-weight:700}
  .toolbar{display:flex;gap:8px;flex-wrap:wrap}
  .btn{padding:8px 10px;border:none;border-radius:10px;cursor:pointer}
  .btn-primary{background:#2563eb;color:#fff}
  .btn-outline{background:#fff;color:#2563eb;border:1px solid #2563eb}
  .filters{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap}
  .filters input,.filters select{padding:8px;border:1px solid #e5e7eb;border-radius:8px}
  table{width:100%;border-collapse:collapse;margin-top:12px;background:#fff;border:1px solid #eee;border-radius:10px;overflow:hidden}
  th,td{padding:8px;border-bottom:1px solid #eee;text-align:left;vertical-align:middle}
  th{background:#f6f6f8;white-space:nowrap}
  .pagination{display:flex;gap:6px;flex-wrap:wrap;margin-top:12px}
  .pagination a,.pagination span{padding:6px 10px;border:1px solid #ddd;border-radius:8px;text-decoration:none;color:#111}
  .pagination .active{background:#2563eb;color:#fff;border-color:#2563eb}
  .muted{color:#6b7280;font-size:12px}
</style>
</head>
<body>
  <div class="wrap">
    <div class="head">
      <div class="title">Müşteriler</div>
      <div class="toolbar">
        <a class="btn btn-outline" href="rezervasyonlar.php">Rezervasyonlar</a>
        <a class="btn btn-primary" href="musteri_ekle.php">+ Yeni Müşteri</a>
      </div>
    </div>

    <form class="filters" method="get">
      <input name="q" placeholder="Ad / Tel / Email" value="<?php echo h($q); ?>">
      <select name="per" onchange="this.form.submit()">
        <?php foreach([10,20,50,100] as $p): ?>
          <option value="<?php echo $p; ?>" <?php if($per==$p) echo 'selected'; ?>><?php echo $p; ?>/sayfa</option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline" type="submit">Ara</button>
      <a class="btn btn-outline" href="musteriler.php">Temizle</a>
    </form>

    <table>
      <thead>
        <tr>
          <th><a href="<?php echo keep(['sort'=>'adsoyad','dir'=>($sort==='adsoyad'?$next:'asc'),'page'=>1]); ?>">Ad Soyad <?php if($sort==='adsoyad') echo $dir==='asc'?'▲':'▼'; ?></a></th>
          <th>Tel</th>
          <th><a href="<?php echo keep(['sort'=>'email','dir'=>($sort==='email'?$next:'asc'),'page'=>1]); ?>">Email <?php if($sort==='email') echo $dir==='asc'?'▲':'▼'; ?></a></th>
          <th>Adres</th>
          <th><a href="<?php echo keep(['sort'=>'created_at','dir'=>($sort==='created_at'?$next:'desc'),'page'=>1]); ?>">Kayıt <?php if($sort==='created_at') echo $dir==='asc'?'▲':'▼'; ?></a></th>
          <th>İşlemler</th>
        </tr>
      </thead>
      <tbody>
        <?php while($m=$rs->fetch_assoc()): ?>
          <tr>
            <td><strong><?php echo h($m['adsoyad']); ?></strong></td>
            <td><?php echo h($m['tel']); ?></td>
            <td><?php echo h($m['email']); ?></td>
            <td><?php echo h($m['adres']); ?></td>
            <td><?php echo h($m['created_at']); ?></td>
            <td>
              <a class="btn btn-outline" href="musteri_duzenle.php?id=<?php echo (int)$m['id']; ?>">Düzenle</a>
              <form method="post" action="musteri_sil.php" style="display:inline" onsubmit="return confirm('Silinsin mi? Rezervasyonlar etkilenmez; sadece bağlantı koparılır.');">
                <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                <input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">
                <button class="btn" style="background:#e11d48;color:#fff" type="submit">Sil</button>
              </form>
            </td>
          </tr>
        <?php endwhile; $st->close(); ?>
      </tbody>
    </table>

    <div class="pagination">
      <span><?php echo $total; ?> kayıt</span>
      <?php if($page>1): ?>
        <a href="<?php echo keep(['page'=>1]); ?>">« İlk</a>
        <a href="<?php echo keep(['page'=>$page-1]); ?>">‹ Önceki</a>
      <?php else: ?><span>« İlk</span><span>‹ Önceki</span><?php endif; ?>

      <?php $s=max(1,$page-2); $e=min($pages,$page+2);
      for($i=$s;$i<=$e;$i++):
        if($i==$page) echo '<span class="active">'.$i.'</span>';
        else echo '<a href="'.keep(['page'=>$i]).'">'.$i.'</a>';
      endfor; ?>

      <?php if($page<$pages): ?>
        <a href="<?php echo keep(['page'=>$page+1]); ?>">Sonraki ›</a>
        <a href="<?php echo keep(['page'=>$pages]); ?>">Son »</a>
      <?php else: ?><span>Sonraki ›</span><span>Son »</span><?php endif; ?>
    </div>
  </div>
</body>
</html>
