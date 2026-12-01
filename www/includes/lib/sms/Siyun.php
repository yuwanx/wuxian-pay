<?php

namespace lib\sms;

class Siyun
{
    private $appId;
    private $appSecret;
    private $apiUrl = 'https://api.siyun223.com/api/';

    function __construct($appId, $appSecret)
    {
        $this->appId = $appId;
        $this->appSecret = $appSecret;
    }

    private function generateSign($timestamp, $nonce)
    {
        return md5($this->appId . $timestamp . $nonce . $this->appSecret);
    }

    private function buildRequest($action, $params = [])
    {
        $timestamp = (string)time();
        $nonce = bin2hex(random_bytes(16));
        $sign = $this->generateSign($timestamp, $nonce);

        $data = array_merge([
            'appid' => $this->appId,
            'timestamp' => $timestamp,
            'nonce' => $nonce,
            'sign' => $sign
        ], $params);

        $ch = curl_init($this->apiUrl . $action);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_POSTFIELDS => http_build_query($data)
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return ['code' => -1, 'msg' => '网络请求失败: ' . $error];
        }

        $result = json_decode($response, true);
        if (!$result) {
            return ['code' => -1, 'msg' => '响应解析失败'];
        }

        return $result;
    }

    public function send($phone, $param, $moban, $sign, $sitename)
    {
        if (empty($this->appId) || empty($this->appSecret)) {
            return false;
        }

        $params = [
            'mobile' => $phone,
            'template_id' => $moban,
            'sign_name' => $sign,
            'params' => json_encode($param)
        ];

        $result = $this->buildRequest('send_sms', $params);

        if ($result['code'] === 0) {
            return ['Code' => 'OK', 'Message' => '发送成功'];
        }

        return ['Code' => 'ERROR', 'Message' => $result['msg'] ?? '发送失败'];
    }

    public function sendSms($phone, $content, $sign = '')
    {
        if (empty($this->appId) || empty($this->appSecret)) {
            return false;
        }

        $params = [
            'mobile' => $phone,
            'content' => $content
        ];

        if ($sign) {
            $params['sign_name'] = $sign;
        }

        $result = $this->buildRequest('send_sms', $params);

        if ($result['code'] === 0) {
            return ['code' => 0, 'msg' => '发送成功', 'data' => $result['data'] ?? []];
        }

        return ['code' => -1, 'msg' => $result['msg'] ?? '发送失败'];
    }

    public function sendVerifyCode($phone, $code, $sign = '', $expireMinutes = 5)
    {
        $content = "您的验证码是{$code}，{$expireMinutes}分钟内有效，请勿泄露给他人。";
        
        if ($sign) {
            $content = "【{$sign}】{$content}";
        }

        return $this->sendSms($phone, $content);
    }
}
