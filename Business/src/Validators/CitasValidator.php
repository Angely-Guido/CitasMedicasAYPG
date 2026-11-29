<?php

declare(strict_types=1);

namespace App\Validators;

final class CitasValidator
{
    public const ESTADOS = ['Programada', 'Completada', 'Cancelada'];
    public const ESTADOS_CAMBIO = ['Completada', 'Cancelada'];
    public const MOTIVO_MAX = 500;
    private const CAMPOS = ['paciente_id', 'medico_id', 'fecha_hora', 'motivo'];

    private \DateTimeZone $zona;

    public function __construct(private ?\DateTimeImmutable $ahora = null, string $zona = 'America/Costa_Rica')
    {
        $this->zona = new \DateTimeZone($zona);
    }

    public function ahora(): \DateTimeImmutable
    {
        return $this->ahora ?? new \DateTimeImmutable('now', $this->zona);
    }

    public function fechaHora(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }

        $dateTime = trim($value);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $dateTime, $this->zona);
        $dateErrors = \DateTimeImmutable::getLastErrors();

        if ($parsed === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $parsed->format('Y-m-d H:i:s') !== $dateTime) {
            return null;
        }

        return $parsed;
    }

    public function validateId(mixed $id, string $field = 'id'): array
    {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT);
        if ($validatedId === false || $validatedId < 1) {
            return [$field => 'Debe ser un entero positivo.'];
        }

        return [];
    }

    public function validateCreate(array $data): array
    {
        $errors = [];

        foreach (array_diff(array_keys($data), self::CAMPOS) as $field) {
            $errors[$field] = 'Este campo no se puede enviar al crear una cita.';
        }

        foreach (['paciente_id', 'medico_id'] as $field) {
            $validatedId = filter_var($data[$field] ?? null, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                $errors[$field] = 'Debe ser un entero positivo.';
            }
        }

        return $errors + $this->validarFechaHora($data['fecha_hora'] ?? null) + $this->validarMotivo($data);
    }

    public function validateUpdate(array $data): array
    {
        $errors = [];

        foreach (array_diff(array_keys($data), self::CAMPOS) as $field) {
            $errors[$field] = 'Este campo no se puede actualizar en una cita.';
        }

        if (array_intersect(array_keys($data), self::CAMPOS) === []) {
            $errors['body'] = 'Debe indicar al menos un campo válido para actualizar.';
        }

        foreach (['paciente_id', 'medico_id'] as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $validatedId = filter_var($data[$field], FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                $errors[$field] = 'Debe ser un entero positivo.';
            }
        }

        if (array_key_exists('fecha_hora', $data)) {
            $errors += $this->validarFechaHora($data['fecha_hora']);
        }

        return $errors + $this->validarMotivo($data);
    }

    public function validateEstado(array $data): array
    {
        $estado = $data['estado'] ?? null;
        if (!is_string($estado) || !in_array($estado, self::ESTADOS_CAMBIO, true)) {
            return ['estado' => 'El estado debe ser Completada o Cancelada.'];
        }

        return [];
    }

    public function validatePaginacion(mixed $offset, mixed $limit): array
    {
        $errors = [];

        $validatedOffset = filter_var($offset, FILTER_VALIDATE_INT);
        if ($validatedOffset === false || $validatedOffset < 0) {
            $errors['offset'] = 'Debe ser un entero mayor o igual a 0.';
        }

        $validatedLimit = filter_var($limit, FILTER_VALIDATE_INT);
        if ($validatedLimit === false || $validatedLimit < 1 || $validatedLimit > 100) {
            $errors['limit'] = 'Debe ser un entero entre 1 y 100.';
        }

        return $errors;
    }

    public function validateFiltro(array $query): array
    {
        $errors = [];

        $estado = $query['estado'] ?? '';
        if ($estado !== '' && (!is_string($estado) || !in_array($estado, self::ESTADOS, true))) {
            $errors['estado'] = 'Debe ser Programada, Completada o Cancelada.';
        }

        foreach (['medico_id', 'paciente_id'] as $field) {
            $value = $query[$field] ?? '';
            if ($value === '') {
                continue;
            }
            $validatedId = filter_var($value, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                $errors[$field] = 'Debe ser un entero positivo.';
            }
        }

        $fechas = [];
        foreach (['desde', 'hasta'] as $field) {
            $value = $query[$field] ?? '';
            if ($value === '') {
                continue;
            }
            $fecha = $this->soloFecha($value);
            if ($fecha === null) {
                $errors[$field] = 'Debe tener el formato Y-m-d.';
            } else {
                $fechas[$field] = $fecha;
            }
        }

        if (isset($fechas['desde'], $fechas['hasta']) && $fechas['desde'] > $fechas['hasta']) {
            $errors['hasta'] = 'Debe ser igual o posterior a la fecha inicial.';
        }

        return $errors;
    }

    private function validarFechaHora(mixed $value): array
    {
        $fecha = $this->fechaHora($value);
        if ($fecha === null) {
            return ['fecha_hora' => 'Debe tener el formato Y-m-d H:i:s.'];
        }
        if ($fecha < $this->ahora()) {
            return ['fecha_hora' => 'No se puede crear ni reprogramar una cita con fecha y hora en el pasado.'];
        }

        return [];
    }

    private function validarMotivo(array $data): array
    {
        if (!array_key_exists('motivo', $data) || $data['motivo'] === null) {
            return [];
        }
        if (!is_string($data['motivo'])) {
            return ['motivo' => 'El motivo debe ser texto o null.'];
        }
        if (mb_strlen(trim($data['motivo'])) > self::MOTIVO_MAX) {
            return ['motivo' => 'El motivo no puede superar los ' . self::MOTIVO_MAX . ' caracteres.'];
        }

        return [];
    }

    private function soloFecha(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }

        $fecha = trim($value);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha, $this->zona);
        $dateErrors = \DateTimeImmutable::getLastErrors();

        if ($parsed === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $parsed->format('Y-m-d') !== $fecha) {
            return null;
        }

        return $parsed;
    }
}