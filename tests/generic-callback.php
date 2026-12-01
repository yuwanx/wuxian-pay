<?php
declare(strict_types=1);
require __DIR__ . '/payment-test-bootstrap.php';
$trade=$argv[1]??'';
if ($trade!=='2026113000000000130') { exit(1); }
$row=$DB->getRow('SELECT * FROM pre_order WHERE trade_no=?',[$trade]);
processNotify($row,'concurrent-sdk-130');
echo "GENERIC_CALLBACK_OK\n";
