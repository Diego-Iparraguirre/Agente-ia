<?php

namespace App\Support;

/**
 * Peruvian mobile numbers are stored as 9 digits. Numbers that arrive with the
 * country code (+51 987 654 321, 0051..., 51987654321) are normalized; anything
 * that cannot be normalized is returned as its digits so validation can flag it
 * without losing data.
 */
final class Telefono
{
    public static function normalizar(?string $valor): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $valor) ?? '';

        if ($digitos === '') {
            return null;
        }

        // 00 international prefix (0051...).
        if (str_starts_with($digitos, '00')) {
            $digitos = substr($digitos, 2);
        }

        // Country code + 9-digit mobile number (51 9XXXXXXXX).
        if (strlen($digitos) === 11 && str_starts_with($digitos, '519')) {
            $digitos = substr($digitos, 2);
        }

        return $digitos;
    }

    public static function esValido(?string $valor): bool
    {
        return (bool) preg_match('/^[0-9]{9}$/', (string) self::normalizar($valor));
    }
}
