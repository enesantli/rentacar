arac_resim_sil.php
<?php
// htdocs/rentacars/arac_resim_sil.php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
require_once __DIR__ . '/baglan.php';

function back($id, $p=[]){
  $q = http_build_query($p);
  header("Location: arac_galeri.php?id={$id}" . ($q ? "&$q" : ""));
  exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') die("Geçersiz istek.");
if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf_token'] ?? '')) die("Güvenlik doğrulaması başarısız.");

if (!isset($_POST['rid']) || !ctype_digit($_POST['rid'])) die("Geçersiz ID.");
$rid = (int)$_POST['rid'];

/* Resim kaydını getir */
$st = $baglan->prepare("SELECT r.id, r.arac_id, r.dosya, a.resim AS kapak FROM arac_resimler r JOIN araclar a ON a.id=r.arac_id WHERE r.id=?");
$st->bind_param("i",$rid); $st->execute();
$row = $st->get_result()->fetch_assoc(); $st->close();
if (!$row) die("Kayıt bulunamadı.");
$aid = (int)$row['arac_id'];

/* Kapak ise araclar.resim'i boşalt */
if (!empty($row['kapak']) && $row['kapak'] === $row['dosya']) {
  // NOT NULL kolon ama boş string kabul ediyor; listede "Yok" görünür.
  $u = $baglan->prepare("UPDATE araclar SET resim='' WHERE id=?");
  $u->bind_param("i",$aid); $u->execute(); $u->close();
}

/* DB'den sil */
$del = $baglan->prepare("DELETE FROM arac_resimler WHERE id=?");
$del->bind_param("i",$rid);
if ($del->execute()) {
  $del->close();
  $path = __DIR__ . "/uploads/" . $row['dosya'];
  if (is_file($path)) @unlink($path);
  back($aid, ['msg'=>'Resim silindi.']);
} else {
  $e = $del->error; $del->close();
  back($aid, ['err'=>"Hata: $e"]);
}
