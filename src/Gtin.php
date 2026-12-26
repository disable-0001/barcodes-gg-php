<?php

declare(strict_types=1);

namespace BarcodesGg;

/** Offline functions for UPC, EAN and GTIN codes. They need no account. */
final class Gtin
{
    /** The check digit for a code without its last digit, or null when the text is not a row of digits. */
    public static function checkDigit(string $digits): ?int
    {
        if (!preg_match('/^\d+$/D', $digits)) {
            return null;
        }
        $sum = 0;
        foreach (str_split(strrev($digits)) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 3 : 1);
        }

        return (10 - $sum % 10) % 10;
    }

    /** True for 8, 12, 13 or 14 digits with a correct check digit. It does not prove that a product exists. */
    public static function isValid(string $code): bool
    {
        return preg_match('/^(\d{8}|\d{12,14})$/D', $code) === 1
            && self::checkDigit(substr($code, 0, -1)) === (int) substr($code, -1);
    }

    /**
     * A valid code with zeros in front until it has 14 digits, or null. A UPC with 12 digits and the
     * same code as an EAN with 13 digits give one result, so it is a good database key.
     */
    public static function toGtin14(string $code): ?string
    {
        return self::isValid($code) ? str_pad($code, 14, '0', STR_PAD_LEFT) : null;
    }
}
