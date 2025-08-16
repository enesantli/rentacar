musteri_sil.php
<?php
// htdocs/rentacars/musteri_sil.php
session_start();
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
require_once __DIR__ . "/baglan.php";

function back($msg=''){ header("Location: musteriler.php".($msg?"?msg=".urlencode($msg):"")); exit(); }

if ($_SERVER['REQUEST_METHOD']!=='POST') back("Geçersiz istek.");
if (($_POST['csrf']??'') !== ($_SESSION['csrf_token']??'')) back("Güvenlik doğrulaması başarısız.");

$id = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
if (!$id) back("Geçersiz ID.");

$st=$baglan->prepare("DELETE FROM musteriler WHERE id=?");
$st->bind_param("i",$id);
if ($st->execute()) back("Müşteri silindi."); else back("Hata: ".$st->error);
