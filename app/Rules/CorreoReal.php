<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Valida que el correo no sea desechable/temporal y que su dominio exista (MX/A). */
class CorreoReal implements ValidationRule
{
    private const DOMINIOS_TEMPORALES = [
        'mailinator.com', 'yopmail.com', 'guerrillamail.com', 'guerrillamail.org',
        'tempmail.com', 'temp-mail.org', '10minutemail.com', 'throwawaymail.com',
        'trashmail.com', 'sharklasers.com', 'getnada.com', 'dispostable.com',
        'fakeinbox.com', 'maildrop.cc', 'mohmal.com', 'tempail.com', 'emailondeck.com',
        'ejemplo.com', 'example.com', 'test.com',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $correo = strtolower(trim((string) $value));
        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $fail('Ingresa un correo electrónico válido.');

            return;
        }

        $dominio = substr(strrchr($correo, '@') ?: '', 1);
        if ($dominio === '' || in_array($dominio, self::DOMINIOS_TEMPORALES, true)) {
            $fail('Usa tu correo personal o empresarial, no un correo temporal.');

            return;
        }

        if (! app()->runningUnitTests() && ! checkdnsrr($dominio, 'MX') && ! checkdnsrr($dominio, 'A')) {
            $fail('El dominio de ese correo no parece válido o no recibe correos.');
        }
    }
}
