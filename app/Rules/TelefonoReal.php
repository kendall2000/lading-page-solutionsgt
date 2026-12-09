<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Valida que el número de WhatsApp/teléfono tenga formato real y no sea una secuencia o patrón ficticio. */
class TelefonoReal implements ValidationRule
{
    public function __construct(private ?string $codigoPais = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digitos = preg_replace('/\D+/', '', (string) $value);
        $codigo = $this->codigoPais && $this->codigoPais !== 'otro'
            ? preg_replace('/\D+/', '', $this->codigoPais)
            : null;

        if ($codigo !== null && $codigo !== '' && str_starts_with($digitos, $codigo) && strlen($digitos) > strlen($codigo) + 6) {
            $digitos = substr($digitos, strlen($codigo));
        }

        $len = strlen($digitos);
        if ($codigo !== null && $codigo !== '') {
            if ($codigo === '502' && $len !== 8) {
                $fail('Para Guatemala (+502) ingresa un número de 8 dígitos.');

                return;
            }
            if ($len < 7 || $len > 12 || ($len + strlen($codigo)) > 15) {
                $fail('Ingresa un número de WhatsApp válido (7 a 12 dígitos).');

                return;
            }
        } elseif ($len < 8 || $len > 15) {
            $fail('Ingresa un número de WhatsApp válido con código de país (8 a 15 dígitos).');

            return;
        }

        // En Guatemala (+502), los números reales empiezan en 2..7.
        $localGt = $codigo === '502'
            ? $digitos
            : ($codigo === null && $len === 8 ? $digitos : ($codigo === null && $len === 11 && str_starts_with($digitos, '502') ? substr($digitos, 3) : null));
        if ($localGt !== null && in_array($localGt[0], ['0', '1'], true)) {
            $fail('Ingresa un número de teléfono válido.');

            return;
        }

        // Todos los dígitos iguales (00000000, 11111111, etc.) o pares repetidos (12121212).
        if (preg_match('/^(\d)\1+$/', $digitos) || preg_match('/^(\d{2})\1{3,}$/', $digitos)) {
            $fail('Ingresa un número de teléfono válido, no repetitivo.');

            return;
        }

        // Secuencias ascendentes o descendentes obvias (12345678, 87654321, etc.).
        $asc = '0123456789012345';
        $desc = '9876543210987654';
        if (str_contains($asc, $digitos) || str_contains($desc, $digitos)) {
            $fail('Ingresa un número de teléfono válido, no una secuencia.');
        }
    }
}
