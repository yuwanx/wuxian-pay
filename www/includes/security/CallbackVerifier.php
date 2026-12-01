<?php
declare(strict_types=1);

namespace lib\security;

final class CallbackException extends \RuntimeException
{
    public function __construct(string $message, public int $httpStatus = 400)
    {
        parent::__construct($message);
    }
}

/** v2 signs the exact UTF-8 HTTP body. No salt, text parsing, URL token, or unsigned fallback. */
final class CallbackVerifier
{
    public const MAX_BODY_BYTES = 16384;
    public const TYPES = ['alipay', 'wxpay', 'qqpay'];

    public static function amountToCents($value): int
    {
        if (!is_string($value) || !preg_match('/\A(?:0|[1-9][0-9]{0,7})\.[0-9]{2}\z/D', $value)) {
            throw new CallbackException('amount_format_invalid');
        }
        [$whole, $fraction] = explode('.', $value);
        $cents = (int) $whole * 100 + (int) $fraction;
        if ($cents <= 0 || $cents > 9999999999) {
            throw new CallbackException('amount_out_of_range');
        }
        return $cents;
    }

    public static function verify(string $raw, string $signature, callable $keyForUid, ?int $now = null): array
    {
        $now ??= time();
        if ($raw === '' || strlen($raw) > self::MAX_BODY_BYTES) {
            throw new CallbackException('body_size_invalid', 413);
        }
        try {
            $data = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new CallbackException('json_invalid');
        }
        $fields = ['version', 'uid', 'event_id', 'transaction_id', 'timestamp', 'paid_at', 'trade_no', 'amount', 'pay_type', 'status'];
        if (!is_array($data) || count($data) !== count($fields) || array_diff($fields, array_keys($data)) ||
            ($data['version'] ?? null) !== 2 || !is_int($data['uid'] ?? null) || $data['uid'] < 0 || $data['uid'] > 2147483647 ||
            !is_int($data['timestamp'] ?? null) || !is_int($data['paid_at'] ?? null)) {
            throw new CallbackException('schema_invalid');
        }
        foreach (['event_id', 'transaction_id'] as $field) {
            if (!is_string($data[$field]) || !preg_match('/\A[A-Za-z0-9._:-]{1,128}\z/D', $data[$field])) {
                throw new CallbackException('event_identity_invalid');
            }
        }
        if (!is_string($data['trade_no']) || !preg_match('/\A[0-9]{19}\z/D', $data['trade_no']) ||
            !is_string($data['pay_type']) || !in_array($data['pay_type'], self::TYPES, true) || $data['status'] !== 'SUCCESS') {
            throw new CallbackException('payment_fields_invalid');
        }
        self::amountToCents($data['amount']);
        if (!preg_match('/\A[0-9a-f]{64}\z/D', $signature)) {
            throw new CallbackException('signature_required', 401);
        }
        $key = $keyForUid($data['uid']);
        if (!is_string($key) || !preg_match('/\A[0-9a-f]{32,64}\z/D', $key)) {
            throw new CallbackException('signing_key_unavailable', 401);
        }
        // The stored hex string is the HMAC key as UTF-8 text (not hex-decoded).
        $expected = hash_hmac('sha256', "mepay.v2\n" . $raw, $key);
        if (!hash_equals($expected, $signature)) {
            throw new CallbackException('signature_invalid', 401);
        }
        if ($data['timestamp'] < $now - 300 || $data['timestamp'] > $now + 60 ||
            $data['paid_at'] <= 0 || $data['paid_at'] > $now + 60 || $data['paid_at'] < $now - 86400) {
            throw new CallbackException('timestamp_out_of_window', 401);
        }
        return $data;
    }

    public static function identityHash(array $data): string
    {
        $identity = [];
        foreach (['version', 'uid', 'event_id', 'transaction_id', 'paid_at', 'trade_no', 'amount', 'pay_type', 'status'] as $field) {
            $identity[$field] = $data[$field];
        }
        return hash('sha256', json_encode($identity, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }
}
