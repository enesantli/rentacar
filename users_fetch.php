users_fetch.php
<?php
session_start();
require_once "config.php";

/* Sadece giriş kontrolü; admin şart değil */
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    http_response_code(401);
    echo "Oturum gerekli";
    exit;
}
$isAdmin = isset($_SESSION["role"]) && $_SESSION["role"] === "admin";

/* Parametreler */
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

/* WHERE */
$where = [];
$params = [];
$types  = "";

if ($q_like !== null) { $where[]="(username LIKE ? OR email LIKE ?)"; $params[]=$q_like; $params[]=$q_like; $types.="ss"; }
if ($role_val !== null) { $where[]="role = ?"; $params[]=$role_val; $types.="s"; }
$where_sql = $where ? "WHERE ".implode(" AND ", $where) : "";

/* Kayıt sayısı */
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

/* Veri sorgusu */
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

/* Yardımcı: URL oluştur */
function build_url($overrides = []) {
    $q = $_GET;
    foreach ($overrides as $k=>$v) { if ($v === null) unset($q[$k]); else $q[$k]=$v; }
    $path = strtok($_SERVER["HTTP_REFERER"] ?? '/users.php', '?'); // referer yoksa varsayılan
    return htmlspecialchars($path . (empty($q) ? "" : "?".http_build_query($q)));
}

/* ÇIKTI: sadece tbody + pagination + countHTML (AJAX parçaları) */
?>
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
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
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

<div id="pagination" class="pagination">
    <a class="page-link <?= $page<=1 ? 'disabled':''; ?>" href="<?= build_url(['page'=>1]) ?>">« İlk</a>
    <a class="page-link <?= $page<=1 ? 'disabled':''; ?>" href="<?= build_url(['page'=>max(1,$page-1)]) ?>">‹ Önceki</a>
    <?php $start=max(1,$page-2); $end=min($total_pages,$page+2); for($p=$start;$p<=$end;$p++): ?>
        <a class="page-link <?= $p===$page?'active':''; ?>" href="<?= build_url(['page'=>$p]) ?>"><?= $p ?></a>
    <?php endfor; ?>
    <a class="page-link <?= $page>=$total_pages ? 'disabled':''; ?>" href="<?= build_url(['page'=>min($total_pages,$page+1)]) ?>">Sonraki ›</a>
    <a class="page-link <?= $page>=$total_pages ? 'disabled':''; ?>" href="<?= build_url(['page'=>$total_pages]) ?>">Son »</a>
</div>

<div id="countHTML" style="display:none">
    <div>Toplam kayıt: <strong><?= $total ?></strong></div>
    <div>Sayfa: <strong><?= $page ?>/<?= $total_pages ?></strong></div>
</div>
