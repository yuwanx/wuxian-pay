<?php
declare(strict_types=1);

namespace lib\security;

/** Deployment policy only. Login, merchant ACLs and payment proofs are independent. */
final class LicenseVerifier
{
    public const MAX_LEASE_SECONDS = 86400;
    public const MAX_DOCUMENT_BYTES = 65536;

    public static function mode(): string
    {
        // Trusted process configuration only: never read a request, DB or cache flag.
        $mode = getenv('APP_DEPLOYMENT_MODE');
        if ($mode === false || $mode === '') { return 'signed'; }
        if (!in_array($mode, ['signed', 'self_hosted'], true)) {
            throw new \RuntimeException('deployment_mode_invalid');
        }
        return $mode;
    }

    public static function normalizeHost(string $host): string
    {
        $host = strtolower(trim($host));
        if ($host === '' || strlen($host) > 259 || preg_match('/[\s\x00-\x1f\/\\\\@?#]/', $host)) {
            throw new \RuntimeException('license_host_invalid');
        }
        $url = parse_url('https://' . $host);
        if (!is_array($url) || !isset($url['host']) || isset($url['user'], $url['pass']) || isset($url['path'])) {
            throw new \RuntimeException('license_host_invalid');
        }
        $hostname = $url['host'];
        if ($hostname[0] === '[') {
            if (!filter_var(trim($hostname, '[]'), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                throw new \RuntimeException('license_host_invalid');
            }
        } elseif (!filter_var($hostname, FILTER_VALIDATE_IP) && !filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            throw new \RuntimeException('license_host_invalid');
        }
        if (isset($url['port']) && ($url['port'] < 1 || $url['port'] > 65535)) {
            throw new \RuntimeException('license_host_invalid');
        }
        return $hostname . (isset($url['port']) ? ':' . $url['port'] : '');
    }

    public static function host(): string
    {
        $configured = self::mode() === 'self_hosted' ? (getenv('APP_HOST') ?: getenv('LICENSE_HOST')) : getenv('LICENSE_HOST');
        if (!is_string($configured) || $configured === '') {
            throw new \RuntimeException('license_host_not_configured');
        }
        $host = self::normalizeHost($configured);
        if (PHP_SAPI !== 'cli') {
            $requestHost = self::normalizeHost((string) ($_SERVER['HTTP_HOST'] ?? ''));
            if (!hash_equals($host, $requestHost)) {
                throw new \RuntimeException('license_request_host_mismatch');
            }
        }
        return $host;
    }

    public static function documentPath(): string
    {
        return getenv('LICENSE_FILE') ?: '/var/lib/wuxianpay/license.json';
    }

    public static function validateDocument(string $document, string $publicKey, string $host, ?int $now = null, ?string $nonce = null): array
    {
        $now ??= time();
        if ($document === '' || strlen($document) > self::MAX_DOCUMENT_BYTES) {
            throw new \RuntimeException('license_document_size');
        }
        $envelope = json_decode($document, true, 8, JSON_THROW_ON_ERROR);
        if (!is_array($envelope) || array_diff(array_keys($envelope), ['payload', 'signature']) ||
            !is_string($envelope['payload'] ?? null) || !is_string($envelope['signature'] ?? null)) {
            throw new \RuntimeException('license_envelope_invalid');
        }
        $payload = base64_decode($envelope['payload'], true);
        $signature = base64_decode($envelope['signature'], true);
        $key = openssl_pkey_get_public($publicKey);
        $details = $key === false ? false : openssl_pkey_get_details($key);
        if ($payload === false || $signature === false || $key === false || !is_array($details) ||
            $details['type'] !== OPENSSL_KEYTYPE_RSA || $details['bits'] < 2048 ||
            openssl_verify($payload, $signature, $key, OPENSSL_ALGO_SHA256) !== 1) {
            throw new \RuntimeException('license_signature_invalid');
        }
        $claims = json_decode($payload, true, 8, JSON_THROW_ON_ERROR);
        if (!is_array($claims) || ($claims['version'] ?? null) !== 1 || ($claims['app_uid'] ?? null) !== 3 ||
            !is_string($claims['license_id'] ?? null) || !preg_match('/\A[A-Za-z0-9._:-]{1,128}\z/D', $claims['license_id']) ||
            !is_string($claims['host'] ?? null) || !hash_equals(self::normalizeHost($host), self::normalizeHost($claims['host']))) {
            throw new \RuntimeException('license_binding_invalid');
        }
        foreach (['issued_at', 'not_before', 'expires_at'] as $field) {
            if (!is_int($claims[$field] ?? null) || $claims[$field] <= 0) {
                throw new \RuntimeException('license_time_invalid');
            }
        }
        if ($claims['issued_at'] > $now + 60 || $claims['not_before'] > $now || $claims['expires_at'] <= $now ||
            $claims['not_before'] < $claims['issued_at'] - 60 || $claims['expires_at'] <= $claims['not_before'] ||
            $claims['expires_at'] - $claims['issued_at'] > self::MAX_LEASE_SECONDS) {
            throw new \RuntimeException('license_expired_or_future');
        }
        if (!is_array($claims['features'] ?? null) || !array_is_list($claims['features'])) {
            throw new \RuntimeException('license_features_invalid');
        }
        foreach ($claims['features'] as $feature) {
            if (!is_string($feature) || !preg_match('/\A[a-z0-9_.-]{1,64}\z/D', $feature)) {
                throw new \RuntimeException('license_features_invalid');
            }
        }
        foreach (['subject', 'dealer_user', 'dealer_qq'] as $field) {
            if (isset($claims[$field]) && (!is_string($claims[$field]) || strlen($claims[$field]) > 128)) {
                throw new \RuntimeException('license_identity_invalid');
            }
        }
        if ($nonce !== null && (!is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce']))) {
            throw new \RuntimeException('license_nonce_invalid');
        }
        return $claims;
    }

    private static function publicKey(): string
    {
        $path = getenv('LICENSE_PUBLIC_KEY_FILE') ?: '/run/secrets/license-public.pem';
        $pem = is_file($path) ? file_get_contents($path) : false;
        if (!is_string($pem) || strlen($pem) > 16384 || strpos($pem, 'PRIVATE KEY') !== false) {
            throw new \RuntimeException('license_public_key_missing');
        }
        return $pem;
    }

    public static function claims(bool $refresh = false): array
    {
        $host = self::host();
        if (self::mode() === 'self_hosted') {
            // Local capabilities, explicitly not a certificate, cached lease or
            // authenticated user identity. No remote issuer or renewal is involved.
            return ['mode' => 'self_hosted', 'version' => 1, 'app_uid' => 3,
                'license_id' => 'self-hosted', 'host' => $host, 'features' => ['pro'],
                'issued_at' => 0, 'not_before' => 0, 'expires_at' => 0,
                'subject' => '', 'dealer_user' => '', 'dealer_qq' => ''];
        }
        $key = self::publicKey();
        if (!$refresh) {
            $path = self::documentPath();
            if (is_file($path) && filesize($path) <= self::MAX_DOCUMENT_BYTES) {
                try {
                    return self::validateDocument((string) file_get_contents($path, false, null, 0, self::MAX_DOCUMENT_BYTES + 1), $key, $host);
                } catch (\Throwable $e) {
                    // Untrusted or expired cache is never an authorization decision.
                }
            }
        }
        return self::refresh($key, $host);
    }

    private static function refresh(string $key, string $host): array
    {
        $url = getenv('LICENSE_VERIFY_URL') ?: '';
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) ||
            isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            throw new \RuntimeException('license_endpoint_not_configured');
        }
        $nonce = bin2hex(random_bytes(32));
        $body = json_encode(['version' => 1, 'app_uid' => 3, 'host' => $host, 'nonce' => $nonce, 'timestamp' => time()], JSON_THROW_ON_ERROR);
        $response = '';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$response): int {
                if (strlen($response) + strlen($chunk) > self::MAX_DOCUMENT_BYTES) {
                    return 0;
                }
                $response .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($ok === false || $code !== 200) {
            throw new \RuntimeException('license_refresh_failed');
        }
        $claims = self::validateDocument($response, $key, $host, null, $nonce);
        self::storeDocument($response);
        return $claims;
    }

    public static function import(string $document): array
    {
        if (self::mode() === 'self_hosted') { throw new \RuntimeException('self_hosted_does_not_use_signed_leases'); }
        $claims = self::validateDocument($document, self::publicKey(), self::host());
        self::storeDocument($document);
        return $claims;
    }

    private static function storeDocument(string $document): void
    {
        $path = self::documentPath();
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new \RuntimeException('license_cache_directory');
        }
        $tmp = tempnam($dir, '.license-');
        if ($tmp === false) {
            throw new \RuntimeException('license_cache_write');
        }
        try {
            if (!chmod($tmp, 0600) || file_put_contents($tmp, $document, LOCK_EX) !== strlen($document) || !rename($tmp, $path)) {
                throw new \RuntimeException('license_cache_write');
            }
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
    }

    public static function valid(): bool
    {
        try {
            self::claims();
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function requireValid(): array
    {
        try {
            return self::claims();
        } catch (\Throwable $e) {
            throw new \RuntimeException('license_validation_failed', 0, $e);
        }
    }
}
