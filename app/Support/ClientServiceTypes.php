<?php

namespace App\Support;

class ClientServiceTypes
{
    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            'Client - development' => 'Client - development',
            'Client - maintenance' => 'Client - maintenance',
            'Client - Dev & Hosting' => 'Client - Dev & Hosting',
            'Client - Hosting' => 'Client - Hosting',
            'Client - SEO' => 'Client - SEO',
        ];
    }

    public static function normalize(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $normalized = trim((string) preg_replace('/\s+/', ' ', $value));

        if ($normalized === '') {
            return null;
        }

        foreach (array_keys(self::options()) as $option) {
            if (mb_strtolower($option) === mb_strtolower($normalized)) {
                return $option;
            }
        }

        return null;
    }
}
