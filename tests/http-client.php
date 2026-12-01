<?php
declare(strict_types=1);
// Requests stay on the regression-only Docker network; no published host ports.
$args = json_decode(base64_decode($argv[1], true), true, 8, JSON_THROW_ON_ERROR);
$ch = curl_init('http://nginx' . $args['path']);
$headers = ['Host: ' . $args['host'],
    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
    'Accept: text/html,application/json;q=0.9,*/*;q=0.8', 'Accept-Language: zh-CN,zh;q=0.9'];
if ($args['raw'] !== null) {
    $headers[] = 'Content-Type: application/json';
    curl_setopt($ch, CURLOPT_POSTFIELDS, base64_decode($args['raw'], true));
}
if ($args['signature'] !== null) { $headers[] = 'X-Mepay-Signature: ' . $args['signature']; }
curl_setopt_array($ch, [CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 40, CURLOPT_ENCODING => '']);
if ($args['method'] !== null) { curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $args['method']); }
$body = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if ($body === false) { throw new RuntimeException('HTTP fixture transport failed: ' . curl_error($ch)); }
curl_close($ch);
echo json_encode(['status' => $code, 'body' => $body], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
