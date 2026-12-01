<?php
declare(strict_types=1);
// Both historical public callback URLs execute the same v2 verifier and durable deduplication.
require_once __DIR__ . '/includes/security/bootstrap.php';
$nosession = true;
$is_api = true;
require_once __DIR__ . '/includes/common.php';
require_once __DIR__ . '/includes/lib/payment/Mepay.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$result = \lib\payment\Mepay::handleNotify();
echo $result['data'];
