arac_kapak_ayarla.php
<?php
// htdocs/rentacars/arac_kapak_ayarla.php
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

/* Resim + araç bilgisi */
$st = $baglan->prepare("SELECT r.id, r.arac_id, r.dosya FROM arac_resimler r WHERE r.id=?");
$st->bind_param("i",$rid); $st->execute();
$row = $st->get_result()->fetch_assoc(); $st->close();
if (!$row) die("Kayıt bulunamadı.");
$aid = (int)$row['arac_id'];

/* Kapak olarak güncelle */
$u = $baglan->prepare("UPDATE araclar SET resim=? WHERE id=?");
$u->bind_param("si", $row['dosya'], $aid);
if ($u->execute()) { $u->close(); back($aid, ['msg'=>'Kapak resmi güncellendi.']); }
else { $e=$u->error; $u->close(); back($aid, ['err'=>"Hata: $e"]); }
