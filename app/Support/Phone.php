<?php

namespace App\Support;

class Phone
{
    /**
     * Tukar nombor telefon Malaysia ke format WhatsApp antarabangsa.
     * Contoh: "012-345 6789" -> "60123456789", "+6012..." -> "6012...".
     */
    public static function toWhatsApp(?string $phone): ?string
    {
        if (blank($phone)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === '' || $digits === null) {
            return null;
        }

        if (str_starts_with($digits, '60')) {
            return $digits;
        }

        if (str_starts_with($digits, '0')) {
            return '6'.$digits;
        }

        return '60'.$digits;
    }

    public static function whatsAppLink(?string $phone, string $message = ''): ?string
    {
        $number = static::toWhatsApp($phone);

        if ($number === null) {
            return null;
        }

        return 'https://wa.me/'.$number.($message !== '' ? '?text='.rawurlencode($message) : '');
    }
}
