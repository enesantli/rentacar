admin/arac_detay.php

<?php
// admin/arac_detay.php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

function g($k,$d=null){ return isset($_GET[$k]) ? trim($_GET[$k]) : $d; }

$arac_id = (int) (g('id',0));
if ($arac_id <= 0) {
  http_response_code(400);
  echo "Geçersiz araç ID.";
  exit;
}

// Araç bilgisi
$stmt = $conn->prepare("SELECT a.id, a.firma_id, a.plaka, a.marka, a.model, a.yil, a.durum, a.created_at, a.updated_at,
                               f.firma_adi
                        FROM araclar a
                        LEFT JOIN firmalar f ON f.id = a.firma_id
                        WHERE a.id=?");
$stmt->bind_param('i',$arac_id);
$stmt->execute();
$vehicle = $stmt->get_result()->fetch_assoc();
if (!$vehicle) {
  http_response_code(404);
  echo "Araç bulunamadı.";
  exit;
}

// Görseller
$imgs = [];
$s = $conn->prepare("SELECT id, file_path, file_name, created_at FROM arac_resimleri WHERE arac_id=? ORDER BY id DESC");
$s->bind_param('i',$arac_id);
$s->execute();
$r = $s->get_result();
while($row = $r->fetch_assoc()) $imgs[] = $row;

// Bazı yardımcı label'lar
$durumLabel = ((int)$vehicle['durum']===1) ? 'Aktif' : 'Pasif';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<title>Araç Detay #<?php echo (int)$vehicle['id']; ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{
    --bg:#f6f7fb; --card:#fff; --muted:#6b7280; --primary:#2563eb; --danger:#ef4444; --border:#e5e7eb;
    --ok:#059669; --shadow:0 6px 18px rgba(0,0,0,.06);
  }
  *{box-sizing:border-box}
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;background:var(--bg);margin:0;padding:20px}
  .container{max-width:1200px;margin:0 auto}
  .topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
  h1{margin:0 0 6px}
  .muted{color:var(--muted)}
  .card{background:var(--card);border-radius:16px;box-shadow:var(--shadow);padding:20px}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
  .row{margin-bottom:10px}
  .badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700;border:1px solid #a7f3d0;background:#ecfdf5;color:#065f46}
  .btn{border:0;border-radius:12px;padding:10px 14px;cursor:pointer;font-weight:700;text-decoration:none;display:inline-block}
  .btn-secondary{background:#e5e7eb;color:#111}
  .btn-primary{background:var(--primary);color:#fff}
  .btn-danger{background:var(--danger);color:#fff}
  .thumbs{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px;margin-top:14px}
  .thumb{border:1px solid var(--border);border-radius:12px;background:#fafafa;padding:10px;cursor:pointer;display:flex;flex-direction:column;gap:8px}
  .thumb img{width:100%;height:140px;object-fit:cover;border-radius:8px;display:block;background:#fff}
  .thumb small{color:#444;word-break:break-all}
  .note{font-size:12px;color:var(--muted)}
  .actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
  .split{display:grid;grid-template-columns:2fr 3fr;gap:16px}
  @media(max-width:900px){ .split{grid-template-columns:1fr} }

  /* Lightbox */
  .lightbox{position:fixed;inset:0;background:rgba(0,0,0,.9);display:none;align-items:center;justify-content:center;z-index:9999}
  .lightbox.open{display:flex}
  .lb-img-wrap{position:relative;max-width:92%;max-height:90vh}
  .lb-img{max-width:100%;max-height:90vh;display:block;margin:0 auto;border-radius:12px}
  .lb-close,.lb-prev,.lb-next{
    position:absolute;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.15);
    border:1px solid rgba(255,255,255,.25);color:#fff;padding:10px 14px;border-radius:999px;cursor:pointer;font-weight:800;
    user-select:none
  }
  .lb-close{top:5%;right:3%;transform:none}
  .lb-prev{left:-54px}
  .lb-next{right:-54px}
  @media(max-width:700px){
    .lb-prev{left:6px} .lb-next{right:6px}
  }
</style>
</head>
<body>
<div class="container">
  <div class="topbar">
    <div>
      <h1>Araç Detay — #<?php echo (int)$vehicle['id']; ?> <?php echo htmlspecialchars(trim(($vehicle['marka']??'')." ".($vehicle['model']??''))); ?></h1>
      <div class="muted">
        Firma: <strong><?php echo htmlspecialchars($vehicle['firma_adi'] ?? '—'); ?></strong> •
        Plaka: <strong><?php echo htmlspecialchars($vehicle['plaka'] ?? '—'); ?></strong> •
        Yıl: <strong><?php echo htmlspecialchars((string)($vehicle['yil'] ?? '—')); ?></strong> •
        Durum: <span class="badge"><?php echo htmlspecialchars($durumLabel); ?></span>
      </div>
    </div>
    <div class="actions">
      <a class="btn btn-secondary" href="/rentacars/admin">Admin Ana Sayfa</a>
      <a class="btn btn-secondary" href="/rentacars/admin/arac_resim_yukle.php?arac_id=<?php echo (int)$vehicle['id']; ?>">Görsel Yükle</a>
    </div>
  </div>

  <div class="split">
    <div class="card">
      <h3 style="margin-top:0">Araç Bilgileri</h3>
      <div class="row"><strong>Marka/Model:</strong> <?php echo htmlspecialchars(($vehicle['marka']??'').' '.($vehicle['model']??'')); ?></div>
      <div class="row"><strong>Plaka:</strong> <?php echo htmlspecialchars($vehicle['plaka'] ?? '—'); ?></div>
      <div class="row"><strong>Yıl:</strong> <?php echo htmlspecialchars((string)($vehicle['yil'] ?? '—')); ?></div>
      <div class="row"><strong>Firma:</strong> <?php echo htmlspecialchars($vehicle['firma_adi'] ?? '—'); ?></div>
      <div class="row"><strong>Durum:</strong> <?php echo htmlspecialchars($durumLabel); ?></div>
      <div class="note">Düzenleme ekranını ileride ayrı bir sayfaya alacağız; şu an odak: görsel galeri.</div>
      <div class="actions" style="margin-top:8px">
        <a class="btn btn-primary" href="/rentacars/admin/arac_resim_yukle.php?arac_id=<?php echo (int)$vehicle['id']; ?>">Bu araca görsel ekle</a>
      </div>
    </div>

    <div class="card">
      <h3 style="margin-top:0">Galeri</h3>
      <?php if (!$imgs): ?>
        <div class="note">Bu araca ait görsel bulunamadı. <a href="/rentacars/admin/arac_resim_yukle.php?arac_id=<?php echo (int)$vehicle['id']; ?>">Görsel yükleyin.</a></div>
      <?php else: ?>
        <div class="thumbs" id="thumbs">
          <?php foreach ($imgs as $i): ?>
            <div class="thumb" data-src="<?php echo htmlspecialchars($i['file_path']); ?>">
              <img src="<?php echo htmlspecialchars($i['file_path']); ?>" alt="">
              <small><?php echo htmlspecialchars($i['file_name']); ?></small>
              <span class="note"><?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($i['created_at']))); ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Lightbox -->
<div class="lightbox" id="lightbox" aria-hidden="true">
  <div class="lb-img-wrap">
    <button class="lb-close" id="lbClose" title="Kapat">✕</button>
    <button class="lb-prev" id="lbPrev" title="Önceki">‹</button>
    <img class="lb-img" id="lbImg" src="" alt="">
    <button class="lb-next" id="lbNext" title="Sonraki">›</button>
  </div>
</div>

<script>
(function(){
  const thumbs = Array.from(document.querySelectorAll('.thumb'));
  const lb = document.getElementById('lightbox');
  const lbImg = document.getElementById('lbImg');
  const btnPrev = document.getElementById('lbPrev');
  const btnNext = document.getElementById('lbNext');
  const btnClose = document.getElementById('lbClose');

  if(!thumbs.length) return;

  let idx = 0;
  function openAt(i){
    idx = i;
    const src = thumbs[idx].dataset.src;
    lbImg.src = src;
    lb.classList.add('open');
    lb.setAttribute('aria-hidden','false');
  }
  function close(){
    lb.classList.remove('open');
    lb.setAttribute('aria-hidden','true');
    lbImg.src = '';
  }
  function prev(){
    idx = (idx - 1 + thumbs.length) % thumbs.length;
    lbImg.src = thumbs[idx].dataset.src;
  }
  function next(){
    idx = (idx + 1) % thumbs.length;
    lbImg.src = thumbs[idx].dataset.src;
  }

  thumbs.forEach((t,i)=> t.addEventListener('click', ()=> openAt(i)));
  btnClose.addEventListener('click', close);
  btnPrev.addEventListener('click', prev);
  btnNext.addEventListener('click', next);
  document.addEventListener('keydown', (e)=>{
    if(!lb.classList.contains('open')) return;
    if(e.key==='Escape') close();
    if(e.key==='ArrowLeft') prev();
    if(e.key==='ArrowRight') next();
  });
  lb.addEventListener('click',(e)=>{ if(e.target===lb) close(); });
})();
</script>
</body>
</html>
