sozlesme.php
<?php
require_once __DIR__.'/auth.php';
require_login();
$pdo = db();

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* Firma bilgileri (istersen config.php'ye de taşıyabilirsin) */
$COMPANY = [
  'name'    => 'RentACars LTD. ŞTİ.',
  'address' => 'İstiklal Cd. No:123 Beyoğlu / İstanbul',
  'phone'   => '+90 (212) 000 00 00',
  'email'   => 'info@rentacars.local',
  'tax'     => 'Vergi Dairesi/No: Beyoğlu VD 1234567890'
];

/* Parametre ve veri */
$id = isset($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(400); echo "Geçersiz sözleşme."; exit; }

$sql = "SELECT r.*,
               CONCAT(a.marka,' ',a.model,' ',a.yil) AS arac_adi, a.marka, a.model, a.yil, a.yakit, a.vites,
               CONCAT(m.ad,' ',m.soyad) AS musteri_adi, m.ad, m.soyad, m.telefon, m.eposta
        FROM rezervasyonlar r
        LEFT JOIN araclar a ON a.id=r.arac_id
        LEFT JOIN musteriler m ON m.id=r.musteri_id
        WHERE r.id=:id";
$st = $pdo->prepare($sql);
$st->execute([':id'=>$id]);
$R = $st->fetch();
if (!$R) { http_response_code(404); echo "Rezervasyon bulunamadı."; exit; }

/* Sözleşme No */
$contractNo = sprintf("RES-%s-%04d", date('Ym', strtotime($R['baslangic'])), (int)$R['id']);

/* Tarih/süre/ücret */
$gun     = max(1, (int)$R['gun_sayisi']);
$ucret   = (float)$R['gunluk_ucret'];
$toplam  = (float)$R['toplam_tutar'];
$deposit = 0.00; // İstersen depozito alanı eklersin
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sözleşme #<?php echo h($contractNo); ?> • <?php echo h($COMPANY['name']); ?></title>
<style>
:root{
  --ink:#0b132b; --muted:#475569; --line:#e2e8f0; --accent:#16a34a;
}
*{box-sizing:border-box} html,body{margin:0;padding:0;background:#f8fafc;color:#0f172a;font-family:ui-sans-serif,system-ui,-apple-system,Segoe UI,Roboto}
.container{max-width:900px;margin:24px auto;background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden}
.header{display:flex;gap:16px;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--line);background:#0f172a;color:#fff}
.header .title{font-size:20px;font-weight:800;letter-spacing:.3px}
.header .meta{font-size:12px;opacity:.9}
.brand{display:flex;gap:10px;align-items:center}
.brand .logo{width:36px;height:36px;border-radius:8px;background:linear-gradient(135deg,#16a34a,#22c55e)}
.brand .name{font-size:18px;font-weight:800}
.section{padding:18px 22px}
h3{margin:0 0 10px 0;font-size:14px;color:#0f172a}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.kv{display:grid;grid-template-columns:180px 1fr;gap:8px;align-items:center}
.kv .k{color:var(--muted);font-size:12px}
.kv .v{font-weight:600}
.hr{height:1px;background:var(--line);margin:14px 0}
.table{width:100%;border-collapse:collapse}
.table th,.table td{border:1px solid var(--line);padding:8px 10px;text-align:left}
.table th{background:#f1f5f9;color:#0f172a;font-size:12px}
.badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;border:1px solid #e2e8f0;background:#f8fafc}
.footer{display:grid;grid-template-columns:1fr 1fr;gap:24px;padding:18px 22px;border-top:1px solid var(--line)}
.sign{height:80px;border:1px dashed #cbd5e1;border-radius:8px}
.actions{display:flex;gap:8px;justify-content:flex-end;padding:12px 22px}
.btn{padding:10px 12px;border-radius:10px;border:1px solid #cbd5e1;background:#fff;color:#0b132b;cursor:pointer}
.btn.primary{background:#16a34a;color:#052e12;border-color:#16a34a;font-weight:800}
.small{color:#64748b;font-size:12px}
@media print{
  .actions{display:none}
  body{background:#fff}
  .container{border:none;margin:0;max-width:auto}
  @page { size:A4; margin:14mm; }
}
</style>
</head>
<body>

<div class="actions no-print">
  <a class="btn" href="/rentacars/rezervasyonlar.php">← Rezervasyonlar</a>
  <button class="btn primary" onclick="window.print()">Yazdır / PDF</button>
</div>

<div class="container">
  <div class="header">
    <div class="brand">
      <div class="logo"></div>
      <div>
        <div class="name"><?php echo h($COMPANY['name']); ?></div>
        <div class="meta"><?php echo h($COMPANY['address']); ?></div>
      </div>
    </div>
    <div style="text-align:right">
      <div class="title">Araç Kiralama Sözleşmesi</div>
      <div class="meta">Sözleşme No: <strong><?php echo h($contractNo); ?></strong></div>
      <div class="meta">Tarih: <?php echo h(date('d.m.Y')); ?></div>
    </div>
  </div>

  <div class="section">
    <div class="grid">
      <div>
        <h3>Kiraya Veren</h3>
        <div class="kv"><div class="k">Unvan</div><div class="v"><?php echo h($COMPANY['name']); ?></div></div>
        <div class="kv"><div class="k">Adres</div><div class="v"><?php echo h($COMPANY['address']); ?></div></div>
        <div class="kv"><div class="k">Telefon</div><div class="v"><?php echo h($COMPANY['phone']); ?></div></div>
        <div class="kv"><div class="k">E-posta</div><div class="v"><?php echo h($COMPANY['email']); ?></div></div>
        <div class="kv"><div class="k">Vergi</div><div class="v"><?php echo h($COMPANY['tax']); ?></div></div>
      </div>
      <div>
        <h3>Kiracı (Müşteri)</h3>
        <div class="kv"><div class="k">Ad Soyad</div><div class="v"><?php echo h($R['musteri_adi'] ?: ($R['ad'].' '.$R['soyad'])); ?></div></div>
        <div class="kv"><div class="k">Telefon</div><div class="v"><?php echo h($R['telefon'] ?? ''); ?></div></div>
        <div class="kv"><div class="k">E-posta</div><div class="v"><?php echo h($R['eposta'] ?? ''); ?></div></div>
        <div class="kv"><div class="k">TC/Belge No</div><div class="v">……….……….………. (elle doldur)</div></div>
        <div class="kv"><div class="k">Ehliyet No/Tarih</div><div class="v">……….………. / ……… (elle doldur)</div></div>
      </div>
    </div>
  </div>

  <div class="section">
    <h3>Araç Bilgileri</h3>
    <table class="table">
      <thead><tr><th>Araç</th><th>Yakıt</th><th>Vites</th><th>Başlangıç</th><th>Bitiş</th><th>Gün</th><th>Günlük ₺</th><th>Toplam ₺</th><th>Durum</th></tr></thead>
      <tbody>
        <tr>
          <td><?php echo h($R['arac_adi']); ?></td>
          <td><?php echo h($R['yakit'] ?? ''); ?></td>
          <td><?php echo h($R['vites'] ?? ''); ?></td>
          <td><?php echo h($R['baslangic']); ?></td>
          <td><?php echo h($R['bitis']); ?></td>
          <td><?php echo (int)$gun; ?></td>
          <td><?php echo number_format($ucret,2,',','.'); ?></td>
          <td><?php echo number_format($toplam,2,',','.'); ?></td>
          <td><span class="badge"><?php echo h($R['durum']); ?></span></td>
        </tr>
      </tbody>
    </table>

    <div class="grid" style="margin-top:12px">
      <div class="kv"><div class="k">Teslim Yeri / Tarihi</div><div class="v">……………… / ………</div></div>
      <div class="kv"><div class="k">İade Yeri / Tarihi</div><div class="v">……………… / ………</div></div>
      <div class="kv"><div class="k">Teslim KM / Yakıt</div><div class="v">……….. km  •  ………</div></div>
      <div class="kv"><div class="k">İade KM / Yakıt</div><div class="v">……….. km  •  ………</div></div>
      <div class="kv"><div class="k">Depozito</div><div class="v"><?php echo number_format($deposit,2,',','.'); ?> ₺</div></div>
      <div class="kv"><div class="k">Ek Not</div><div class="v">……………………………………………………………………………………………</div></div>
    </div>
  </div>

  <div class="section">
    <h3>Koşullar (Özet)</h3>
    <ol class="small" style="line-height:1.5;margin:0;padding-left:18px">
      <li>Araç, normal kullanım koşullarında ve teslim edildiği şekilde iade edilir. Lastik, jant, iç dış temizlik ve aksesuarlar kiracı sorumluluğundadır.</li>
      <li>Trafik cezaları, OGS/HGS geçişleri ve yakıt giderleri kiracıya aittir.</li>
      <li>Alkol/uyuşturucu etkisi altında kullanım, yetkisiz sürücü veya yasal hız limitlerinin aşılması durumlarında sigorta teminatları geçersizdir.</li>
      <li>Kaza halinde 155/156/112 tutanakları ve alkol raporu tutulmadan araç hareket ettirilmez; en geç 24 saat içinde kiraya verene bildirilir.</li>
      <li>Geç iade günlük ücret üzerinden ek faturalandırılır. Hasar/eksik yakıt/eksik aksesuar bedelleri toplam ücrete eklenir.</li>
      <li>Kişisel veriler yalnızca sözleşmenin ifası ve yasal yükümlülükler kapsamında işlenir.</li>
    </ol>
  </div>

  <div class="footer">
    <div>
      <div class="small" style="margin-bottom:6px">Kiraya Veren</div>
      <div class="sign"></div>
      <div class="small"><?php echo h($COMPANY['name']); ?></div>
    </div>
    <div>
      <div class="small" style="margin-bottom:6px">Kiracı (Müşteri)</div>
      <div class="sign"></div>
      <div class="small"><?php echo h($R['musteri_adi'] ?: ($R['ad'].' '.$R['soyad'])); ?></div>
    </div>
  </div>
</div>

</body>
</html>
