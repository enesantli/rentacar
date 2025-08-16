<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (empty($_SESSION['user_id'])) {
  $_SESSION['user_id']    = 1;
  $_SESSION['username']   = 'demo';
  $_SESSION['role']       = 'admin';
  $_SESSION['company_id'] = '1';
}
