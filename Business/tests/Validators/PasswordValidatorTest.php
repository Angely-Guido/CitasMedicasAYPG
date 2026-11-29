<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\PasswordValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PasswordValidatorTest extends TestCase
{
    private PasswordValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new PasswordValidator();
    }

    public function testAcceptsAValidPasswordChange(): void
    {
        self::assertSame([], $this->validator->validateChange($this->validChange()));
    }

    public function testAcceptsBoundaryLengthsForTheNewPassword(): void
    {
        foreach ([8, 64] as $length) {
            $change = $this->validChange();
            $change['password_nueva'] = str_repeat('n', $length);
            $change['password_confirmacion'] = str_repeat('n', $length);

            self::assertSame([], $this->validator->validateChange($change));
        }
    }

    #[DataProvider('invalidChangeFieldProvider')]
    public function testRejectsInvalidChangeFields(string $field, mixed $value): void
    {
        $change = $this->validChange();
        $change[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validateChange($change));
    }

    public static function invalidChangeFieldProvider(): array
    {
        return [
            'empty current password' => ['password_actual', ''],
            'blank current password' => ['password_actual', '   '],
            'non-text current password' => ['password_actual', 123],
            'null current password' => ['password_actual', null],
            'short new password' => ['password_nueva', '1234567'],
            'long new password' => ['password_nueva', str_repeat('p', 65)],
            'empty new password' => ['password_nueva', ''],
            'non-text new password' => ['password_nueva', 12345678],
            'null confirmation' => ['password_confirmacion', null],
            'different confirmation' => ['password_confirmacion', 'Otra2026!x'],
        ];
    }

    public function testRejectsANewPasswordEqualToTheCurrentOne(): void
    {
        $change = [
            'password_actual' => 'Misma2026!x',
            'password_nueva' => 'Misma2026!x',
            'password_confirmacion' => 'Misma2026!x',
        ];

        self::assertArrayHasKey('password_nueva', $this->validator->validateChange($change));
    }

    public function testRejectsAChangeWithoutFields(): void
    {
        $errors = $this->validator->validateChange([]);

        self::assertArrayHasKey('password_actual', $errors);
        self::assertArrayHasKey('password_nueva', $errors);
        self::assertArrayHasKey('password_confirmacion', $errors);
    }

    public function testAcceptsAValidReset(): void
    {
        self::assertSame([], $this->validator->validateReset(['password' => 'Temporal2026!']));
    }

    public function testAcceptsBoundaryLengthsForAReset(): void
    {
        self::assertSame([], $this->validator->validateReset(['password' => str_repeat('t', 8)]));
        self::assertSame([], $this->validator->validateReset(['password' => str_repeat('t', 64)]));
    }

    #[DataProvider('invalidResetProvider')]
    public function testRejectsInvalidResets(mixed $password): void
    {
        self::assertArrayHasKey('password', $this->validator->validateReset(['password' => $password]));
    }

    public static function invalidResetProvider(): array
    {
        return [
            'empty' => [''],
            'only spaces' => ['        '],
            'too short' => ['1234567'],
            'too long' => [str_repeat('p', 65)],
            'non-text' => [12345678],
            'null' => [null],
        ];
    }

    public function testRejectsAResetWithoutPassword(): void
    {
        self::assertArrayHasKey('password', $this->validator->validateReset([]));
    }

    public function testAcceptsAValidUserId(): void
    {
        self::assertSame([], $this->validator->validateUserId('42'));
    }

    #[DataProvider('invalidUserIdProvider')]
    public function testRejectsInvalidUserIds(mixed $id): void
    {
        self::assertArrayHasKey('id', $this->validator->validateUserId($id));
    }

    public static function invalidUserIdProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
            'non-numeric' => ['abc'],
            'fractional' => [1.5],
            'missing' => [null],
        ];
    }

    private function validChange(): array
    {
        return [
            'password_actual' => 'Prueba2026!',
            'password_nueva' => 'Nueva2026!x',
            'password_confirmacion' => 'Nueva2026!x',
        ];
    }
}