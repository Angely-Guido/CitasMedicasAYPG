<?php

declare(strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;
use Respect\Validation\Exceptions\ValidationException;

final class PacienteValidator
{
    private function reglas(): array
    {
        return [
            'cedula' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->regex('/^(?:[1-9][0-9]{8}|5[0-9]{11})$/'),
                'mensaje' => 'La cédula es obligatoria y debe tener 9 caracteres numéricos ó dimex de 12 dígitos iniciando con 5.',
            ],
            'nombre_completo' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(v::between(11, 150))
                    ->regex('/^[A-Za-zÑñÁÉÍÓÚáéíóú]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóú]{2,}){1,3}$/u'),
                'mensaje' => 'El nombre completo es obligatorio y debe tener entre 11 y 150 caracteres, solo letras y espacios.',
            ],
            'fecha_nacimiento' => [
                'regla' => v::date()->notBlank(),
                'mensaje' => 'La fecha de nacimiento es obligatoria y debe tener un formato válido.',
            ],
            'username' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(v::between(8, 16))
                    ->regex('/^[a-z0-9]{8,16}$/'),
                'mensaje' => 'El username debe tener entre 8 y 16 caracteres y solo letras minúsculas y números, sin espacios.',
            ],
            'password' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(v::between(8, 64))
                    ->regex('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,16}$/'),
                'mensaje' => 'La contraseña debe tener entre 8 y 16 caracteres, incluir mayúscula, minúscula, número y un símbolo especial.',
            ],
            'telefono' => [
                'regla' => v::stringType()
                    ->regex('/^[2-9][0-9]{3}-[0-9]{4}$/')
                    ->length(v::equals(9)),
                'mensaje' => 'El teléfono debe tener el formato 0000-0000 y 9 caracteres.',
            ],
        ];
    }

    public function validate(array $data): array
    {
        return $this->validarCampos($data, array_keys($this->reglas()));
    }

    public function validateUpdate(array $data): array
    {
        return $this->validarCampos($data, ['nombre_completo', 'fecha_nacimiento', 'telefono']);
    }

    private function validarCampos(array $data, array $campos): array
    {
        $reglas = $this->reglas();
        $errores = [];

        foreach ($campos as $campo) {
            $valor = $data[$campo] ?? null;
            if ($campo === 'telefono' && ($valor === null || $valor === "")) {
                continue;
            }
            if ($reglas[$campo]['regla']->validate($valor)->hasFailed()) {
                $errores[$campo] = $reglas[$campo]['mensaje'];
            } elseif ($campo === 'fecha_nacimiento' && $this->esFutura($valor)) {
                $errores[$campo] = 'La fecha de nacimiento no puede ser futura.';
            }
        }

        return $errores;
    }

    private function esFutura(mixed $valor): bool
    {
        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $valor);
        return $fecha !== false && $fecha > new \DateTimeImmutable('today');
    }
}
