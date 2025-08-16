kullanici_sil.php
<?php
// htdocs/rentacars/kullanici_sil.php
session_start();
require_once __DIR__ . '/baglan.php';
if (empty($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
if (($_SESSION['admin_role'] ?? 'admin') !== 'admin') { die("Yetkisiz erişim. (Sadece admin)"); }

if ($_SERVER['REQUEST_METHOD']!=='POST') die("Geçersiz istek.");
if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf_token'] ?? '')) die("Güvenlik doğrulaması başarısız.");
if (!isset($_POST['id']) || !ctype_digit($_POST['id'])) die("Geçersiz ID.");

$id = (int)$_POST['id'];
$me = (int)($_SESSION['admin_id'] ?? 0);

if ($id === $me) die("Kendi hesabınızı silemezsiniz.");

/* Silinecek kullanıcının rolünü bul */
$st = $baglan->prepare("SELECT role FROM admins WHERE id=?");
$st->bind_param("i",$id); $st->execute();
$r = $st->get_result()->fetch_assoc(); $st->close();
if (!$r) die("Kullanıcı bulunamadı.");

if ($r['role']==='admin') {
  $row = $baglan->query("SELECT COUNT(*) c FROM admins WHERE role='admin'")->fetch_assoc();
  if ((int)($row['c'] ?? 0) <= 1) die("Sistemde en az 1 admin kalmalı.");
}

$st = $baglan->prepare("DELETE FROM admins WHERE id=?");
$st->bind_param("i",$id);
if ($st->execute()) { header("Location: kullanicilar.php"); exit(); }
else { die("Hata: ".$st->error); }
