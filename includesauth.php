includes/auth.php
<?php
// includes/auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user_id'])) {
    header('Location: /rentacars/index.php?auth=required');
    exit;
}
