<?php

declare(strict_types=1);

final class PhoneNumber
{
    public static function normalizeIvoryCoast(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === null) {
            return null;
        }

        if (str_starts_with($digits, '225')) {
            $digits = substr($digits, 3);
        }

        if (!preg_match('/^0\d{9}$/', $digits)) {
            return null;
        }

        return '+225' . $digits;
    }

    public static function variants(string $normalizedPhone): array
    {
        $nationalNumber = substr($normalizedPhone, 4);
        $withoutLeadingZero = ltrim($nationalNumber, '0');

        return array_values(array_unique([
            $normalizedPhone,
            '225' . $nationalNumber,
            $nationalNumber,
            '+225' . $withoutLeadingZero,
            '225' . $withoutLeadingZero,
            $withoutLeadingZero,
        ]));
    }
}
