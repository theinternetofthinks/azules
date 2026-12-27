<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

final class ReviCheckoutPopup
{
    const TOKEN_LIFETIME = 300;

    public static function issue($order, $nativeKey)
    {
        if (!is_string($nativeKey) || empty($order->secure_key) || !self::sameValue($order->secure_key, $nativeKey)) {
            return null;
        }
        $expires = time() + self::TOKEN_LIFETIME;
        return $expires . '.' . self::signature($order, $expires);
    }

    public static function verify($order, $token, $shopId)
    {
        if ((int) $order->id_shop !== (int) $shopId || !is_string($token)
            || !preg_match('/\A([0-9]{1,10})\.([0-9a-f]{64})\z/', $token, $parts)) {
            return false;
        }
        $expires = (int) $parts[1];
        $now = time();
        return $expires >= $now && $expires <= $now + self::TOKEN_LIFETIME
            && self::sameValue(self::signature($order, $expires), $parts[2]);
    }

    private static function signature($order, $expires)
    {
        return hash_hmac('sha256', implode('|', array(
            'revi-order-confirmation', (int) $order->id_shop, (int) $order->id,
            (int) $order->id_customer, $order->secure_key, (int) $expires,
        )), _COOKIE_KEY_);
    }

    private static function sameValue($expected, $actual)
    {
        if (function_exists('hash_equals')) {
            return hash_equals($expected, $actual);
        }
        if (strlen($expected) !== strlen($actual)) {
            return false;
        }
        return count_chars($expected ^ $actual, 3) === "\0";
    }
}
