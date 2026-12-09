<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Valida que el número de WhatsApp/teléfono tenga formato real y no sea una secuencia o patrón ficticio. */
class TelefonoReal implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digitos = preg_replace('/\D+/', '', (string) $value);
        $len = strlen($digitos);

        if ($len < 8 || $len > 15) {
            $fail('Ingresa un número de WhatsApp válido (8 a 15 dígitos).');

            return;
        }

        // Si es número local de Guatemala (8 dígitos) o +502 + 8 dígitos, los números reales empiezan en 2..7.
        $local = $len === 8 ? $digitos : ($len === 11 && str_starts_with($digitos, '502') ? substr($digitos, 3) : null);
        if ($local !== null && in_array($local[0], ['0', '1'], true)) {
            $fail('Ingresa un número de teléfono real, no un número ficticio.');

            return;
        }

        // Todos los dígitos iguales (00000000, 11111111, etc.) o pares repetidos (12121212).
        if (preg_match('/^(\d)\1+$/', $digitos) || preg_match('/^(\d{2})\1{3,}$/', $digitos)) {
            $fail('Ingresa un número de teléfono real, no repetitivo.');

            return;
        }

        // Secuencias ascendentes o descendentes obvias (12345678, 87654321, etc.).
        $asc = '0123456789012345';
        $desc = '9876543210987654';
        if (str_contains($asc, $digitos) || str_contains($desc, $digitos)) {
            $fail('Ingresa un número de teléfono real, no una secuencia.');
        }
    }
}
