kullanicilar.php
<?php
// htdocs/rentacars/kullanicilar.php
session_start();
require_once __DIR__ . '/baglan.php';

if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
if (($_SESSION['admin_role'] ?? 'admin') !== 'admin') { die("Yetkisiz erişim. (Sadece admin)"); }

/* CSRF */
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
$csrf = $_SESSION['csrf_token'];

/* Arama & sıralama & sayfalama */
$q = trim($_GET['q'] ?? '');
$valid_cols = ['username','role','created_at'];
$sort = (in_array($_GET['sort'] ?? '', $valid_cols)) ? $_GET['sort'] : 'created_at';
$dir  = (in_array(strtolower($_GET['dir'] ?? ''), ['asc','desc'])) ? strtolower($_GET['dir']) : 'desc';
$next_dir = $dir === 'asc' ? 'desc' : 'asc';
$per_page = min(max((int)($_GET['per_page'] ?? 10), 1), 100);
$page = max((int)($_GET['page'] ?? 1), 1);
$offset = ($page-1) * $per_page;

$where = " WHERE 1=1 ";
$params = []; $types = "";
if ($q !== '') { $where .= " AND (username LIKE ? OR role LIKE ?)"; $params[]="%$q%"; $params[]="%$q%"; $types.="ss"; }

/* toplam */
$sqlc = "SELECT COUNT(*) c FROM admins $where";
$stmt = $baglan->prepare($sqlc);
if ($types!=="") $stmt->bind_param($types, ...$params);
$stmt->execute(); $total = (int)$stmt->get_result()->fetch_assoc()['c']; $stmt->close();
$pages = max(1, (int)ceil($total/$per_page));

/* liste */
$sqll = "SELECT id, username, role, created_at FROM admins $where ORDER BY $sort $dir LIMIT ? OFFSET ?";
$stmt = $baglan->prepare($sqll);
if ($types!=="") { $t = $types."ii"; $p = array_merge($params, [$per_page, $offset]); $stmt->bind_param($t, ...$p); }
else { $stmt->bind_param("ii", $per_page, $offset); }
$stmt->execute(); $rs = $stmt->get_result();

/* helper */
function keep_query($extra=[]){ $b=$_GET; foreach($extra as $k=>$v){$b[$k]=$v;} return htmlspecialchars('?'.http_build_query($b)); }
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Kullanıcılar | RentACars</title>
<link rel="stylesheet" href="style.css">
<style>
  body{background:#f8fafc;margin:0;font-family:system-ui}
  .wrap{max-width:1100px;margin:24px auto;padding:0 16px}
  .head{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
  .title{font-size:22px;font-weight:700}
  .toolbar{display:flex;gap:8px}
  .btn{padding:8px 10px;border:none;border-radius:8px;cursor:pointer}
  .btn-primary{background:#2563eb;color:#fff}
  .btn-outline{background:#fff;color:#2563eb;border:1px solid #2563eb}
  .search{display:flex;gap:8px;align-items:center;margin-top:10px}
  .search input, .search select{padding:8px;border:1px solid #e5e7eb;border-radius:8px}
  table{width:100%;border-collapse:collapse;margin-top:10px;background:#fff;border:1px solid #eee;border-radius:10px;overflow:hidden}
  th,td{padding:10px;border-bottom:1px solid #eee;text-align:left}
  th{background:#f6f6f8;white-space:nowrap}
  .actions{display:flex;gap:6px}
  .pagination{display:flex;gap:6px;flex-wrap:wrap;margin-top:12px}
  .pagination a,.pagination span{padding:6px 10px;border:1px solid #ddd;border-radius:8px;text-decoration:none;color:#111}
  .pagination .active{background:#2563eb;color:#fff;border-color:#2563eb}
  .role-badge{display:inline-block;padding:2px 8px;border-radius:999px;border:1px solid #ddd;font-size:12px}
</style>
</head>
<body>
  <div class="wrap">
    <div class="head">
      <div class="title">Kullanıcılar</div>
      <div class="toolbar">
        <a class="btn btn-outline" href="dashboard.php">Dashboard</a>
        <a class="btn btn-primary" href="kullanici_ekle.php">+ Yeni Kullanıcı</a>
      </div>
    </div>

    <form class="search" method="get">
      <input type="text" name="q" placeholder="Kullanıcı adı / rol" value="<?php echo htmlspecialchars($q); ?>">
      <label>Sayfa boyutu</label>
      <select name="per_page" onchange="this.form.submit()">
        <?php foreach([10,20,50,100] as $pp): ?>
          <option value="<?php echo $pp; ?>" <?php if($per_page==$pp) echo 'selected'; ?>><?php echo $pp; ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline" type="submit">Ara</button>
      <a class="btn btn-outline" href="kullanicilar.php">Temizle</a>
    </form>

    <table>
      <thead>
        <tr>
          <th>
            <a href="<?php echo keep_query(['sort'=>'username','dir'=>($sort==='username'?$next_dir:'asc'),'page'=>1]); ?>">Kullanıcı Adı <?php if($sort==='username') echo $dir==='asc'?'▲':'▼'; ?></a>
          </th>
          <th>
            <a href="<?php echo keep_query(['sort'=>'role','dir'=>($sort==='role'?$next_dir:'asc'),'page'=>1]); ?>">Rol <?php if($sort==='role') echo $dir==='asc'?'▲':'▼'; ?></a>
          </th>
          <th>
            <a href="<?php echo keep_query(['sort'=>'created_at','dir'=>($sort==='created_at'?$next_dir:'desc'),'page'=>1]); ?>">Oluşturulma <?php if($sort==='created_at') echo $dir==='asc'?'▲':'▼'; ?></a>
          </th>
          <th style="width:240px;">İşlemler</th>
        </tr>
      </thead>
      <tbody>
        <?php while($row = $rs->fetch_assoc()): ?>
          <tr>
            <td><?php echo htmlspecialchars($row['username']); ?></td>
            <td><span class="role-badge"><?php echo htmlspecialchars($row['role']); ?></span></td>
            <td><?php echo htmlspecialchars($row['created_at']); ?></td>
            <td>
              <div class="actions">
                <a class="btn btn-outline" href="kullanici_duzenle.php?id=<?php echo (int)$row['id']; ?>">Düzenle</a>
                <a class="btn btn-outline" href="kullanici_sifre_sifirla.php?id=<?php echo (int)$row['id']; ?>">Şifre Sıfırla</a>
                <form method="post" action="kullanici_sil.php" onsubmit="return confirm('Silmek istediğinize emin misiniz?');">
                  <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                  <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
                  <button class="btn" style="background:#e11d48;color:#fff" type="submit">Sil</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endwhile; $stmt->close(); ?>
      </tbody>
    </table>

    <div class="pagination">
      <span><?php echo $total; ?> kayıt • <?php echo $pages; ?> sayfa</span>
      <?php if($page>1): ?>
        <a href="<?php echo keep_query(['page'=>1]); ?>">« İlk</a>
        <a href="<?php echo keep_query(['page'=>$page-1]); ?>">‹ Önceki</a>
      <?php else: ?><span>« İlk</span><span>‹ Önceki</span><?php endif; ?>

      <?php
      $start=max(1,$page-2); $end=min($pages,$page+2);
      for($i=$start;$i<=$end;$i++):
        if($i==$page) echo '<span class="active">'.$i.'</span>';
        else echo '<a href="'.keep_query(['page'=>$i]).'">'.$i.'</a>';
      endfor;
      ?>

      <?php if($page<$pages): ?>
        <a href="<?php echo keep_query(['page'=>$page+1]); ?>">Sonraki ›</a>
        <a href="<?php echo keep_query(['page'=>$pages]); ?>">Son »</a>
      <?php else: ?><span>Sonraki ›</span><span>Son »</span><?php endif; ?>
    </div>
  </div>
</body>
</html>
