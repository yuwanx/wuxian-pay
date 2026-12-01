<?php
declare(strict_types=1);
namespace lib\security;

/** Independent transport; payment code never calls this class. */
final class CallbackTransport
{
    public function __construct(private bool $fixtureNetwork = false) {}

    private static function publicAddress(string $ip): bool
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) { return false; }
        $bytes=inet_pton($ip);
        if ($bytes===false) { return false; }
        if (strlen($bytes)===16) {
            // Global unicast only: also excludes mapped IPv4/NAT64/ULA/link-local.
            if ((ord($bytes[0]) & 0xe0)!==0x20) { return false; }
            $ranges=['2001::/23','2001:db8::/32','2002::/16','3fff::/20'];
        } else {
            $ranges=['0.0.0.0/8','100.64.0.0/10','192.0.0.0/24','192.0.2.0/24','192.88.99.0/24',
                '198.18.0.0/15','198.51.100.0/24','203.0.113.0/24','224.0.0.0/4','240.0.0.0/4'];
        }
        foreach ($ranges as $range) {
            [$base,$bits]=explode('/',$range);$prefix=inet_pton($base);$whole=intdiv((int)$bits,8);$tail=(int)$bits%8;
            if (substr($bytes,0,$whole)===substr($prefix,0,$whole) &&
                ($tail===0 || (ord($bytes[$whole]) & (0xff << (8-$tail)))===(ord($prefix[$whole]) & (0xff << (8-$tail))))) { return false; }
        }
        return true;
    }

    public function send(string $url, string $eventId): array
    {
        if (strlen($url) > 8192 || preg_match('/[\x00-\x20\\\\]/', $url)) { throw new \RuntimeException('callback_url_invalid'); }
        $p = parse_url($url);
        if (!$p || !isset($p['host']) || isset($p['user']) || isset($p['pass']) || isset($p['fragment']) ||
            !in_array($p['scheme'] ?? '', $this->fixtureNetwork ? ['http','https'] : ['https'], true)) {
            throw new \RuntimeException('callback_https_required');
        }
        $host = trim($p['host'], '[]');
        $port = $p['port'] ?? (($p['scheme'] ?? '') === 'https' ? 443 : 80);
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : [];
        if (!$ips) {
            foreach (dns_get_record($host, DNS_A | DNS_AAAA) ?: [] as $r) {
                if (isset($r['ip'])) { $ips[] = $r['ip']; }
                if (isset($r['ipv6'])) { $ips[] = $r['ipv6']; }
            }
            if (!$ips && $this->fixtureNetwork) { $ip = gethostbyname($host); if (filter_var($ip, FILTER_VALIDATE_IP)) { $ips[] = $ip; } }
        }
        if (!$ips) { throw new \RuntimeException('callback_dns_failed'); }
        foreach ($ips as $ip) {
            if (!$this->fixtureNetwork && !self::publicAddress($ip)) {
                throw new \RuntimeException('callback_private_address');
            }
        }
        $ip = $ips[0];
        $pinned = strpos($ip, ':') !== false ? '[' . $ip . ']' : $ip;
        $response = '';
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROXY => '', CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 10,
            CURLOPT_PROTOCOLS => $this->fixtureNetwork ? CURLPROTO_HTTP | CURLPROTO_HTTPS : CURLPROTO_HTTPS,
            CURLOPT_RESOLVE => [$host . ':' . $port . ':' . $pinned],
            CURLOPT_HTTPHEADER => ['Idempotency-Key: ' . $eventId, 'X-Payment-Event-ID: ' . $eventId, 'Accept: text/plain, application/json'],
            CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$response): int {
                if (strlen($response) + strlen($chunk) > 4096) { return 0; }
                $response .= $chunk; return strlen($chunk);
            }]);
        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $ack = trim($response);
        $accepted = in_array($ack, ['success', 'SUCCESS', 'Success'], true);
        if (!$accepted) {
            $json = json_decode($ack, true);
            $accepted = is_array($json) && ($json['code'] ?? null) === 0 && ($json['msg'] ?? null) === 'success';
        }
        return ['ok' => $ok !== false && $status >= 200 && $status < 300 && $accepted, 'http_status' => $status];
    }
}
