<?php
header('Content-Type: text/plain; charset=UTF-8');
require __DIR__ . '/config.php';

try {
    $pdo->query('SELECT 1');
    echo "OK";
} catch (Throwable $e) {
    echo "ERR: " . $e->getMessage();
}
