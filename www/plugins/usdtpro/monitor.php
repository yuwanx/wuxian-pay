<?php
/**
 * USDT PRO 监控脚本
 * 
 * 使用方式：
 * 1. 自动遍历所有启用的通道（推荐）：php monitor.php
 * 2. 指定单个通道：php monitor.php 通道ID
 * 
 * 宝塔定时任务配置：
 * 任务类型：Shell脚本
 * 执行周期：N秒 3秒（根据实际情况调节）
 * 执行用户：www
 * 脚本内容：php /www/wwwroot/网站目录/plugins/usdtpro/monitor.php
 */

// 跳过授权验证（定时任务脚本不需要授权验证）
define('SKIP_AUTH_CHECK', true);

require dirname(dirname(__DIR__)) . '/includes/common.php';

// 设置脚本可运行时间
if (function_exists('set_time_limit')) {
    @set_time_limit(0);
}

function writeLog($msg){
    $logDir = ROOT . 'data/logs/usdtpro';
    if(!is_dir($logDir)) @mkdir($logDir, 0755, true);
    @file_put_contents($logDir . '/monitor_' . date('Ymd') . '.log', date('Y-m-d H:i:s') . ' ' . $msg . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function bills($address, $timeout){
    if(empty($address)) return [];
    $url = 'https://apilist.tronscan.org/api/token_trc20/transfers?direction=in&limit=300&start=0&start_timestamp=' . ((time() - $timeout - 5) * 1000) . '&end_timestamp=' . (time() * 1000) . '&relatedAddress=' . urlencode($address);
    
    // 使用curl替代file_get_contents，更稳定
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 USDTMonitor');
    $resp = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if($resp === false || $httpCode != 200){
        writeLog('TronScan API请求失败: HTTP=' . $httpCode . ' Error=' . $curlError . ' URL=' . $url);
        return [];
    }
    
    $resp = json_decode($resp, true);
    if(!$resp || !isset($resp['token_transfers']) || !is_array($resp['token_transfers'])){
        writeLog('TronScan API返回异常: ' . json_encode($resp, JSON_UNESCAPED_UNICODE));
        return [];
    }
    $data = [];
    foreach($resp['token_transfers'] as $v) {
        if(!isset($v['finalResult']) || $v['finalResult'] != 'SUCCESS') continue;
        $amount = isset($v['quant']) ? floatval($v['quant']) / 1000000 : 0;
        if($amount <= 0) continue;
        $data[] = [
            'money' => $amount,
            'transaction_id' => isset($v['transaction_id']) ? $v['transaction_id'] : ''
        ];
    }
    return $data;
}

function orders($channel_id, $timeout) {
    global $DB;
    $channel_id = intval($channel_id);
    if($channel_id <= 0) return [];
    $orders = $DB->query('SELECT * FROM `pre_order` WHERE `channel` = :channel AND `status` = 0 AND UNIX_TIMESTAMP(`addtime`) + :timeout >= :time', [':channel'=>$channel_id, ':timeout'=>($timeout + 5), ':time'=>time()])->fetchAll(PDO::FETCH_ASSOC);
    return $orders;
}

function processChannel($channel) {
    global $DB;
    
    $channel_config = json_decode($channel['config'], true);
    if(!$channel_config || empty($channel_config['address'])){
        writeLog('通道ID:' . $channel['id'] . ' 配置错误，缺少USDT地址');
        return ['matched' => 0, 'error' => 1];
    }

    $timeout = isset($channel_config['timeout']) ? intval($channel_config['timeout']) : 600;
    if($timeout <= 0) $timeout = 600;

    writeLog('开始监控 通道ID:' . $channel['id'] . ' 地址:' . $channel_config['address']);

    $bills = bills($channel_config['address'], $timeout);
    $orders = orders($channel['id'], $timeout);

    writeLog('通道ID:' . $channel['id'] . ' 账单记录:' . count($bills) . ' 待处理订单:' . count($orders));

    // 获取已处理的交易ID，防止重复匹配
    $processedTxIds = [];
    $processedRows = $DB->getAll(
        "SELECT api_trade_no FROM pre_order WHERE channel=? AND status=1 AND api_trade_no IS NOT NULL AND api_trade_no!=''",
        [$channel['id']]
    );
    foreach ($processedRows as $row) {
        $processedTxIds[$row['api_trade_no']] = true;
    }

    $matched = 0;
    $errors = 0;
    
    foreach($bills as $bill) {
        // 跳过已处理的交易
        if (!empty($bill['transaction_id']) && isset($processedTxIds[$bill['transaction_id']])) {
            continue;
        }
        
        $order = null;
        $orderKey = null;
        foreach($orders as $k => $o) {
            if(abs(floatval($o['usdtpro']) - $bill['money']) < 0.000001){
                $order = $o;
                $orderKey = $k;
                break;
            }
        }
        if(!$order) continue;
        
        try {
            $api_trade_no = $bill['transaction_id'] ?: ('USDT' . date('YmdHis') . mt_rand(1000, 9999));
            processNotify($order, $api_trade_no);
            $matched++;
            echo '成功回调 订单号：' . $order['trade_no'] . ' USDT:' . $bill['money'] . PHP_EOL;
            writeLog('成功回调 订单号:' . $order['trade_no'] . ' USDT:' . $bill['money']);
            if($orderKey !== null) unset($orders[$orderKey]);
            if (!empty($bill['transaction_id'])) {
                $processedTxIds[$bill['transaction_id']] = true;
            }
        } catch (Exception $e) {
            $errors++;
            echo '回调失败 订单号：' . $order['trade_no'] . ' 错误：' . $e->getMessage() . PHP_EOL;
            writeLog('回调失败 订单号:' . $order['trade_no'] . ' 错误:' . $e->getMessage());
        }
    }

    writeLog('通道ID:' . $channel['id'] . ' 监控结束 匹配:' . $matched . ' 错误:' . $errors);
    return ['matched' => $matched, 'error' => $errors];
}

// 主逻辑
$totalMatched = 0;
$totalErrors = 0;

// 检查是否指定了通道ID
if(isset($argv[1])){
    $channel_id = intval($argv[1]);
    if($channel_id <= 0){
        echo '通道ID必须是正整数' . PHP_EOL;
        exit(1);
    }
    
    $channel = $DB->getRow('SELECT * FROM `pre_channel` WHERE `plugin` = \'usdtpro\' AND `id` = :id;', [':id'=>$channel_id]);
    if(!$channel){
        echo '通道不存在或不是usdtpro通道' . PHP_EOL;
        exit(1);
    }
    
    $result = processChannel($channel);
    $totalMatched = $result['matched'];
    $totalErrors = $result['error'];
} else {
    // 自动遍历所有启用的usdtpro通道
    $channels = $DB->getAll('SELECT * FROM `pre_channel` WHERE `plugin` = \'usdtpro\' AND `status` = 1;');
    
    if(!$channels){
        echo '没有启用的usdtpro通道' . PHP_EOL;
        writeLog('没有启用的usdtpro通道');
        exit(0);
    }
    
    echo '找到 ' . count($channels) . ' 个启用的usdtpro通道' . PHP_EOL;
    writeLog('开始批量监控，共' . count($channels) . '个通道');
    
    foreach($channels as $channel){
        $result = processChannel($channel);
        $totalMatched += $result['matched'];
        $totalErrors += $result['error'];
    }
}

echo '监控完成 总匹配:' . $totalMatched . ' 总错误:' . $totalErrors . PHP_EOL;
writeLog('监控完成 总匹配:' . $totalMatched . ' 总错误:' . $totalErrors);
