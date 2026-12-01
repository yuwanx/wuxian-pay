<?php
/**
 * 支付宝免CK账单查询类
 * 通过支付宝开放平台API查询账单
 */

namespace AlipayNck;

class AlipayBillQuery
{
    private $config;
    private $gatewayUrl = 'https://openapi.alipay.com/gateway.do';

    public function __construct($config)
    {
        $this->config = $config;
    }

    /**
     * 查询收款记录（单次API调用，返回完整结果）
     * @param int $minutes 查询最近多少分钟（默认360分钟=6小时，因为支付宝账单API有数据延迟）
     * @return array ['records' => [...], 'raw' => 原始响应, 'total_items' => 总数, 'api_code' => API返回码, 'api_msg' => API返回消息]
     */
    public function queryReceiveRecords($minutes = 360)
    {
        $startTime = date('Y-m-d H:i:s', strtotime("-{$minutes} minutes"));
        $endTime = date('Y-m-d H:i:s');

        $params = [
            'method' => 'alipay.data.bill.sell.query',
            'version' => '1.0',
            'app_id' => $this->config['app_id'],
            'sign_type' => 'RSA2',
            'timestamp' => date('Y-m-d H:i:s'),
            'charset' => 'utf-8',
            'biz_content' => json_encode([
                'start_time' => $startTime,
                'end_time' => $endTime,
                'type' => 'SELL',
                'page_no' => 1,
                'page_size' => 50
            ])
        ];

        $params['sign'] = $this->generateSign($params);
        $this->log('request', ['start_time' => $startTime, 'end_time' => $endTime, 'app_id' => $this->config['app_id']]);
        $response = $this->curlRequest($params);
        $this->log('response', substr($response, 0, 5000));
        $raw = json_decode($response, true);

        $result = [
            'records' => [],
            'raw' => $raw,
            'total_items' => 0,
            'total_pages' => 0,
            'api_code' => '',
            'api_msg' => '',
            'api_sub_code' => '',
            'api_sub_msg' => '',
        ];

        if (!$raw) {
            throw new \Exception('API响应解析失败');
        }

        $responseKey = 'alipay_data_bill_sell_query_response';
        if (!isset($raw[$responseKey])) {
            $responseKey = array_keys($raw)[0];
        }

        $apiResult = $raw[$responseKey] ?? [];
        $result['api_code'] = $apiResult['code'] ?? '';
        $result['api_msg'] = $apiResult['msg'] ?? '';
        $result['api_sub_code'] = $apiResult['sub_code'] ?? '';
        $result['api_sub_msg'] = $apiResult['sub_msg'] ?? '';
        $result['total_items'] = intval($apiResult['total_size'] ?? $apiResult['total_items'] ?? 0);
        $result['total_pages'] = intval($apiResult['total_pages'] ?? 0);

        if ($result['api_code'] != '10000') {
            throw new \Exception($result['api_msg'] . ($result['api_sub_msg'] ? ': ' . $result['api_sub_msg'] : ''));
        }

        // 解析detail_list（字段名匹配支付宝API实际返回）
        if (isset($apiResult['detail_list']) && is_array($apiResult['detail_list'])) {
            foreach ($apiResult['detail_list'] as $item) {
                if (!is_array($item)) continue;
                // 兼容两种字段名：API实际返回的字段名 + 旧版可能的字段名
                $amount = floatval($item['total_amount'] ?? $item['amount'] ?? 0);
                if ($amount <= 0) continue;
                // 只处理交易成功的记录
                $tradeStatus = $item['trade_status'] ?? '';
                if ($tradeStatus && $tradeStatus !== '成功' && $tradeStatus !== 'TRADE_SUCCESS') continue;
                $result['records'][] = [
                    'trade_no' => $item['alipay_order_no'] ?? $item['trade_no'] ?? '',
                    'merchant_order_no' => $item['merchant_order_no'] ?? '',
                    'amount' => $amount,
                    'type' => $item['trade_type'] ?? $item['type'] ?? '',
                    'time' => $item['gmt_pay'] ?? $item['gmt_datetime'] ?? '',
                    'title' => $item['goods_title'] ?? $item['title'] ?? '',
                    'buyer' => $item['other_account'] ?? $item['buyer_account'] ?? '',
                ];
            }
        }

        return $result;
    }

    /**
     * 生成RSA2签名
     */
    private function generateSign($params)
    {
        // 移除sign参数
        unset($params['sign']);

        // 按字母顺序排序
        ksort($params);

        // 拼接待签名字符串（只排除sign，sign_type必须参与签名）
        $stringToBeSigned = '';
        foreach ($params as $k => $v) {
            if ($v !== '' && $v !== null && $k != 'sign') {
                $stringToBeSigned .= $k . '=' . $v . '&';
            }
        }
        $stringToBeSigned = rtrim($stringToBeSigned, '&');

        // RSA2签名 - 自动识别PKCS#1和PKCS#8格式
        $privateKey = $this->formatPrivateKey($this->config['app_private_key']);

        $key = openssl_pkey_get_private($privateKey);
        if (!$key) {
            throw new \Exception('私钥格式错误，请检查应用私钥是否正确');
        }

        openssl_sign($stringToBeSigned, $sign, $key, OPENSSL_ALGO_SHA256);

        return base64_encode($sign);
    }

    /**
     * 验证支付宝签名
     */
    public function verifySign($params)
    {
        if (empty($params['sign'])) {
            return false;
        }

        $sign = $params['sign'];
        unset($params['sign']);
        unset($params['sign_type']);

        ksort($params);

        $stringToBeSigned = '';
        foreach ($params as $k => $v) {
            if ($v !== '' && $v !== null) {
                $stringToBeSigned .= $k . '=' . $v . '&';
            }
        }
        $stringToBeSigned = rtrim($stringToBeSigned, '&');

        $publicKey = $this->formatPublicKey($this->config['alipay_public_key']);

        $key = openssl_pkey_get_public($publicKey);
        if (!$key) {
            return false;
        }

        $result = openssl_verify($stringToBeSigned, base64_decode($sign), $key, OPENSSL_ALGO_SHA256);

        return $result === 1;
    }

    /**
     * 发送HTTP请求
     */
    private function curlRequest($params)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->gatewayUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded; charset=UTF-8'
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \Exception('请求失败: ' . $error);
        }

        return $response;
    }

    /**
     * 格式化私钥 - 自动识别PKCS#1/PKCS#8格式
     */
    private function formatPrivateKey($key)
    {
        $key = trim($key);

        // 去掉已有的PEM头尾，只保留base64内容
        $key = preg_replace('/-----BEGIN[^-]*-----/', '', $key);
        $key = preg_replace('/-----END[^-]*-----/', '', $key);
        // 去掉所有空白字符（换行、空格、回车等）
        $key = preg_replace('/\s+/', '', $key);

        // 尝试PKCS#8格式（支付宝密钥工具默认生成此格式）
        $pem8 = "-----BEGIN PRIVATE KEY-----\n";
        $pem8 .= wordwrap($key, 64, "\n", true);
        $pem8 .= "\n-----END PRIVATE KEY-----";

        $res8 = openssl_pkey_get_private($pem8);
        if ($res8) {
            return $pem8;
        }

        // 尝试PKCS#1格式
        $pem1 = "-----BEGIN RSA PRIVATE KEY-----\n";
        $pem1 .= wordwrap($key, 64, "\n", true);
        $pem1 .= "\n-----END RSA PRIVATE KEY-----";

        $res1 = openssl_pkey_get_private($pem1);
        if ($res1) {
            return $pem1;
        }

        throw new \Exception('私钥格式错误（PKCS#8和PKCS#1均无法解析）。请确认填入的是应用私钥而非应用公钥。私钥长度: ' . strlen($key) . '字符');
    }

    /**
     * 格式化公钥 - 自动识别格式
     */
    private function formatPublicKey($key)
    {
        $key = trim($key);

        // 去掉已有的PEM头尾，只保留base64内容
        $key = preg_replace('/-----BEGIN[^-]*-----/', '', $key);
        $key = preg_replace('/-----END[^-]*-----/', '', $key);
        $key = preg_replace('/\s+/', '', $key);

        $pem = "-----BEGIN PUBLIC KEY-----\n";
        $pem .= wordwrap($key, 64, "\n", true);
        $pem .= "\n-----END PUBLIC KEY-----";

        return $pem;
    }

    /**
     * 记录日志
     */
    private function log($type, $message)
    {
        $logDir = ROOT . 'data/logs/alipaynck';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $logFile = $logDir . '/query_' . date('Ymd') . '.log';
        $logData = [
            'time' => date('Y-m-d H:i:s'),
            'type' => $type,
            'message' => $message
        ];
        @file_put_contents($logFile, json_encode($logData, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
    }
}
