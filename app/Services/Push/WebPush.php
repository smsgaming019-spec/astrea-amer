<?php

namespace App\Services\Push;

use RuntimeException;

/**
 * Web Push message encryption (RFC 8291, aes128gcm) and server identification (VAPID, RFC 8292), with PHP's own
 * openssl. Free and without an account. Checked against the example in RFC 8291, Appendix A (tests/Unit/WebPushTest).
 */
class WebPush
{
    /** Only these push services are ever contacted, so a made-up address cannot turn our server against others. */
    private const HOSTS = '/^(fcm\.googleapis\.com|jmt17\.google\.com|([a-z0-9-]+\.)*push\.services\.mozilla\.com|([a-z0-9-]+\.)*push\.apple\.com|([a-z0-9-]+\.)*notify\.windows\.com)$/';

    private const TTL = 6 * 3600; // an offer that could not reach the phone within 6 hours is dropped

    public static function configured(): bool
    {
        return (bool) config('astrea.push.public_key') && (bool) config('astrea.push.private_key');
    }

    public static function allowed(string $endpoint): bool
    {
        $u = parse_url($endpoint);

        return strlen($endpoint) <= 1000 && ($u['scheme'] ?? '') === 'https' && ! isset($u['port']) && ! isset($u['user']) && preg_match(self::HOSTS, strtolower($u['host'] ?? '')) === 1;
    }

    /** Are these a real P-256 point and a 16-byte secret? */
    public static function validKeys(string $publicKey, string $auth): bool
    {
        $p = self::decode($publicKey);

        return strlen($p) === 65 && $p[0] === "\x04" && strlen(self::decode($auth)) === 16 && openssl_pkey_get_public(self::publicPem($p)) !== false;
    }

    /** @return array{public: string, private: string} raw keys */
    public static function newKeys(): array
    {
        $key = openssl_pkey_new(['config' => resource_path('openssl.cnf'), 'private_key_bits' => 2048, 'curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if (! $key) {
            throw new RuntimeException('Could not create an encryption key.');
        }
        $ec = openssl_pkey_get_details($key)['ec'];
        $pad = fn ($b) => str_pad($b, 32, "\0", STR_PAD_LEFT);

        return ['public' => "\x04".$pad($ec['x']).$pad($ec['y']), 'private' => $pad($ec['d'])];
    }

    /** The encrypted request body. $local and $salt are given only by the test. */
    public static function encrypt(string $text, string $publicKey, string $auth, ?array $local = null, ?string $salt = null): string
    {
        $theirs = self::decode($publicKey);
        $local ??= self::newKeys();
        $salt ??= random_bytes(16);
        $shared = openssl_pkey_derive(self::publicPem($theirs), self::privatePem($local), 32);
        if ($shared === false) {
            throw new RuntimeException('Could not agree on a key with the phone.');
        }
        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0".$theirs.$local['public'], self::decode($auth));
        $key = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $sealed = openssl_encrypt($text."\x02", 'aes-128-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag);

        return $salt.pack('N', 4096).chr(65).$local['public'].$sealed.$tag;
    }

    /** @return array<string, string> request headers for this endpoint */
    public static function headers(string $endpoint): array
    {
        $u = parse_url($endpoint);
        $keys = ['public' => self::decode((string) config('astrea.push.public_key')), 'private' => self::decode((string) config('astrea.push.private_key'))];
        $url = (string) config('app.url');
        $claims = ['aud' => $u['scheme'].'://'.$u['host'], 'exp' => now()->addHours(12)->timestamp, 'sub' => str_starts_with($url, 'https://') ? $url : 'mailto:push@'.config('astrea.public_domain')];
        $body = self::encode((string) json_encode(['typ' => 'JWT', 'alg' => 'ES256'])).'.'.self::encode((string) json_encode($claims, JSON_UNESCAPED_SLASHES));
        openssl_sign($body, $der, self::privatePem($keys), OPENSSL_ALGO_SHA256);

        return [
            'Authorization' => 'vapid t='.$body.'.'.self::encode(self::rawSignature($der)).', k='.self::encode($keys['public']),
            'Content-Encoding' => 'aes128gcm', 'TTL' => (string) self::TTL, 'Urgency' => 'normal',
        ];
    }

    public static function encode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    public static function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'));
    }

    private static function publicPem(string $point): string
    {
        return self::pem('PUBLIC KEY', hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$point);
    }

    private static function privatePem(array $k): string
    {
        return self::pem('EC PRIVATE KEY', hex2bin('30770201010420').$k['private'].hex2bin('a00a06082a8648ce3d030107a144034200').$k['public']);
    }

    private static function pem(string $type, string $der): string
    {
        return "-----BEGIN $type-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END $type-----\n";
    }

    /** openssl gives SEQUENCE{INTEGER r, INTEGER s}; the token needs r and s as 32 bytes each. */
    private static function rawSignature(string $der): string
    {
        $rLen = ord($der[3]);
        $r = substr($der, 4, $rLen);
        $s = substr($der, 6 + $rLen, ord($der[5 + $rLen]));

        return implode('', array_map(fn ($n) => str_pad(ltrim($n, "\0"), 32, "\0", STR_PAD_LEFT), [$r, $s]));
    }
}
