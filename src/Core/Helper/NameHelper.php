<?php

namespace App\Core\Helper;

class NameHelper
{
    /**
     * Format firstname: each word (separated by a space or a hyphen) with a
     * capital letter, accents included.
     *
     * @example "john" becomes "John"
     * @example "Jean marie" becomes "Jean Marie"
     * @example "JEAN-MARIE" becomes "Jean-Marie"
     * @example "élodie" becomes "Élodie"
     * @param string $value
     * @return string
     */
    public function firstname(string $value)
    {
        $parts = preg_split('/([ -])/u', $value, -1, PREG_SPLIT_DELIM_CAPTURE);
        $parts = array_map(function ($part) {
            if ($part === ' ' || $part === '-' || $part === '') {
                return $part;
            }
            return mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8')
                . mb_strtolower(mb_substr($part, 1, null, 'UTF-8'), 'UTF-8');
        }, $parts);

        return implode('', $parts);
    }

    /**
     * Format lastname: in capital letters, accents included.
     *
     * @example "Hélène" becomes "HÉLÈNE"
     */
    public function lastname(string $value)
    {
        return mb_strtoupper($value, 'UTF-8');
    }
}
