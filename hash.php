hash.php
<?php
// Tarayıcıda: http://localhost/rentacars/hash.php?pw=123456
$pw = $_GET['pw'] ?? '';
if ($pw === '') { die('Kullanım: ?pw=PAROLA'); }
echo password_hash($pw, PASSWORD_BCRYPT);
