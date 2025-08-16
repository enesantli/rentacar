includes/csrf.php
<?php
// includes/csrf.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function csrf_token_generate(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_token_validate(string $tokenFromPost): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $tokenFromPost ?? '');
}
