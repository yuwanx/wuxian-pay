<?php
declare(strict_types=1);
namespace lib\security;

final class LegacyHttp
{
    public static function request($url, $post = 0, $referer = 0, $cookie = 0, $header = 0, $ua = 0, $nobody = 0, $addheader = 0, $location = 0)
    {
        if (PaymentContext::active()) {
            $q = []; parse_str((string) parse_url((string) $url, PHP_URL_QUERY), $q);
            $data = is_array($post) ? $post : [];
            if (is_string($post)) { parse_str($post, $data); }
            if (($q['act'] ?? '') === 'refundapi' && ($data['trade_no'] ?? '') === PaymentContext::trade()) {
                // Do not automatically retry a money-moving legacy HTTP operation.
                PaymentOutbox::enqueue('financial_review', ['action' => 'risk_refund_review', 'trade_no' => PaymentContext::trade()], null, 'risk_refund', true);
                return '{"code":202,"msg":"queued_for_manual_review"}';
            }
            throw new \RuntimeException('network_io_inside_payment_transaction');
        }
        $ch = curl_init((string) $url);
        $headers = ['Accept: */*', 'Accept-Language: zh-CN,zh;q=0.8', 'Connection: close'];
        if (is_array($addheader)) { $headers = array_merge($headers, $addheader); }
        curl_setopt_array($ch, [CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headers, CURLOPT_ENCODING => '', CURLOPT_HEADER => (bool) $header,
            CURLOPT_NOBODY => (bool) $nobody, CURLOPT_FOLLOWLOCATION => (bool) $location, CURLOPT_MAXREDIRS => 5,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => $ua ?: 'Payment-HTTP/1.0']);
        if ($post) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, $post); }
        if ($referer) { curl_setopt($ch, CURLOPT_REFERER, $referer); }
        if ($cookie) { curl_setopt($ch, CURLOPT_COOKIE, $cookie); }
        $result = curl_exec($ch);
        curl_close($ch);
        return $result;
    }
}
