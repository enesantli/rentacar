<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (!defined('APP_SECRET')) define('APP_SECRET','change-me-please-32+chars');

function action_issue_token(string $action, int $ttl=300): array {
  $exp  = time()+$ttl;
  $uid  = $_SESSION['user_id'] ?? 'guest';
  $cid  = $_SESSION['company_id'] ?? '';
  $salt = $_SESSION['session_id'] ?? session_id();
  $sig  = base64_encode(hash_hmac('sha256', "{$action}|{$uid}|{$cid}|{$exp}{$salt}", APP_SECRET, true));
  return ['ts'=>$exp,'sig'=>$sig];
}
function action_validate_token(string $action, $ts, ?string $sig): bool {
  $ts=(int)$ts; if ($ts<time()) return false;
  $uid=$_SESSION['user_id']??'guest'; $cid=$_SESSION['company_id']??''; $salt=$_SESSION['session_id']??session_id();
  $calc=base64_encode(hash_hmac('sha256', "{$action}|{$uid}|{$cid}|{$ts}{$salt}", APP_SECRET, true));
  return is_string($sig) && hash_equals($calc,$sig);
}
