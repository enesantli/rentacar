rezervasyon_toplu_durum.php
<?php
/************************************************************
 * rezervasyon_toplu_durum.php
 * Filtrelenmiş listeden çoklu seçim ile durum güncelleme
 * Yazar: Entegre Admin Paneli — rentacars
 ************************************************************/

session_start();

/* ------------------ Yetki kontrolü ------------------ */
if (!isset($_SESSION['user_role'])) {
    header("Location: login.php?next=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}
$canBulk = in_array($_SESSION['user_role'], ['admin','editor']);
if (!$canBulk) {
    http_response_code(403);
    echo "Bu işlemi gerçekleştirmek için yetkiniz yok.";
    exit;
}

/* ------------------ PDO ------------------ */
$dbHost = "127.0.0.1";
$dbName = "rentacars";
$dbUser = "root";
$dbPass = "";
$dbCharset = "utf8mb4";

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (Throwable $e) {
    http_response_code(500);
    echo "Veritabanı bağlantı hatası: " . htmlspecialchars($e->getMessage());
    exit;
}

/* ------------------ Yardımcılar ------------------ */
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verify_csrf_token($t): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$t);
}
function keep_params(array $extra = [], array $drop = []): string {
    $params = $_GET;
    foreach ($drop as $k) unset($params[$k]);
    foreach ($extra as $k=>$v) $params[$k] = $v;
    return http_build_query($params);
}

/* ------------------ Filtreler (rezervasyonlar.php ile aynı mantık) ------------------ */
$q            = trim($_GET['q'] ?? '');
$status       = trim($_GET['status'] ?? '');
$start_date   = trim($_GET['start_date'] ?? '');
$end_date     = trim($_GET['end_date'] ?? '');
$arac_id      = trim($_GET['arac_id'] ?? '');
$firma_id     = trim($_GET['firma_id'] ?? '');

$where = [];
$params = [];

if ($q !== '') {
    $where[] = "(CONCAT(COALESCE(r.musteri_adi,''),' ',COALESCE(r.musteri_soyadi,'')) LIKE ?)";
    $params[] = "%{$q}%";
}
if ($status !== '') {
    $where[] = "r.durum = ?";
    $params[] = $status;
}
if ($start_date !== '' && $end_date !== '') {
    $where[] = "(r.baslangic_tarihi <= ? AND r.bitis_tarihi >= ?)";
    $params[] = $end_date;
    $params[] = $start_date;
} elseif ($start_date !== '') {
    $where[] = "(r.bitis_tarihi >= ?)";
    $params[] = $start_date;
} elseif ($end_date !== '') {
    $where[] = "(r.baslangic_tarihi <= ?)";
    $params[] = $end_date;
}
if ($arac_id !== '') {
    $where[] = "r.arac_id = ?";
    $params[] = (int)$arac_id;
}
if ($firma_id !== '') {
    $where[] = "r.firma_id = ?";
    $params[] = (int)$firma_id;
}

$whereSql = $where ? " WHERE " . implode(" AND ", $where) : "";

/* ------------------ Sayfalama ------------------ */
$per_page = max(10, min(200, (int)($_GET['per_page'] ?? 30)));
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $per_page;

/* ------------------ Kayıt sayısı ------------------ */
$countSql = "SELECT COUNT(*) FROM rezervasyonlar r {$whereSql}";
$stmtCnt = $pdo->prepare($countSql);
$stmtCnt->execute($params);
$total = (int)$stmtCnt->fetchColumn();
$total_pages = max(1, (int)ceil($total / $per_page));
if ($page > $total_pages) { $page = $total_pages; $offset = ($page - 1) * $per_page; }

/* ------------------ Liste verisi ------------------ */
$listSql = "
    SELECT r.id, r.musteri_adi, r.musteri_soyadi, r.arac_id, r.firma_id,
           r.baslangic_tarihi, r.bitis_tarihi, r.durum, r.toplam_ucret
    FROM rezervasyonlar r
    {$whereSql}
    ORDER BY r.id DESC
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($listSql);
$bindIndex = 1;
foreach ($params as $p) { $stmt->bindValue($bindIndex, $p); $bindIndex++; }
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

/* ------------------ POST: Toplu güncelleme ------------------ */
$flash = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $targetStatus = $_POST['target_status'] ?? '';
    $ids = $_POST['ids'] ?? [];

    if (!verify_csrf_token($token)) {
        $errors[] = "Güvenlik anahtarı doğrulanamadı (CSRF).";
    }
    $allowedStatus = ['onaylanmis','beklemede','iptal'];
    if (!in_array($targetStatus, $allowedStatus, true)) {
        $errors[] = "Geçersiz hedef durum.";
    }
    // ids dizi olarak ve sayısal olmalı
    $ids = array_filter(array_map('intval', is_array($ids) ? $ids : []));
    $ids = array_values(array_unique($ids));
    if (!$ids) {
        $errors[] = "Herhangi bir rezervasyon seçilmedi.";
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // IN (?) için dinamik placeholder
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql = "UPDATE rezervasyonlar SET durum = ? WHERE id IN ($placeholders)";
            $st = $pdo->prepare($sql);

            // bind
            $bind = array_merge([$targetStatus], $ids);
            $st->execute($bind);

            $affected = $st->rowCount();
            $pdo->commit();

            $flash = "{$affected} kayıt güncellendi.";
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = "Toplu güncelleme sırasında hata: " . $e->getMessage();
        }
    }
}

$csrf = generate_csrf_token();

?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Toplu Durum Güncelleme</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
:root{
  --bg:#0b1220; --panel:#0f172a; --card:#101a2e; --stroke:#223152;
  --text:#e7eefb; --muted:#9db1d4; --acc:#30a46c; --warn:#f5a524; --danger:#e5484d;
  --chip:#1a2540; --input:#0f1a30; --focus:#3b82f6;
}
*{box-sizing:border-box}
body{margin:0; font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,'Helvetica Neue',Arial;
     background:linear-gradient(180deg,#0a1020 0%, #0c1426 100%); color:var(--text)}
.container{max-width:1200px; margin:30px auto; padding:0 16px}
.header{display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px}
h1{font-size:22px; margin:0}
.btn{appearance:none; border:none; border-radius:12px; padding:10px 14px; font-weight:700; cursor:pointer; text-decoration:none; display:inline-block}
.btn-primary{background:var(--acc); color:#092613}
.btn-secondary{background:#1f2a44; color:#d2def4}
.btn-danger{background:var(--danger); color:#fff}
.card{background:var(--card); border:1px solid var(--stroke); border-radius:16px; padding:16px; box-shadow:0 10px 30px rgba(0,0,0,.35)}
.grid{display:grid; grid-template-columns: repeat(6, 1fr); gap:12px}
@media (max-width: 980px){ .grid{grid-template-columns: repeat(2, 1fr);} }
@media (max-width: 640px){ .grid{grid-template-columns: 1fr;} }

.label{font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:#9fb4da}
.input, select{
  width:100%; height:40px; border-radius:10px; border:1px solid var(--stroke);
  background:var(--input); color:var(--text); padding:0 10px; outline:none;
}
.input:focus, select:focus{ border-color: var(--focus); box-shadow:0 0 0 3px rgba(59,130,246,.25); }
.table{width:100%; border-collapse:collapse; overflow:hidden; border-radius:14px; border:1px solid var(--stroke)}
.table th, .table td{padding:10px; text-align:left; border-bottom:1px solid var(--stroke)}
.badge{display:inline-block; padding:4px 8px; border-radius:999px; font-size:12px; background:var(--chip); border:1px solid var(--stroke)}
.badge.ok{background:#0d2a1c; border-color:#1d6f46; color:#9fe7c0}
.badge.wait{background:#2a220d; border-color:#6f531d; color:#f7e2b0}
.badge.cancel{background:#2a0d0d; border-color:#6f1d1d; color:#f7b0b0}
.flash{background:#0f2a1d; color:#baf7d0; border:1px solid #1f814f; padding:10px 12px; border-radius:10px; margin-bottom:12px}
.flash-error{background:#2a0d0d; border:1px solid #6f1d1d; color:#f7c0c0; padding:12px; border-radius:12px; margin:12px 0}
.toolbar{display:flex; gap:8px; flex-wrap:wrap}
.page-link{padding:8px 10px; border-radius:10px; border:1px solid var(--stroke); background:#0e1a31; color:#d5e5ff; text-decoration:none}
.chip{padding:6px 8px; border-radius:999px; background:var(--chip); border:1px solid var(--stroke); color:#cddaf3; font-size:12px}
.count{font-size:12px; color:#9db1d4}
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h1>Toplu Durum Güncelleme</h1>
    <div class="toolbar">
      <a class="btn btn-secondary" href="rezervasyonlar.php">← Listeye Dön</a>
    </div>
  </div>

  <div class="card" style="margin-bottom:12px">
    <form method="get" class="grid" action="rezervasyon_toplu_durum.php">
      <div>
        <div class="label">Kelime (Ad Soyad)</div>
        <input class="input" type="text" name="q" value="<?php echo h($q); ?>" placeholder="Örn: Ahmet Yılmaz">
      </div>
      <div>
        <div class="label">Durum</div>
        <select name="status">
          <?php
          $statusOpts = ['' => 'Hepsi', 'onaylanmis'=>'Onaylanmış', 'beklemede'=>'Beklemede', 'iptal'=>'İptal'];
          foreach ($statusOpts as $k=>$v){
              $sel = ($k===$status) ? 'selected' : '';
              echo "<option value=\"".h($k)."\" {$sel}>".h($v)."</option>";
          }
          ?>
        </select>
      </div>
      <div>
        <div class="label">Başlangıç (>=)</div>
        <input class="input" type="date" name="start_date" value="<?php echo h($start_date); ?>">
      </div>
      <div>
        <div class="label">Bitiş (<=)</div>
        <input class="input" type="date" name="end_date" value="<?php echo h($end_date); ?>">
      </div>
      <div>
        <div class="label">Araç ID</div>
        <input class="input" type="number" name="arac_id" value="<?php echo h($arac_id); ?>" placeholder="Örn: 12">
      </div>
      <div>
        <div class="label">Firma ID</div>
        <input class="input" type="number" name="firma_id" value="<?php echo h($firma_id); ?>" placeholder="Örn: 5">
      </div>

      <div style="grid-column: 1 / -1; display:flex; gap:8px; align-items:center; margin-top:4px">
        <button class="btn btn-secondary" type="submit">Filtrele</button>
        <a class="btn btn-secondary" href="rezervasyon_toplu_durum.php">Temizle</a>
        <span class="chip"><?php echo number_format($total, 0, ',', '.'); ?> kayıt</span>
      </div>
    </form>
  </div>

  <?php if ($flash): ?>
    <div class="flash"><?php echo h($flash); ?></div>
  <?php endif; ?>
  <?php if ($errors): ?>
    <div class="flash-error">
      <strong>Hata:</strong>
      <ul><?php foreach ($errors as $e) echo "<li>".h($e)."</li>"; ?></ul>
    </div>
  <?php endif; ?>

  <form method="post" class="card" action="rezervasyon_toplu_durum.php?<?php echo keep_params([], []); ?>">
    <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">

    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:10px">
      <label class="label" style="margin:0">Hedef durum</label>
      <select name="target_status">
        <option value="onaylanmis">Onaylanmış</option>
        <option value="beklemede">Beklemede</option>
        <option value="iptal">İptal</option>
      </select>
      <button class="btn btn-primary" type="submit">Seçili Kayıtları Güncelle</button>
      <span class="count">Seçili: <strong id="selCount">0</strong></span>
    </div>

    <div style="overflow:auto">
      <table class="table">
        <thead>
          <tr>
            <th style="width:42px"><input type="checkbox" id="checkAll"></th>
            <th style="width:60px">ID</th>
            <th>Müşteri</th>
            <th style="width:72px">Araç</th>
            <th style="width:72px">Firma</th>
            <th style="width:95px">Başlangıç</th>
            <th style="width:95px">Bitiş</th>
            <th style="width:120px">Durum</th>
            <th style="width:110px">Tutar (₺)</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="9">Kayıt bulunamadı.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><input type="checkbox" class="rowCheck" name="ids[]" value="<?php echo (int)$r['id']; ?>"></td>
              <td><?php echo (int)$r['id']; ?></td>
              <td><?php echo h(trim(($r['musteri_adi'] ?? '').' '.($r['musteri_soyadi'] ?? ''))); ?></td>
              <td><?php echo h($r['arac_id']); ?></td>
              <td><?php echo h($r['firma_id']); ?></td>
              <td><?php echo h($r['baslangic_tarihi']); ?></td>
              <td><?php echo h($r['bitis_tarihi']); ?></td>
              <td>
                <?php
                  $d = (string)($r['durum'] ?? '');
                  $class = 'badge';
                  if     ($d === 'onaylanmis') $class .= ' ok';
                  elseif ($d === 'beklemede')  $class .= ' wait';
                  elseif ($d === 'iptal')      $class .= ' cancel';
                  echo '<span class="'.$class.'">'.h($d ?: '—').'</span>';
                ?>
              </td>
              <td>
                <?php
                  $t = $r['toplam_ucret'];
                  echo ($t === null || $t === '') ? '—' : number_format((float)$t, 2, ',', '.');
                ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin-top:10px; flex-wrap:wrap">
      <div class="toolbar">
        <button class="btn btn-primary" type="submit">Seçili Kayıtları Güncelle</button>
        <a class="btn btn-secondary" href="rezervasyonlar.php?<?php echo keep_params([], []); ?>">Listeye Git</a>
      </div>
      <div class="toolbar">
        <?php
        // sayfalama
        $startP = max(1, $page - 2);
        $endP   = min($total_pages, $page + 2);
        if ($page > 1) {
            echo '<a class="page-link" href="?'.h(keep_params(['page'=>1], [])).'">« İlk</a>';
            echo '<a class="page-link" href="?'.h(keep_params(['page'=>$page-1], [])).'">‹ Önceki</a>';
        }
        for ($p=$startP; $p<=$endP; $p++){
            $cls = 'page-link'.($p==$page?' active':'');
            echo '<a class="'.$cls.'" href="?'.h(keep_params(['page'=>$p], [])).'">'.h($p).'</a>';
        }
        if ($page < $total_pages) {
            echo '<a class="page-link" href="?'.h(keep_params(['page'=>$page+1], [])).'">Sonraki ›</a>';
            echo '<a class="page-link" href="?'.h(keep_params(['page'=>$total_pages], [])).'">Son »</a>';
        }
        ?>
      </div>
      <form method="get" style="display:flex; gap:8px; align-items:center">
        <?php
          foreach (['q','status','start_date','end_date','arac_id','firma_id'] as $keep) {
            if (isset($_GET[$keep]) && $_GET[$keep] !== '') {
              echo '<input type="hidden" name="'.h($keep).'" value="'.h($_GET[$keep]).'">';
            }
          }
        ?>
        <span class="label" style="margin:0">Sayfa başı</span>
        <select name="per_page">
          <?php foreach ([20,30,50,100,200] as $pp) {
            $sel = ($pp==$per_page)?'selected':'';
            echo '<option value="'.$pp.'" '.$sel.'>'.$pp.'</option>';
          } ?>
        </select>
        <button class="btn btn-secondary" type="submit">Uygula</button>
      </form>
    </div>
  </form>
</div>

<script>
(function(){
  const checkAll = document.getElementById('checkAll');
  const checks = Array.from(document.querySelectorAll('.rowCheck'));
  const selCount = document.getElementById('selCount');

  function refreshCount(){
    const c = checks.filter(ch => ch.checked).length;
    selCount.textContent = c;
  }
  if (checkAll){
    checkAll.addEventListener('change', ()=>{
      checks.forEach(ch => ch.checked = checkAll.checked);
      refreshCount();
    });
  }
  checks.forEach(ch => ch.addEventListener('change', refreshCount));
  refreshCount();
})();
</script>
</body>
</html>
