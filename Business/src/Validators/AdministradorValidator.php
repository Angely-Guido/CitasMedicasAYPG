<?php
declare (strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class AdministradorValidator {
    private function reglas(): array {
        return [
            'nombre_completo' => [
                'regla' => v::stringType()->notBlank()->length(v::between(1, 150)),
                'mensaje' => 'El nombre completo es obligatorio y debe tener máximo 150 caracteres.',
            ],
            'username' => [
                'regla' => v::stringType()->notBlank()->length(v::between(1, 50)),
                'mensaje' => 'El username es obligatorio y debe tener máximo 50 caracteres.',
            ],
            'password' => [
                'regla' => v::stringType()->notBlank()->length(v::between(8, 64)),
                'mensaje' => 'La contraseña debe tener entre 8 y 64 caracteres.',
            ],
        ];
    }

    public function validate(array $data): array {
        return $this->validarCampos($data, array_keys($this->reglas()));
    }

    public function validateUpdate(array $data): array {
        return $this->validarCampos($data, ['nombre_completo']);
    }

    private function validarCampos(array $data, array $campos): array {
        $reglas = $this->reglas();
        $errores = [];

        foreach ($campos as $campo) {
            $regla = $reglas[$campo]['regla'];
            $mensaje = $reglas[$campo]['mensaje'];

            if ($regla->validate($data[$campo] ?? null)->hasFailed()) {
                $errores[$campo] = $mensaje;
            }
        }

        return $errores;
    }
}