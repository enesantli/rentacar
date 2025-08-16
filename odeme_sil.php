odeme_sil.php
<?php
// htdocs/rentacars/odeme_sil.php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
require_once __DIR__ . "/baglan.php";

function back($rez_id,$msg=''){ header("Location: rezervasyon_duzenle.php?id=".$rez_id.($msg?"&msg=".urlencode($msg):"")); exit(); }

if ($_SERVER['REQUEST_METHOD']!=='POST') back(0,"Geçersiz istek.");
if (($_POST['csrf']??'') !== ($_SESSION['csrf_token']??'')) back((int)($_POST['rez_id']??0),"Güvenlik hatası.");

$rez_id = isset($_POST['rez_id']) && ctype_digit($_POST['rez_id']) ? (int)$_POST['rez_id'] : 0;
$id     = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
if (!$rez_id || !$id) back($rez_id,"Eksik bilgi.");

$st=$baglan->prepare("DELETE FROM odemeler WHERE id=? AND rezervasyon_id=?");
$st->bind_param("ii",$id,$rez_id);
if ($st->execute()) back($rez_id,"Ödeme silindi."); else back($rez_id,"Hata: ".$st->error);
