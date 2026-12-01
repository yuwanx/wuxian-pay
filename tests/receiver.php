<?php
declare(strict_types=1);
$pdo = new PDO('mysql:host=mysql;dbname=zfxt;charset=utf8mb4', getenv('MYSQL_USER'), getenv('MYSQL_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$trade = is_string($_GET['trade_no'] ?? null) ? $_GET['trade_no'] : '';
$event = $_SERVER['HTTP_X_PAYMENT_EVENT_ID'] ?? ('legacy:' . $trade);
$q = $pdo->prepare('SELECT status,uid FROM pay_order WHERE trade_no=?'); $q->execute([$trade]); $row = $q->fetch(PDO::FETCH_ASSOC);
$q = $pdo->prepare('SELECT money FROM pay_user WHERE uid=?'); $q->execute([$row['uid'] ?? 0]); $money = $q->fetchColumn() ?: '0.00';
$mode = $_GET['fixture_mode'] ?? 'success';
$accepted = !in_array($mode, ['fail','not_ack'], true);
$q = $pdo->prepare('INSERT INTO _test_delivery (event_id,trade_no,requests,fulfillments,observed_status,observed_money) VALUES (?,?,1,?,?,?) ON DUPLICATE KEY UPDATE requests=requests+1,fulfillments=GREATEST(fulfillments,VALUES(fulfillments)),observed_status=VALUES(observed_status),observed_money=VALUES(observed_money)');
$q->execute([$event, $trade, $accepted ? 1 : 0, $row['status'] ?? -1, $money]);
if ($mode === 'slow') { usleep(250000); }
if ($mode === 'fail') { http_response_code(503); echo 'failure'; }
elseif ($mode === 'not_ack') { echo 'not success'; }
else { echo 'success'; }
