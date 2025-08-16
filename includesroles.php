includes/roles.php
<?php
// includes/roles.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

/**
 * Geçerli kullanıcının rolünü döndürür
 */
function current_role(): string {
    return $_SESSION['role'] ?? 'viewer';
}

/**
 * Minimum role yetkisi kontrolü (admin > editor > viewer)
 */
function role_at_least(string $need): bool {
    $rank = ['viewer'=>1, 'editor'=>2, 'admin'=>3];
    $have = $rank[current_role()] ?? 1;
    $req  = $rank[$need] ?? 1;
    return $have >= $req;
}

/**
 * Tam olarak belirtilen role sahip mi?
 */
function role_is(string $exact): bool {
    return current_role() === $exact;
}

/**
 * Sadece belirtilen role izin ver
 */
function require_role(string $exact): void {
    if (!role_is($exact)) {
        http_response_code(403);
        echo "Erişim engellendi. (Gerekli rol: {$exact})";
        exit;
    }
}

/**
 * Belirtilen minimum rolden aşağısına izin verme
 */
function require_min_role(string $need): void {
    if (!role_at_least($need)) {
        http_response_code(403);
        echo "Erişim engellendi. (Gerekli minimum rol: {$need})";
        exit;
    }
}
