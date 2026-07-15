<?php

class JwtHelper
{
    private const HEADER = ['alg' => 'HS256', 'typ' => 'JWT'];

    public static function sign(array $payload, string $secret, int $expiresIn = 2592000): string
    {
        $payload['iat'] = time();
        $payload['exp'] = time() + $expiresIn;

        $base64UrlHeader = self::base64UrlEncode(json_encode(self::HEADER));
        $base64UrlPayload = self::base64UrlEncode(json_encode($payload));
        $signature = hash_hmac('sha256', "$base64UrlHeader.$base64UrlPayload", $secret, true);

        return sprintf('%s.%s.%s', $base64UrlHeader, $base64UrlPayload, self::base64UrlEncode($signature));
    }

    public static function verify(string $token, string $secret): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('Invalid token format');
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;
        $signature = self::base64UrlDecode($signatureB64);
        $expected = hash_hmac('sha256', "$headerB64.$payloadB64", $secret, true);

        if (!hash_equals($expected, $signature)) {
            throw new RuntimeException('Invalid token signature');
        }

        $payloadJson = self::base64UrlDecode($payloadB64);
        $payload = json_decode($payloadJson, true);
        if (!$payload) {
            throw new RuntimeException('Invalid token payload');
        }

        if (isset($payload['exp']) && time() > $payload['exp']) {
            throw new RuntimeException('Token expired');
        }

        return $payload;
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/'));
    }
}
