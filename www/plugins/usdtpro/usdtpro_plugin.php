<?php
/*
ALTER TABLE `pay_order` ADD `usdtpro` DECIMAL(10,5) NULL; 
*/
class usdtpro_plugin
{
    public static $info = [
        'name'        => 'usdtpro',
        'showname'    => 'USDTPRO V2',
        'author'      => 'QQ1606621674',
        'link'        => '',
        'types'       => ['usdt','qqpay'],
        'inputs' => [
            'address' => [
                'name' => 'USDT TRC20地址',
                'type' => 'input',
                'note' => '',
            ],
            'rate' => [
                'name' => '汇率 $1 = ￥?',
                'type' => 'input',
                'note' => '',
            ],
            'timeout' => [
                'name' => '超时时间（秒）',
                'type' => 'input',
                'note' => '',
            ],
        ],
        'select' => null,
        'note' => '宝塔定时任务监控<br>任务类型：Shell脚本<br>执行周期：N秒 3秒（根据实际情况调节）<br>执行用户：www<br>脚本内容：<br>php /www/wwwroot/网站目录/plugins/usdtpro/monitor.php<br><br>说明：脚本会自动遍历所有启用的usdtpro通道，无需手动指定通道ID',
        'bindwxmp' => false,
        'bindwxa' => false,
    ];
    public static function submit(){
        global $order, $channel, $DB;
        $rate = floatval($channel['rate']);
        if($rate <= 0) $rate = 7.0;
        $unique_usdt = round($order['realmoney'] / $rate, 6);
        $timeout = intval($channel['timeout']);
        if($timeout <= 0) $timeout = 600;
        while ($same = $DB->getRow('SELECT * FROM `pre_order` WHERE `channel` = :channel AND `usdtpro` = :usdtpro AND UNIX_TIMESTAMP(`addtime`) + :timeout >= :time', [':channel'=>$order['channel'], ':usdtpro'=>$unique_usdt, ':timeout'=>$timeout, ':time'=>time()])){
            $unique_usdt += 0.000001;
        }
        $DB->update('order', ['usdtpro'=>$unique_usdt], ['trade_no'=>$order['trade_no']]);
        return ['type'=>'jump','url'=>'/pay/leader/' . TRADE_NO . '/'];
    }
    public static function leader(){
        global $order, $channel, $cdnpublic;
        $trade_no = $order['trade_no'];
        $address = $channel['address'];
        $usdt = isset($order['usdtpro']) ? $order['usdtpro'] : null;
        if(empty($usdt)){
            $rate = floatval($channel['rate']);
            if($rate <= 0) $rate = 7.0;
            $usdt = round($order['realmoney'] / $rate, 6);
        }
        $add_time = strtotime($order['addtime']);
        $timeout = intval($channel['timeout']);
        if($timeout <= 0) $timeout = 600;
        $timeout_time = $add_time + $timeout;
        $rest_time = $timeout_time - time();
        if($rest_time <= 0) sysmsg('订单超时');
        require __DIR__ . '/leader.php';
    }
}