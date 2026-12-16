<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Códigos de seguimiento que el cliente puede dictar o escribir sin confundirse:
 * "TRK-" y 8 caracteres sin 0/O, 1/I/L. Son aleatorios, así que no se pueden adivinar
 * a partir de otro envío.
 */
class TrackingCode
{
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public static function generate(): string
    {
        do {
            $code = 'TRK-';
            for ($i = 0; $i < 8; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (DB::table('shipments')->where('tracking_code', $code)->exists());

        return $code;
    }

    /** Lo que escribió el cliente, en mayúsculas y con el guion en su lugar ("trk 2b4c..." → "TRK-2B4C..."). */
    public static function normalize(string $input): string
    {
        $clean = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $input));
        if (str_starts_with($clean, 'TRK')) {
            $clean = substr($clean, 3);
        }

        return 'TRK-'.substr($clean, 0, 8);
    }
}
