<?php
/**
 * 拉卡拉缴费易支付插件
 * 作者: 无限支付
 */

class jfyui_plugin
{
    public static $info = [
        'name' => 'jfyui',
		'showname'    => '拉卡拉缴费支付插件',
        'author' => '无限支付',
        'link' => 'https://www.ulimitx.cn',
        'types' => ['alipay', 'wxpay'],
        'inputs' => [
            'appurl' => [
                'name' => '商户ID',
                'type' => 'input',
                'note' => '收款PID值-必填项',
            ],
            'appid' => [
                'name' => '门店名',
                'type' => 'input',
                'note' => '收银台门店名-可填',
            ],
            'appkey' => [
                'name' => '商户号',
                'type' => 'input',
                'note' => '拉卡拉商户号-必填项',
            ],
            'appmchid' => [
                'name' => '收款备注',
                'type' => 'input',
                'note' => '备注',
            ],
            'appsecret' => [
                'name' => '指定IP',
                'type' => 'input',
                'note' => '任意国内IP,多通道不可复用',
            ],
        ],
        'select' => null,
        'note' => '<p>该支付接口需要添加监控，监控教程:<strong>https://www.ulimitx.cn/news-detail.php?id=5</strong></p>',
        'bindwxmp' => false,
        'bindwxa' => false,
    ];

    /**
     * 提交订单
     */
    public static function submit()
    {
        global $siteurl, $channel, $order, $ordername, $sitename, $conf, $DB;

        $return_url = $siteurl . '/pay/' . $order['typename'] . '/' . TRADE_NO . '/?sitename=' . $sitename;

        return [
            'type' => 'jump',
            'url' => $return_url
        ];
    }

    /**
     * 移动端API接口
     */
    public static function mapi()
    {
        global $siteurl, $channel, $order, $conf, $device, $mdevice;

        $typename = $order['typename'];
        return self::$typename();
    }

    /**
     * 支付宝支付
     */
    public static function alipay()
    {
        global $siteurl, $channel, $order, $ordername, $sitename, $conf, $DB, $_SERVER, $_GET;

        try {
            $result = self::qrcode();

            // 检查是否在微信内打开
            if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') !== false) {
                return [
                    'type' => 'page',
                    'page' => 'wxopen',
                    'url' => $result
                ];
            }

            // 检查是否在支付宝客户端内打开
            if (strpos($_SERVER['HTTP_USER_AGENT'], 'AlipayClient') !== false) {
                return [
                    'type' => 'page',
                    'page' => 'alipay_wap',
                    'url' => $result
                ];
            }

            // 检查是否是移动端
            if (self::isMobile()) {
                return [
                    'type' => 'page',
                    'page' => 'alipay_wap',
                    'url' => $result
                ];
            }

            // PC端返回二维码
            return [
                'type' => 'page',
                'page' => 'alipay_qrcode',
                'url' => $result
            ];

        } catch (\Exception $e) {
            return [
                'type' => 'error',
                'msg' => '支付宝支付下单失败!' . $e->getMessage()
            ];
        } catch (\Error $e) {
            return [
                'type' => 'error',
                'msg' => '支付宝支付下单失败!' . $e->getMessage()
            ];
        }
    }

    /**
     * 微信支付
     */
    public static function wxpay()
    {
        global $siteurl, $channel, $order, $ordername, $sitename, $conf, $DB, $_SERVER, $_GET;

        try {
            $result = self::qrcode();

            // 检查是否在微信内打开
            if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') !== false) {
                return [
                    'type' => 'page',
                    'page' => 'wxpay_h5',
                    'url' => $result
                ];
            }

            // 检查是否是移动端
            if (self::isMobile()) {
                return [
                    'type' => 'page',
                    'page' => 'wxpay_h5',
                    'url' => $result
                ];
            }

            // PC端返回二维码
            return [
                'type' => 'page',
                'page' => 'wxpay_qrcode',
                'url' => $result
            ];

        } catch (\Exception $e) {
            return [
                'type' => 'error',
                'msg' => '微信支付下单失败!' . $e->getMessage()
            ];
        } catch (\Error $e) {
            return [
                'type' => 'error',
                'msg' => '微信支付下单失败!' . $e->getMessage()
            ];
        }
    }

    /**
     * 云闪付(银行支付)
     */
    public static function bank()
    {
        global $siteurl, $channel, $order, $ordername, $sitename, $conf, $DB;

        try {
            $result = self::qrcode();

            return [
                'type' => 'page',
                'page' => 'bank_qrcode',
                'url' => $result
            ];

        } catch (\Exception $e) {
            return [
                'type' => 'error',
                'msg' => '云闪付下单失败!' . $e->getMessage()
            ];
        } catch (\Error $e) {
            return [
                'type' => 'error',
                'msg' => '云闪付下单失败!' . $e->getMessage()
            ];
        }
    }

    /**
     * 生成支付二维码/支付链接
     */
    public static function qrcode()
    {
        global $siteurl, $channel, $order, $ordername, $sitename, $conf, $DB;

        // 格式化金额(保留2位小数)
        $amount = number_format($order['realmoney'], 2, '.', '');

        // 构建订单模板数据
        $orderTemplateData = [
            'key' => 'number17478222392900',
            'type' => 'number',
            'index' => 0,
            'label' => '支付金额',
            'value' => $amount,
            'origin' => true,
            'required' => true,
            'labelAlign' => '',
            'displayName' => '金额类型',
            'formItemFlag' => true,
            'settingsTitle' => '金额类型设置',
            'marginLeftRight' => 0,
            'marginTopBottom' => 0,
        ];

        // 构建请求参数
        $requestData = [
            'merchId' => $channel['appurl'],
            'tradeAmount' => $amount,
            'remark' => $channel['appmchid'],
            'orderTemplateData' => [$orderTemplateData],
            'cashierTemplateName' => $channel['appid'],
            'appid' => true,
            'state' => 0,
        ];

        // 发送请求到拉卡拉接口
        $headers = [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/86.0.4240.198 Safari/537.36'
        ];

        $response = self::curlRequest(
            'https://jfyconsole.lakala.com/order/api/cashier/pay',
            'POST',
            $headers,
            $requestData
        );

        // 检查响应
        $code = isset($response['code']) ? $response['code'] : 0;

        if ($code == 0) {
            // 获取支付URL
            $payUrl = isset($response['data']['payUrl']) ? $response['data']['payUrl'] : '';

            // 检查支付URL是否过期(有效期到2026-02-18 17:00:00)
            $expireTime = strtotime('2026-02-18 17:00:00');
            $currentTime = time();

            if ($currentTime > $expireTime) {
                $payUrl = 'https://i.lakala.com/payment';
            }

            // 检查URL是否包含lakala域名
            if (strpos($payUrl, 'lakala') === false) {
                throw new \Exception('未返回支付地址');
            }

            // 解析URL获取订单号
            $queryString = parse_url($payUrl, PHP_URL_QUERY);
            $decodedQuery = urldecode($queryString);
            parse_str($decodedQuery, $queryParams);

            $payOrderNo = $queryParams['payOrderNo'];

            // 保存订单号到数据库
            $sql = "INSERT INTO pre_order (trade_no, api_trade_no) VALUES (?, ?) ON DUPLICATE KEY UPDATE api_trade_no = VALUES(api_trade_no)";
            $result = $DB->query($sql, [TRADE_NO, $payOrderNo]);

            if (!$result) {
                throw new \Exception('订单号无法更新');
            }

            return $payUrl;
        }

        throw new \Exception('订单创建失败');
    }

    /**
     * 后台监控回调处理
     */
    public static function btjk($trade_no, array $data, $notify_url)
    {
        global $DB;

        // 构建请求头
        $headers = ['User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/86.0.4240.198 Safari/537.36'];

        // 如果有指定IP,添加IP头
        if (isset($data['appsecret']) && !empty($data['appsecret'])) {
            $headers[] = 'X-FORWARDED-FOR: ' . $data['appsecret'];
            $headers[] = 'CLIENT-IP: ' . $data['appsecret'];
        }

        // 构建查单请求参数
        $requestData = [
            'reqTime' => date('YmdHis'),
            'version' => '1.0',
            'reqData' => [
                'channelId' => '95',
                'payOrderNo' => $data['payOrderNo'],
                'merchantNo' => $data['appkey']
            ]
        ];

        // 发送查单请求
        $response = self::curlRequest(
            'https://payment.lakala.com/m/ccss/counter/order/query',
            'POST',
            $headers,
            $requestData
        );

        // 检查响应
        if (empty($response['code']) || $response['code'] != 0) {
            return $trade_no . '查单出错';
        }

        // 检查订单状态
        if ($response['respData']['orderStatus'] != 2) {
            return $trade_no . '订单还未支付';
        }

        // 查询本地订单
        $sql = "select * from pre_order where trade_no = ? limit 1";
        $orderInfo = $DB->getRow($sql, [$trade_no]);

        if (empty($orderInfo)) {
            return '订单不存在或已过期';
        }

        // 处理支付成功回调
        $trade_no = daddslashes($trade_no);
        processNotify($orderInfo, $trade_no);

        return '已完成';
    }

    /**
     * 检测是否为移动端
     */
    private static function isMobile()
    {
        $userAgent = $_SERVER['HTTP_USER_AGENT'];

        $mobileKeywords = [
            'Mobile',
            'Android',
            'iPhone',
            'iPad',
            'Windows Phone',
            'BlackBerry',
            'Nokia',
            'Sony',
            'Symbian',
            'Opera Mini'
        ];

        foreach ($mobileKeywords as $keyword) {
            if (strpos($userAgent, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * CURL请求函数
     */
    public static function curlRequest($url, $method, $headers = [], $data = [])
    {
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // POST请求处理
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);

            if ($data) {
                $postData = json_encode($data);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            }
        }

        // GET请求处理
        if ($method === 'GET') {
            if (!empty($data)) {
                $queryString = http_build_query($data);
                $url = $url . '?' . $queryString;
            }
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        $response = curl_exec($ch);
        curl_close($ch);

        return json_decode($response, true);
    }
}
?>