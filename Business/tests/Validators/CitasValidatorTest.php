<?php

declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\CitasValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CitasValidatorTest extends TestCase
{
    private CitasValidator $validator;

    protected function setUp(): void
    {
        $zona = new \DateTimeZone('America/Costa_Rica');
        $this->validator = new CitasValidator(new \DateTimeImmutable('2026-10-01 08:00:00', $zona));
    }

    public function testAcceptsAValidAppointment(): void
    {
        self::assertSame([], $this->validator->validateCreate($this->validAppointment()));
    }

    public function testAcceptsAnAppointmentWithoutOptionalReason(): void
    {
        $appointment = $this->validAppointment();
        unset($appointment['motivo']);

        self::assertSame([], $this->validator->validateCreate($appointment));
    }

    #[DataProvider('invalidCreateFieldProvider')]
    public function testRejectsInvalidAppointmentFields(string $field, mixed $value): void
    {
        $appointment = $this->validAppointment();
        $appointment[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validateCreate($appointment));
    }

    public static function invalidCreateFieldProvider(): array
    {
        return [
            'non-positive patient ID' => ['paciente_id', 0],
            'non-numeric doctor ID' => ['medico_id', 'abc'],
            'impossible date' => ['fecha_hora', '2026-02-30 10:00:00'],
            'wrong date format' => ['fecha_hora', '15/10/2026 10:00'],
            'past date (RN-01)' => ['fecha_hora', '2026-09-30 10:00:00'],
            'one second in the past (RN-01)' => ['fecha_hora', '2026-10-01 07:59:59'],
            'non-text reason' => ['motivo', 123],
            'reason over 500 characters (RN-06)' => ['motivo', 501],
            'unsupported field' => ['id', 1],
        ];
    }

    public function testRejectsAReasonOver500Characters(): void
    {
        $appointment = $this->validAppointment();
        $appointment['motivo'] = str_repeat('x', 501);

        self::assertArrayHasKey('motivo', $this->validator->validateCreate($appointment));
    }

    public function testAcceptsAReasonOfExactly500Characters(): void
    {
        $appointment = $this->validAppointment();
        $appointment['motivo'] = str_repeat('x', 500);

        self::assertSame([], $this->validator->validateCreate($appointment));
    }

    public function testAcceptsAnAppointmentAtTheCurrentInstant(): void
    {
        $appointment = $this->validAppointment();
        $appointment['fecha_hora'] = '2026-10-01 08:00:00';

        self::assertSame([], $this->validator->validateCreate($appointment));
    }

    public function testParsesDatesInTheConfiguredTimezone(): void
    {
        $fecha = $this->validator->fechaHora('2026-10-15 10:00:00');

        self::assertNotNull($fecha);
        self::assertSame('America/Costa_Rica', $fecha->getTimezone()->getName());
        self::assertNull($this->validator->fechaHora('2026-10-15'));
    }

    public function testAcceptsAValidPartialUpdate(): void
    {
        self::assertSame([], $this->validator->validateUpdate(['motivo' => 'Consulta']));
    }

    public function testRejectsAReschedulingToThePast(): void
    {
        self::assertArrayHasKey('fecha_hora', $this->validator->validateUpdate(['fecha_hora' => '2026-09-01 10:00:00']));
    }

    public function testAcceptsAReschedulingToTheFuture(): void
    {
        self::assertSame([], $this->validator->validateUpdate(['fecha_hora' => '2026-10-20 10:00:00']));
    }

    public function testRejectsAnUpdateWithAReasonOver500Characters(): void
    {
        self::assertArrayHasKey('motivo', $this->validator->validateUpdate(['motivo' => str_repeat('x', 501)]));
    }

    public function testRejectsAnUpdateWithoutAllowedFields(): void
    {
        self::assertArrayHasKey('body', $this->validator->validateUpdate([]));
    }

    public function testRejectsAnUpdateWithOnlyUnsupportedFields(): void
    {
        $errors = $this->validator->validateUpdate(['id' => 5]);

        self::assertArrayHasKey('id', $errors);
        self::assertArrayHasKey('body', $errors);
    }

    public function testAcceptsAValidPositiveId(): void
    {
        self::assertSame([], $this->validator->validateId('42', 'paciente_id'));
    }

    #[DataProvider('invalidIdProvider')]
    public function testRejectsInvalidIds(mixed $id): void
    {
        self::assertArrayHasKey('id', $this->validator->validateId($id));
    }

    public static function invalidIdProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
            'non-numeric' => ['abc'],
            'fractional' => [1.5],
            'missing' => [null],
        ];
    }

    #[DataProvider('validStateProvider')]
    public function testAcceptsValidStateChanges(string $estado): void
    {
        self::assertSame([], $this->validator->validateEstado(['estado' => $estado]));
    }

    public static function validStateProvider(): array
    {
        return ['completed' => ['Completada'], 'cancelled' => ['Cancelada']];
    }

    #[DataProvider('invalidStateProvider')]
    public function testRejectsInvalidStateChanges(mixed $estado): void
    {
        self::assertArrayHasKey('estado', $this->validator->validateEstado(['estado' => $estado]));
    }

    public static function invalidStateProvider(): array
    {
        return [
            'scheduled' => ['Programada'],
            'unknown' => ['x'],
            'empty' => [''],
            'number' => [1],
            'null' => [null],
        ];
    }

    public function testRejectsAMissingState(): void
    {
        self::assertArrayHasKey('estado', $this->validator->validateEstado([]));
    }

    public function testAcceptsValidPagination(): void
    {
        self::assertSame([], $this->validator->validatePaginacion('0', '20'));
        self::assertSame([], $this->validator->validatePaginacion(10, 100));
    }

    #[DataProvider('invalidPaginationProvider')]
    public function testRejectsInvalidPagination(mixed $offset, mixed $limit, string $field): void
    {
        self::assertArrayHasKey($field, $this->validator->validatePaginacion($offset, $limit));
    }

    public static function invalidPaginationProvider(): array
    {
        return [
            'negative offset' => [-1, 10, 'offset'],
            'non-numeric offset' => ['abc', 10, 'offset'],
            'zero limit' => [0, 0, 'limit'],
            'limit over 100' => [0, 101, 'limit'],
            'non-numeric limit' => [0, 'abc', 'limit'],
        ];
    }

    public function testAcceptsAnEmptyFilter(): void
    {
        self::assertSame([], $this->validator->validateFiltro([]));
    }

    public function testAcceptsACompleteFilter(): void
    {
        $filtro = [
            'estado' => 'Programada',
            'medico_id' => '2',
            'paciente_id' => '1',
            'desde' => '2026-10-01',
            'hasta' => '2026-10-31',
        ];

        self::assertSame([], $this->validator->validateFiltro($filtro));
    }

    #[DataProvider('invalidFilterProvider')]
    public function testRejectsInvalidFilters(array $filtro, string $field): void
    {
        self::assertArrayHasKey($field, $this->validator->validateFiltro($filtro));
    }

    public static function invalidFilterProvider(): array
    {
        return [
            'unknown state' => [['estado' => 'x'], 'estado'],
            'invalid doctor' => [['medico_id' => 'abc'], 'medico_id'],
            'zero patient' => [['paciente_id' => '0'], 'paciente_id'],
            'invalid from date' => [['desde' => '01/10/2026'], 'desde'],
            'impossible to date' => [['hasta' => '2026-02-30'], 'hasta'],
            'from after to' => [['desde' => '2026-10-31', 'hasta' => '2026-10-01'], 'hasta'],
        ];
    }

    private function validAppointment(): array
    {
        return [
            'paciente_id' => 1,
            'medico_id' => 2,
            'fecha_hora' => '2026-10-15 10:00:00',
            'motivo' => 'Consulta general',
        ];
    }
}
