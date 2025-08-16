rezervasyon_durum.php
<?php
// htdocs/rentacars/rezervasyon_durum.php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
require_once __DIR__ . "/baglan.php";

function back($msg=''){ header("Location: rezervasyonlar.php".($msg?"?msg=".urlencode($msg):"")); exit(); }
if ($_SERVER['REQUEST_METHOD']!=='POST') back("Geçersiz istek.");
if (($_POST['csrf']??'') !== ($_SESSION['csrf_token']??'')) back("Güvenlik doğrulaması başarısız.");

$id = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
$action = $_POST['action'] ?? '';
if (!$id || !in_array($action,['confirm','cancel','pending'],true)) back("Geçersiz veri.");

$st=$baglan->prepare("SELECT * FROM rezervasyonlar WHERE id=?");
$st->bind_param("i",$id); $st->execute();
$rez=$st->get_result()->fetch_assoc(); $st->close();
if(!$rez) back("Kayıt bulunamadı.");

/* Çakışma kontrolü sadece confirm için */
if ($action==='confirm') {
  $sql="SELECT COUNT(*) c FROM rezervasyonlar 
        WHERE arac_id=? AND id<>? AND durum IN ('pending','confirmed')
          AND NOT (iade_tarih <= ? OR alis_tarih >= ?)";
  $st=$baglan->prepare($sql);
  $st->bind_param("iiss",$rez['arac_id'],$id,$rez['alis_tarih'],$rez['iade_tarih']);
  $st->execute(); $c=(int)$st->get_result()->fetch_assoc()['c']; $st->close();
  if ($c>0) back("Bu tarihlerde başka rezervasyon var. Onaylanamadı.");
  $new='confirmed';
} elseif ($action==='cancel') {
  $new='cancelled';
} else {
  $new='pending';
}

$u=$baglan->prepare("UPDATE rezervasyonlar SET durum=? WHERE id=?");
$u->bind_param("si",$new,$id);
if ($u->execute()) back("Durum güncellendi: $new"); else back("Hata: ".$u->error);
