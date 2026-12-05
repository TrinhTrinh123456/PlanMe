<?php
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','httponly'=>true,'samesite'=>'Lax']);
session_start();
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
require_once dirname(__DIR__) . '/config/phan-quyen.php';
$admin = planme_require_admin($pdo);
if (empty($_SESSION['planme_admin_csrf'])) $_SESSION['planme_admin_csrf'] = bin2hex(random_bytes(32));
if (empty($_SESSION['planme_logout_csrf'])) $_SESSION['planme_logout_csrf'] = bin2hex(random_bytes(32));
function admin_h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
