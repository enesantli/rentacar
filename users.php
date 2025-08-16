users.php
<?php
session_start();
require_once "config.php";

/* ------ Oturum / Rol ------ */
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php"); exit;
}
$isAdmin = isset($_SESSION["role"]) && $_SESSION["role"] === "admin";

/* ------ CSRF ------ */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

/* ------ Flash ------ */
$flash = "";
if (isset($_SESSION['flash'])) { $flash = $_SESSION['flash']; unset($_SESSION['flash']); }

/* ------ Parametreler (sayfa, filtre, arama, sıralama) ------ */
$page      = max(1, (int)($_GET['page'] ?? 1));
$per_page  = (int)($_GET['per_page'] ?? 10);
if (!in_array($per_page, [5,10,20,50,100], true)) $per_page = 10;

$q_raw     = trim($_GET['q'] ?? "");
$q_like    = $q_raw !== "" ? "%{$q_raw}%" : null;

$role_raw  = trim($_GET['role'] ?? "");
$role_val  = in_array($role_raw, ["admin","user"], true) ? $role_raw : null;

$sort_raw  = $_GET['sort'] ?? "created_at";
$dir_raw   = strtolower($_GET['dir'] ?? "desc");

/* Sıralama whitelist */
$sortable = ["username","email","role","created_at"];
$sort = in_array($sort_raw, $sortable, true) ? $sort_raw : "created_at";
$dir  = in_array($dir_raw, ["asc","desc"], true) ? $dir_raw : "desc";

/* ------ Dinamik WHERE ------ */
$where   = [];
$params  = [];
$types   = "";

if ($q_like !== null) { $where[]="(username LIKE ? OR email LIKE ?)"; $params[]=$q_like; $params[]=$q_like; $types.="ss"; }
if ($role_val !== null) { $where[]="role = ?"; $params[]=$role_val; $types.="s"; }
$where_sql = $where ? "WHERE ".implode(" AND ", $where) : "";

/* ------ Kayıt sayısı ------ */
$count_sql = "SELECT COUNT(*) AS total FROM users {$where_sql}";
$count_stmt = $conn->prepare($count_sql);
if ($types !== "") { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$count_res = $count_stmt->get_result()->fetch_assoc();
$count_stmt->close();

$total       = (int)($count_res['total'] ?? 0);
$total_pages = max(1, (int)ceil($total / $per_page));
$page        = min($page, $total_pages);
$offset      = ($page - 1) * $per_page;

/* ------ Veri sorgusu ------ */
$list_sql = "SELECT id, username, email, role, created_at
             FROM users
             {$where_sql}
             ORDER BY {$sort} {$dir}
             LIMIT ? OFFSET ?";
$list_stmt = $conn->prepare($list_sql);
if ($types !== "") { $bind_types = $types."ii"; $bind_params = array_merge($params, [$per_page,$offset]); $list_stmt->bind_param($bind_types, ...$bind_params); }
else { $list_stmt->bind_param("ii", $per_page, $offset); }
$list_stmt->execute();
$result = $list_stmt->get_result();
$list_stmt->close();

/* ------ Yardımcılar ------ */
function build_url($overrides = []) {
    $q = $_GET;
    foreach ($overrides as $k=>$v) { if ($v === null) unset($q[$k]); else $q[$k]=$v; }
    $path = strtok($_SERVER["REQUEST_URI"], '?');
    return htmlspecialchars($path . (empty($q) ? "" : "?".http_build_query($q)));
}
function build_export_url() {
    $q = $_GET;
    $path = "users_export_csv.php";
    return htmlspecialchars($path . (empty($q) ? "" : "?".http_build_query($q)));
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kullanıcılar</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { font-family: Arial, sans-serif; background:#f4f4f4; }
        .container { width:95%; max-width:1200px; margin:24px auto; }
        .top-menu { display:flex; gap:8px; margin-bottom:16px; }
        .top-menu a, .btn { text-decoration:none; padding:8px 12px; background:#007bff; color:#fff; border-radius:6px; border:none; cursor:pointer; display:inline-block; }
        .top-menu a:hover { background:#0056b3; }
        h2 { margin:6px 0 12px; }
        .alert { padding:10px 12px; border-radius:6px; margin-bottom:12px; background:#e7f3ff; border:1px solid #b3d7ff; color:#084298; }
        .no-access { padding:12px; background:#fff3cd; border:1px solid #ffe69c; color:#664d03; border-radius:6px; margin-bottom:12px; }
        .toolbar { display:flex; flex-wrap:wrap; gap:10px; justify-content:space-between; align-items:center; margin:12px 0; }
        .filters { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
        .filters input, .filters select { padding:8px 10px; border:1px solid #ddd; border-radius:6px; }
        .filters .btn-apply { background:#0d6efd; }
        .filters .btn-clear { background:#6c757d; }
        .muted { color:#666; font-size:13px; }
        table { width:100%; border-collapse: collapse; background:#fff; box-shadow:0 2px 6px rgba(0,0,0,0.08); }
        thead { background:#333; color:#fff; }
        th, td { padding:12px; text-align:center; border-bottom:1px solid #eee; }
        tr:hover { background:#fafafa; }
        .btn-edit { background:#28a745; }
        .btn-delete { background:#dc3545; }
        .btn-add { background:#198754; }
        .btn-export { background:#20c997; }
        .btn-bulk { background:#dc3545; }
        .actions { display:flex; gap:6px; justify-content:center; }
        form.inline { display:inline; margin:0; }
        .badge { padding:2px 8px; border-radius:999px; font-size:12px; color:#fff; cursor:default; }
        .badge-admin { background:#6f42c1; }
        .badge-user  { background:#0d6efd; }
        .badge-toggle { cursor:pointer; }
        .pagination { display:flex; gap:6px; flex-wrap:wrap; align-items:center; margin-top:12px; }
        .page-link { padding:6px 10px; border:1px solid #ddd; border-radius:6px; background:#fff; text-decoration:none; color:#333; }
        .page-link.active { background:#0d6efd; color:#fff; border-color:#0d6efd; }
        .page-link.disabled { opacity:.5; pointer-events:none; }
        .perpage { display:flex; align-items:center; gap:6px; }
        .th-sort a { color:#fff; text-decoration:none; }
        .th-sort a span { font-size:11px; opacity:.9; }
        .count { display:flex; gap:10px; align-items:center; }
        .table-actions { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .toast { position:fixed; right:16px; bottom:16px; background:#333; color:#fff; padding:10px 12px; border-radius:8px; display:none; }
        .toast.show { display:block; }
        .loading { opacity:.5; pointer-events:none; }
    </style>
</head>
<body>
<div class="container">

    <div class="top-menu">
        <a href="dashboard.php">Dashboard</a>
        <?php if ($isAdmin): ?>
            <a class="btn btn-add" href="add_user.php">Yeni Kullanıcı Ekle</a>
        <?php endif; ?>
        <a href="logout.php">Çıkış</a>
    </div>

    <h2>Kullanıcı Listesi</h2>

    <?php if ($flash): ?><div class="alert"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

    <?php if (!$isAdmin): ?>
        <div class="no-access">Not: Yönetici değilsiniz. Listeyi görüntüleyebilirsiniz ancak <strong>ekle/düzenle/sil</strong> işlemleri kapalıdır.</div>
    <?php endif; ?>

    <div class="toolbar">
        <div id="countBox" class="count muted">
            <div>Toplam kayıt: <strong><?= $total ?></strong></div>
            <div>Sayfa: <strong><?= $page ?>/<?= $total_pages ?></strong></div>
        </div>

        <form id="filterForm" method="get" class="filters">
            <input type="text" name="q" value="<?= htmlspecialchars($q_raw) ?>" placeholder="Kullanıcı ara...">
            <select name="role">
                <option value="">Tüm Roller</option>
                <option value="user"  <?= $role_val==='user'  ? 'selected' : '' ?>>user</option>
                <option value="admin" <?= $role_val==='admin' ? 'selected' : '' ?>>admin</option>
            </select>
            <select name="sort">
                <option value="created_at" <?= $sort==='created_at'?'selected':''; ?>>Tarih</option>
                <option value="username"   <?= $sort==='username'  ?'selected':''; ?>>Kullanıcı Adı</option>
                <option value="email"      <?= $sort==='email'     ?'selected':''; ?>>Email</option>
                <option value="role"       <?= $sort==='role'      ?'selected':''; ?>>Rol</option>
            </select>
            <select name="dir">
                <option value="desc" <?= $dir==='desc'?'selected':''; ?>>Azalan</option>
                <option value="asc"  <?= $dir==='asc' ?'selected':''; ?>>Artan</option>
            </select>
            <div class="perpage">
                <label for="pp" class="muted">/Sayfa:</label>
                <select id="pp" name="per_page">
                    <?php foreach([5,10,20,50,100] as $pp): ?>
                        <option value="<?= $pp ?>" <?= $pp===$per_page?'selected':''; ?>><?= $pp ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-apply" type="submit">Uygula</button>
            <a class="btn btn-clear" href="<?= build_url(['q'=>null,'role'=>null,'page'=>1]) ?>">Temizle</a>
            <a class="btn btn-export" id="exportBtn" href="<?= build_export_url() ?>">CSV Dışa Aktar</a>
        </form>
    </div>

    <?php if ($isAdmin): ?>
    <form id="bulkForm" method="post" action="users_bulk_delete.php" onsubmit="return confirm('Seçili kullanıcıları silmek istediğinize emin misiniz?');">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
    <?php endif; ?>

    <div class="table-actions" style="margin-bottom:8px;">
        <?php if ($isAdmin): ?>
            <button type="submit" form="bulkForm" class="btn btn-bulk">Seçilenleri Sil</button>
        <?php endif; ?>
    </div>

    <div id="listWrapper">
        <table>
            <thead>
            <tr>
                <?php if ($isAdmin): ?>
                    <th><input type="checkbox" id="checkAll"></th>
                <?php endif; ?>
                <th>ID</th>
                <th class="th-sort">
                    <?php $next = ($sort==='username' && $dir==='asc')?'desc':'asc'; ?>
                    <a class="sort-link" href="<?= build_url(['sort'=>'username','dir'=>$next,'page'=>1]) ?>">Kullanıcı Adı <span><?= $sort==='username' ? strtoupper($dir) : '' ?></span></a>
                </th>
                <th class="th-sort">
                    <?php $next = ($sort==='email' && $dir==='asc')?'desc':'asc'; ?>
                    <a class="sort-link" href="<?= build_url(['sort'=>'email','dir'=>$next,'page'=>1]) ?>">Email <span><?= $sort==='email' ? strtoupper($dir) : '' ?></span></a>
                </th>
                <th class="th-sort">
                    <?php $next = ($sort==='role' && $dir==='asc')?'desc':'asc'; ?>
                    <a class="sort-link" href="<?= build_url(['sort'=>'role','dir'=>$next,'page'=>1]) ?>">Rol <span><?= $sort==='role' ? strtoupper($dir) : '' ?></span></a>
                </th>
                <th class="th-sort">
                    <?php $next = ($sort==='created_at' && $dir==='asc')?'desc':'asc'; ?>
                    <a class="sort-link" href="<?= build_url(['sort'=>'created_at','dir'=>$next,'page'=>1]) ?>">Oluşturma <span><?= $sort==='created_at' ? strtoupper($dir) : '' ?></span></a>
                </th>
                <th>İşlemler</th>
            </tr>
            </thead>
            <tbody id="tbody">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr data-user-id="<?= (int)$row['id'] ?>">
                        <?php if ($isAdmin): ?>
                            <td><input type="checkbox" name="ids[]" value="<?= (int)$row['id'] ?>"></td>
                        <?php endif; ?>
                        <td><?= (int)$row['id'] ?></td>
                        <td><?= htmlspecialchars($row['username']) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td>
                            <?php if ($isAdmin): ?>
                                <?php if ($row['role'] === 'admin'): ?>
                                    <span class="badge badge-admin badge-toggle" data-role="admin" title="Tıklayın: user yap">admin</span>
                                <?php else: ?>
                                    <span class="badge badge-user badge-toggle" data-role="user" title="Tıklayın: admin yap">user</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <?= $row['role']==='admin' ? '<span class="badge badge-admin">admin</span>' : '<span class="badge badge-user">'.htmlspecialchars($row['role']).'</span>'; ?>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['created_at']) ?></td>
                        <td class="actions">
                            <?php if ($isAdmin): ?>
                                <a class="btn btn-edit" href="edit_user.php?id=<?= (int)$row['id'] ?>">Düzenle</a>
                                <form class="inline" method="post" action="delete_user.php" onsubmit="return confirm('Bu kullanıcıyı silmek istediğinize emin misiniz?');">
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <button type="submit" class="btn btn-delete">Sil</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="<?= $isAdmin?7:6 ?>">Kayıt bulunamadı.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>

        <div id="pagination" class="pagination">
            <a class="page-link <?= $page<=1 ? 'disabled':''; ?>" href="<?= build_url(['page'=>1]) ?>">« İlk</a>
            <a class="page-link <?= $page<=1 ? 'disabled':''; ?>" href="<?= build_url(['page'=>max(1,$page-1)]) ?>">‹ Önceki</a>
            <?php $start=max(1,$page-2); $end=min($total_pages,$page+2); for($p=$start;$p<=$end;$p++): ?>
                <a class="page-link <?= $p===$page?'active':''; ?>" href="<?= build_url(['page'=>$p]) ?>"><?= $p ?></a>
            <?php endfor; ?>
            <a class="page-link <?= $page>=$total_pages ? 'disabled':''; ?>" href="<?= build_url(['page'=>min($total_pages,$page+1)]) ?>">Sonraki ›</a>
            <a class="page-link <?= $page>=$total_pages ? 'disabled':''; ?>" href="<?= build_url(['page'=>$total_pages]) ?>">Son »</a>
        </div>
    </div>

    <?php if ($isAdmin): ?></form><?php endif; ?>
</div>

<div id="toast" class="toast"></div>

<script>
(function(){
    const csrf = '<?= $csrf ?>';
    const isAdmin = <?= $isAdmin ? 'true' : 'false' ?>;

    function qs(sel, el=document){ return el.querySelector(sel); }
    function qsa(sel, el=document){ return Array.from(el.querySelectorAll(sel)); }

    // —— Progressive enhancement: Filtre formunu AJAX’a bağla
    const filterForm = qs('#filterForm');
    const listWrapper = qs('#listWrapper');
    const countBox = qs('#countBox');
    const exportBtn = qs('#exportBtn');

    function buildFetchUrl(url){
        const u = new URL(url, window.location.href);
        // fetch endpoint
        u.pathname = u.pathname.replace(/[^\/]+$/, 'users_fetch.php');
        // sayfa dışı istek işareti
        u.searchParams.set('partial', '1');
        return u.toString();
    }

    async function fetchList(targetUrl){
        try{
            listWrapper.classList.add('loading');
            const res = await fetch(buildFetchUrl(targetUrl), { credentials: 'same-origin' });
            if(!res.ok){ throw new Error('HTTP '+res.status); }
            const html = await res.text();
            // Gelecek HTML içinde #tbody, #pagination ve #countHTML var
            const tmp = document.createElement('div');
            tmp.innerHTML = html;

            const newTbody = qs('#tbody', tmp);
            const newPagination = qs('#pagination', tmp);
            const newCount = qs('#countHTML', tmp);

            if(newTbody && newPagination){
                qs('#tbody').replaceWith(newTbody);
                qs('#pagination').replaceWith(newPagination);
                if(newCount) countBox.innerHTML = newCount.innerHTML;

                // yeni gelen badge’lere listener
                bindRoleToggle();
                // checkAll’ı yeniden bağla
                bindCheckAll();
                // export linkini güncelle (mevcut query ile)
                const currentUrl = new URL(targetUrl, window.location.href);
                exportBtn.href = 'users_export_csv.php' + (currentUrl.search ? currentUrl.search : '');
                // URL’yi pushState ile güncelle (geri/ileri çalışsın)
                window.history.pushState({}, '', targetUrl);
            }
        } catch(e){
            showToast('Liste yüklenirken hata oluştu.');
        } finally {
            listWrapper.classList.remove('loading');
        }
    }

    // Filtre formu submit -> AJAX
    filterForm?.addEventListener('submit', function(ev){
        ev.preventDefault();
        const url = new URL(window.location.href);
        const fd = new FormData(filterForm);
        // formdaki parametreleri URL’e koy
        ['q','role','sort','dir','per_page'].forEach(k=>{
            if(fd.get(k)) url.searchParams.set(k, fd.get(k));
            else url.searchParams.delete(k);
        });
        url.searchParams.set('page', '1'); // filtre değiştiyse 1. sayfa
        fetchList(url.toString());
    });

    // Sayfalandırma ve sıralama linklerini delege et
    listWrapper?.addEventListener('click', function(ev){
        const a = ev.target.closest('a.page-link, a.sort-link');
        if(!a) return;
        ev.preventDefault();
        fetchList(a.href);
    });

    // CSV export linkini formdaki mevcut query ile güncel tut
    exportBtn?.addEventListener('click', function(ev){
        // doğal hareket; href zaten güncelleniyor (fetch sonrası)
    });

    // Tümünü Seç bağlama
    function bindCheckAll(){
        const checkAll = qs('#checkAll');
        if (checkAll) {
            checkAll.addEventListener('change', function(){
                qsa('input[name="ids[]"]', listWrapper).forEach(cb => cb.checked = checkAll.checked);
            });
        }
    }
    bindCheckAll();

    // Rol toggle (mevcut AJAX endpoint)
    function bindRoleToggle(){
        if(!isAdmin) return;
        qsa('.badge-toggle', listWrapper).forEach(el=>{
            el.addEventListener('click', async function(){
                const tr = this.closest('tr');
                const id = tr?.getAttribute('data-user-id');
                if(!id) return;
                if(!confirm('Bu kullanıcının rolünü değiştirmek istiyor musunuz?')) return;

                try{
                    const res = await fetch('users_toggle_role.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({ id, csrf_token: csrf })
                    });
                    const data = await res.json();
                    if(data.success){
                        const roleCellIndex = <?= $isAdmin ? 5 : 4 ?>; // Rol sütununun index’i (1’den değil 0’dan değil: querySelector kullandık)
                        const cells = tr.querySelectorAll('td');
                        const roleCell = cells[roleCellIndex-1]; // n. sütun
                        if(roleCell){
                            if(data.new_role === 'admin'){
                                roleCell.innerHTML = '<span class="badge badge-admin badge-toggle" data-role="admin" title="Tıklayın: user yap">admin</span>';
                            }else{
                                roleCell.innerHTML = '<span class="badge badge-user badge-toggle" data-role="user" title="Tıklayın: admin yap">user</span>';
                            }
                            bindRoleToggle();
                        }
                        showToast('Rol güncellendi: ' + data.new_role);
                    }else{
                        showToast(data.message || 'Rol değiştirilemedi.');
                    }
                }catch(e){
                    showToast('Hata oluştu. Lütfen tekrar deneyin.');
                }
            });
        });
    }
    bindRoleToggle();

    // Toast
    function showToast(msg) {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.classList.add('show');
        setTimeout(()=>t.classList.remove('show'), 2500);
    }

    // Geri/ileri tuşlarında AJAX ile yeniden yükle
    window.addEventListener('popstate', function(){
        fetchList(window.location.href);
    });
})();
</script>
</body>
</html>
