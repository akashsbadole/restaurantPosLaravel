<?php

namespace App\Support;

class WhatsApp
{
    /**
     * Build a wa.me click-to-chat deep link. No gateway or API key required.
     */
    public static function link(?string $phone, string $message): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        // Drop a leading trunk zero (common in local Indian numbers).
        if (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        $base = $digits === '' ? 'https://wa.me/' : 'https://wa.me/'.$digits;

        return $base.'?text='.rawurlencode($message);
    }
}
