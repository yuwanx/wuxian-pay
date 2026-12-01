<?php

namespace WorkWxPay;

use Exception;

/**
 * 企业微信支付API类
 */
class WorkWxPayApi
{
    private $corpId;        // 企业ID
    private $agentId;       // 应用AgentId
    private $secret;        // 应用Secret
    private $accessToken;   // 访问令牌
    private $tokenFile;     // Token缓存文件

    const API_URL = 'https://qyapi.weixin.qq.com';

    public function __construct($config)
    {
        $this->corpId = $config['corp_id'];
        $this->agentId = $config['agent_id'];
        $this->secret = $config['secret'];
        $this->tokenFile = ROOT . 'data/cache/workwx_token_' . $this->corpId . '.json';
    }

    /**
     * 获取Access Token
     */
    public function getAccessToken()
    {
        // 检查缓存
        if (file_exists($this->tokenFile)) {
            $data = json_decode(file_get_contents($this->tokenFile), true);
            if ($data && $data['expire_time'] > time() + 300) {
                return $data['access_token'];
            }
        }

        // 请求新Token
        $url = self::API_URL . '/cgi-bin/gettoken?corpid=' . $this->corpId . '&corpsecret=' . $this->secret;
        $result = $this->httpGet($url);

        if ($result['errcode'] != 0) {
            throw new Exception('获取Access Token失败: ' . $result['errmsg']);
        }

        // 缓存Token
        $data = [
            'access_token' => $result['access_token'],
            'expire_time' => time() + $result['expires_in']
        ];
        @file_put_contents($this->tokenFile, json_encode($data));

        return $result['access_token'];
    }

    /**
     * 获取对外收款记录
     * @param int $beginTime 开始时间戳
     * @param int $endTime 结束时间戳
     * @param string $cursor 分页游标
     * @param int $limit 返回记录数，最大1000
     * @return array
     */
    public function getBillList($beginTime, $endTime, $cursor = '', $limit = 100)
    {
        $accessToken = $this->getAccessToken();
        $url = self::API_URL . '/cgi-bin/externalpay/get_bill_list?access_token=' . $accessToken;

        $data = [
            'begin_time' => $beginTime,
            'end_time' => $endTime,
            'limit' => $limit
        ];

        if ($cursor) {
            $data['cursor'] = $cursor;
        }

        $result = $this->httpPost($url, json_encode($data));

        if ($result['errcode'] != 0) {
            throw new Exception('获取收款记录失败: ' . $result['errmsg']);
        }

        return $result;
    }

    /**
     * 获取最近N分钟的收款记录
     * @param int $minutes 分钟数
     * @return array 收款记录列表
     */
    public function getRecentBills($minutes = 10)
    {
        $endTime = time();
        $beginTime = $endTime - $minutes * 60;

        $allBills = [];
        $cursor = '';

        do {
            $result = $this->getBillList($beginTime, $endTime, $cursor, 1000);

            if (!empty($result['bill_list'])) {
                $allBills = array_merge($allBills, $result['bill_list']);
            }

            $cursor = $result['next_cursor'] ?? '';
        } while (!empty($cursor));

        return $allBills;
    }

    /**
     * 解析收款记录为统一格式
     */
    public function parseBills($bills)
    {
        $records = [];

        foreach ($bills as $bill) {
            // 只处理已完成的交易
            if ($bill['trade_state'] != 1 && $bill['trade_state'] != 3) {
                continue;
            }

            $records[] = [
                'transaction_id' => $bill['transaction_id'] ?? '',  // 交易单号
                'out_trade_no' => $bill['out_trade_no'] ?? '',      // 商户单号
                'amount' => ($bill['total_fee'] ?? 0) / 100,        // 金额（元）
                'pay_time' => $bill['pay_time'] ?? 0,               // 支付时间戳
                'pay_time_str' => $bill['pay_time'] ? date('Y-m-d H:i:s', $bill['pay_time']) : '',
                'payee_userid' => $bill['payee_userid'] ?? '',      // 收款人ID
                'external_userid' => $bill['external_userid'] ?? '', // 付款人ID
                'payment_type' => $bill['payment_type'] ?? 0,       // 收款方式
                'remark' => $bill['remark'] ?? '',                  // 备注
                'trade_state' => $bill['trade_state'] ?? 0,         // 交易状态
                'total_refund_fee' => ($bill['total_refund_fee'] ?? 0) / 100, // 退款金额
            ];
        }

        return $records;
    }

    /**
     * HTTP GET请求
     */
    private function httpGet($url)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new Exception('HTTP请求失败: ' . $error);
        }

        return json_decode($response, true);
    }

    /**
     * HTTP POST请求
     */
    private function httpPost($url, $data)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new Exception('HTTP请求失败: ' . $error);
        }

        return json_decode($response, true);
    }
}
