logout.php
<?php
declare(strict_types=1);
if (!isset($_SESSION)) session_start();
session_unset();
session_destroy();
header('Location: login.php');
exit;
