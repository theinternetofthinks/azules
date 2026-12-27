<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

/** Platform adapter; PHP 5.4 compatible, no remote availability lookup. */
class ReviLocale
{
    /** The commercial website retains its existing base-language routes. */
    public static function forMarketing($language)
    {
        $parts = explode('-', self::fromLanguage($language));
        $existing = array('ar', 'ca', 'cs', 'de', 'el', 'en', 'es', 'fi', 'fr', 'gl',
            'it', 'ja', 'nl', 'no', 'pl', 'pt', 'ro', 'ru', 'sv', 'zh');
        return in_array($parts[0], $existing, true) ? $parts[0] : 'en';
    }

    /** Existing public profile paths use base languages, except distinct variants. */
    public static function forPublicProfile($language)
    {
        $locale = self::fromLanguage($language);
        if (in_array($locale, array('pt-BR', 'zh-Hant'), true)) {
            return $locale;
        }
        $parts = explode('-', $locale);
        if ($parts[0] === 'sr' && in_array('Latn', $parts, true)) {
            return $locale;
        }
        return $parts[0];
    }

    public static function fromOrder(array $order)
    {
        return self::fromLanguage(array(
            'language_code' => isset($order['lang_code']) ? $order['lang_code'] : null,
            'iso_code' => isset($order['lang']) ? $order['lang'] : null,
        ));
    }

    public static function fromLanguage($language)
    {
        $data = is_object($language) ? get_object_vars($language) : $language;
        if (is_array($data)) {
            foreach (array('locale', 'language_code', 'iso_code') as $key) {
                if (isset($data[$key]) && is_string($data[$key]) && trim($data[$key]) !== '') {
                    $resolved = self::canonical($data[$key]);
                    if ($resolved !== null) { return $resolved; }
                }
            }
            return 'en';
        }
        $resolved = self::canonical($data);
        return $resolved === null ? 'en' : $resolved;
    }

    private static function canonical($value)
    {
        if (!is_string($value)) { return null; }
        $value = str_replace('_', '-', trim($value));
        if (strlen($value) > 35 || !preg_match('/\A[a-z]{2,3}(?:-[a-z0-9]{2,8})*\z/iD', $value)) { return null; }
        $aliases = array(
            'gb' => 'en', 'us' => 'en', 'br' => 'pt-BR', 'mx' => 'es', 'vn' => 'vi',
            'dh' => 'de-CH', 'qc' => 'fr-CA',
            'nb' => 'no', 'nb-no' => 'no', 'no-no' => 'no',
            'is-is' => 'is', 'sr-cs' => 'sr', 'sr-rs' => 'sr',
            'zh-cn' => 'zh', 'zh-sg' => 'zh', 'zh-hans' => 'zh', 'zh-hans-cn' => 'zh', 'zh-hans-sg' => 'zh',
            'tw' => 'zh-Hant', 'zh-tw' => 'zh-Hant', 'zh-hk' => 'zh-Hant', 'zh-mo' => 'zh-Hant',
            'zh-hant-tw' => 'zh-Hant', 'zh-hant-hk' => 'zh-Hant', 'zh-hant-mo' => 'zh-Hant',
        );
        $lower = strtolower($value);
        if (preg_match('/\Asr-cyrl(?:-(?:[a-z]{2}|[0-9]{3}))?\z/D', $lower)) { return 'sr'; }
        if (isset($aliases[$lower])) { return $aliases[$lower]; }
        $parts = explode('-', $lower);
        $result = array_shift($parts);
        foreach ($parts as $part) {
            $result .= '-' . (strlen($part) === 4 && ctype_alpha($part) ? ucfirst($part)
                : (strlen($part) === 2 && ctype_alpha($part) ? strtoupper($part) : $part));
        }
        return $result;
    }
}
