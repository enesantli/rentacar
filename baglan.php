baglan.php
<?php
// htdocs/rentacars/baglan.php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'rentacars';

$baglan = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
$baglan->set_charset('utf8mb4');

date_default_timezone_set('Europe/Istanbul');
