<?php

namespace App\Services\Payments;

/**
 * HMAC-SHA256 signing, the same way most real gateways do it:
 * sort the fields by name, join them as "key=value&key=value", sign with the shared secret.
 */
final class Signature
{
    public static function sign(array $fields, string $secret): string
    {
        unset($fields['signature']);
        ksort($fields);
        $base = collect($fields)->map(fn ($v, $k) => $k.'='.(is_scalar($v) || $v === null ? (string) $v : json_encode($v)))->implode('&');

        return hash_hmac('sha256', $base, $secret);
    }

    public static function verify(array $fields, string $secret): bool
    {
        $given = $fields['signature'] ?? null;

        return is_string($given) && hash_equals(self::sign($fields, $secret), $given);
    }
}
