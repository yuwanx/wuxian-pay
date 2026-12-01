<?php

namespace lib\mail;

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

    public function send($to, $sub, $msg, $from, $from_name)
    {
        if (empty($this->appId) || empty($this->appSecret)) {
            return false;
        }

        $params = [
            'to_email' => $to,
            'subject' => $sub,
            'content' => $msg,
            'from_email' => $from,
            'from_name' => $from_name,
            'is_html' => 1
        ];

        $result = $this->buildRequest('send_mail', $params);

        if ($result['code'] === 0) {
            return true;
        }

        return $result['msg'] ?? '发送失败';
    }

    public function sendTemplate($to, $templateId, $params = [], $from = '', $fromName = '')
    {
        if (empty($this->appId) || empty($this->appSecret)) {
            return false;
        }

        $data = [
            'to_email' => $to,
            'template_id' => $templateId,
            'params' => json_encode($params)
        ];

        if ($from) {
            $data['from_email'] = $from;
        }
        if ($fromName) {
            $data['from_name'] = $fromName;
        }

        $result = $this->buildRequest('send_mail_template', $data);

        if ($result['code'] === 0) {
            return true;
        }

        return $result['msg'] ?? '发送失败';
    }

    public function sendVerifyCode($to, $code, $expireMinutes = 5, $from = '', $fromName = '')
    {
        $subject = '验证码';
        $content = "<p>您的验证码是：<strong style='font-size:24px;color:#409EFF;'>{$code}</strong></p>";
        $content .= "<p>验证码{$expireMinutes}分钟内有效，请勿泄露给他人。</p>";
        $content .= "<p>如果这不是您的操作，请忽略此邮件。</p>";

        return $this->send($to, $subject, $content, $from, $fromName ?: '系统通知');
    }
}
