<?php
declare (strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class PasswordValidator {
    // Cambio de la propia contraseña: actual, nueva y confirmación
    public function validateChange(array $data): array {
        $errores = [];
        $actual = $data['password_actual'] ?? null;
        $nueva = $data['password_nueva'] ?? null;
        $confirmacion = $data['password_confirmacion'] ?? null;

        if (v::stringType()->notBlank()->validate($actual)->hasFailed()) {
            $errores['password_actual'] = 'La contraseña actual es obligatoria.';
        }

        if ($this->reglaPassword()->validate($nueva)->hasFailed()) {
            $errores['password_nueva'] = 'La nueva contraseña debe tener entre 8 y 64 caracteres.';
        } elseif ($nueva === $actual) {
            $errores['password_nueva'] = 'La nueva contraseña debe ser distinta de la actual.';
        }

        if (!is_string($confirmacion) || $confirmacion !== $nueva) {
            $errores['password_confirmacion'] = 'La confirmación no coincide con la nueva contraseña.';
        }

        return $errores;
    }

    // Reseteo por el Admin: contraseña temporal
    public function validateReset(array $data): array {
        if ($this->reglaPassword()->validate($data['password'] ?? null)->hasFailed()) {
            return ['password' => 'La contraseña temporal debe tener entre 8 y 64 caracteres.'];
        }
        return [];
    }

    public function validateUserId(mixed $id): array {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT);
        if ($validatedId === false || $validatedId < 1) {
            return ['id' => 'Debe ser un entero positivo.'];
        }
        return [];
    }

    private function reglaPassword() {
        return v::stringType()->notBlank()->length(v::between(8, 64));
    }
}