api_arac_ara.php
<?php
/************************************************************
 * api_arac_ara.php
 * Araçlar tablosunda canlı arama (JSON)
 * Sorgu parametreleri:
 *   q (zorunlu, min 2 karakter), limit (ops., varsayılan 10)
 * Dönüş: { items: [ {id, title, meta, label} ] }
 ************************************************************/

session_start();
header('Content-Type: application/json; charset=UTF-8');

// Basit erişim kontrolü: giriş yapılmış olsun
if (!isset($_SESSION['user_role'])) {
    http_response_code(401);
    echo json_encode(['error'=>'Auth required']);
    exit;
}

$q = trim($_GET['q'] ?? '');
$limit = (int)($_GET['limit'] ?? 10);
$limit = max(1, min(25, $limit));

if (mb_strlen($q, 'UTF-8') < 2) {
    echo json_encode(['items'=>[]]);
    exit;
}

/* PDO */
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
    echo json_encode(['error'=>'DB connect error']);
    exit;
}

/* Arama: marka / model / plaka */
$sql = "
    SELECT id, marka, model, plaka
    FROM araclar
    WHERE (marka LIKE :q OR model LIKE :q OR plaka LIKE :q)
    ORDER BY id DESC
    LIMIT :lim
";

try {
    $stmt = $pdo->prepare($sql);
    $like = "%{$q}%";
    $stmt->bindValue(':q', $like, PDO::PARAM_STR);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error'=>'Query error']);
    exit;
}

$items = [];
foreach ($rows as $r) {
    $title = trim(($r['marka'] ?? '').' '.($r['model'] ?? ''));
    $meta  = 'Plaka: '.($r['plaka'] ?: '—').' • ID: '.(int)$r['id'];
    $label = ($title ? $title : 'Araç').' (#'.(int)$r['id'].')';
    $items[] = [
        'id'    => (int)$r['id'],
        'title' => $title,
        'meta'  => $meta,
        'label' => $label,
    ];
}

echo json_encode(['items'=>$items], JSON_UNESCAPED_UNICODE);
