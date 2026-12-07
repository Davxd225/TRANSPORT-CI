<?php

declare(strict_types=1);

final class CityName
{
    private const CANONICAL_CITIES = [
        'Abidjan',
        'Bouaké',
        'Yamoussoukro',
        'Korhogo',
        'San-Pédro',
        'Daloa',
        'Man',
        'Gagnoa',
        'Abengourou',
        'Divo',
        'Bondoukou',
        'Sassandra',
        'Ferkessédougou',
        'Odienné',
        'Touba',
        'Bangolo',
        'Soubré',
        'Agboville',
    ];

    private const ALIASES = [
        'yamoussouko' => 'yamoussoukro',
    ];

    public static function key(string $city): string
    {
        $city = trim($city);
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $city);
        $key = strtolower(preg_replace('/[^a-z0-9]+/i', '', $ascii === false ? $city : $ascii) ?? '');

        return self::ALIASES[$key] ?? $key;
    }

    public static function canonicalize(string $city): string
    {
        $city = trim(preg_replace('/\s+/u', ' ', $city) ?? $city);
        if ($city === '') {
            return '';
        }

        $key = self::key($city);
        foreach (self::CANONICAL_CITIES as $canonicalCity) {
            if (self::key($canonicalCity) === $key) {
                return $canonicalCity;
            }
        }

        return $city;
    }
}
