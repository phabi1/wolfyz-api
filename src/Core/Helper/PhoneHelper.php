<?php

namespace App\Core\Helper;

class PhoneHelper
{
    /**
     * Phone number in international format, French numbers by default.
     *
     * @example "06 12 34 56 78" becomes "+33612345678"
     * @example "+33 6 12 34 56 78" becomes "+33612345678"
     * @example "0033612345678" becomes "+33612345678"
     * @example "612345678" (leading 0 lost by a spreadsheet) becomes "+33612345678"
     * @example "+44 20 7946 0958" becomes "+442079460958"
     * @return string|null null when there is no digit
     */
    public function sanitize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $phone = trim($phone);
        $international = str_starts_with($phone, '+');
        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === '') {
            return null;
        }

        if ($international) {
            return '+' . $digits;
        }

        // 00 prefix: international number.
        if (str_starts_with($digits, '00')) {
            return '+' . substr($digits, 2);
        }

        // French number: 0 followed by 9 digits.
        if (strlen($digits) === 10 && $digits[0] === '0') {
            return '+33' . substr($digits, 1);
        }

        // French number without its leading 0 (lost by a spreadsheet) or
        // its + (33 followed by 9 digits).
        if (strlen($digits) === 9 && $digits[0] !== '0') {
            return '+33' . $digits;
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '33')) {
            return '+' . $digits;
        }

        return $digits;
    }

    public function isValid(?string $phone): bool
    {
        if ($phone === null) {
            return false;
        }

        // Basic validation for French phone numbers
        return preg_match('/^(\+33|0)[1-9](\d{2}){4}$/', $phone) === 1;
    }
}
