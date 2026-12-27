<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Utilities;

/**
 * Hides passwords, tokens, keys and card numbers in log text.
 */
class Masker
{
    const HIDDEN = '[hidden]';

    /**
     * Hide the secrets in a text, or in every text of an array.
     *
     * @param  mixed  $value
     *
     * @return mixed
     */
    public static function mask($value)
    {
        if (is_array($value)) {
            return array_map([static::class, 'mask'], $value);
        }

        if ( ! is_string($value) || $value === '') {
            return $value;
        }

        $config = (array) config('laravel-log-viewer.mask');
        $hidden = static::HIDDEN;

        $rules = [
            '/-----BEGIN [A-Z ]*PRIVATE KEY-----.*?-----END [A-Z ]*PRIVATE KEY-----/s' => $hidden,
            '/^((?:set-)?cookie|(?:proxy-)?authorization):[^\r\n]+/im'                 => '$1: '.$hidden,
            '/\b(Bearer|Basic)\s+[\w.~+\/=\-]{8,}/i'                                   => '$1 '.$hidden,
            '/\beyJ[\w\-]+\.[\w\-]+\.[\w\-]*/'                                         => $hidden,
            '/\b(?:[sr]k_(?:live|test)_|whsec_|AKIA|gh[opsu]_|github_pat_|xox[abprs]-)[\w\-]{8,}/' => $hidden,
            '#(://[^\s:/@]*:)[^\s@/]+@#'                                               => '$1'.$hidden.'@',
        ];

        if ($keys = array_filter((array) ($config['keys'] ?? []))) {
            $keys = implode('|', array_map(function ($key) {
                return preg_quote($key, '/');
            }, $keys));

            $rules['/((?:'.$keys.')\\\\*["\']?\s*(?:=>|=|:(?!:))\s*(?:\[\s*)?)'
                .'(?:"(?:[^"\\\\\r\n]++|\\\\.)*+"|\'(?:[^\'\\\\\r\n]++|\\\\.)*+\'|\\\\+"[^"\r\n]*"|[^\s,;&)\]}]+)/i'] = '$1'.$hidden;
        }

        foreach ((array) ($config['patterns'] ?? []) as $pattern) {
            $rules[$pattern] = $hidden;
        }

        $masked = preg_replace(array_keys($rules), array_values($rules), $value);

        if ($masked !== null) {
            $masked = preg_replace_callback('/(?<![\w.])\d(?:[ \-]?\d){12,18}(?![\w.])/', function ($match) use ($hidden) {
                return static::isCardNumber($match[0]) ? $hidden : $match[0];
            }, $masked);
        }

        // Never fall back to the unmasked text.
        return $masked ?? '[This text could not be masked, so it is not shown]';
    }

    /**
     * Check the control digit used by payment cards.
     */
    private static function isCardNumber(string $text): bool
    {
        $sum = 0;

        foreach (array_reverse(str_split(preg_replace('/\D/', '', $text))) as $i => $digit) {
            $digit = $i % 2 ? $digit * 2 : (int) $digit;
            $sum += $digit > 9 ? $digit - 9 : $digit;
        }

        return $sum > 0 && $sum % 10 === 0;
    }
}
