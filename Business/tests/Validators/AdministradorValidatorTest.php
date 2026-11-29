<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\AdministradorValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AdministradorValidatorTest extends TestCase
{
    private AdministradorValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new AdministradorValidator();
    }

    public function testAcceptsAValidAdmin(): void
    {
        self::assertSame([], $this->validator->validate($this->validAdmin()));
    }

    public function testAcceptsBoundaryLengths(): void
    {
        $admin = $this->validAdmin();
        $admin['nombre_completo'] = str_repeat('a', 150);
        $admin['username'] = str_repeat('u', 50);
        $admin['password'] = str_repeat('p', 8);

        self::assertSame([], $this->validator->validate($admin));
    }

    #[DataProvider('invalidFieldProvider')]
    public function testRejectsInvalidFields(string $field, mixed $value): void
    {
        $admin = $this->validAdmin();
        $admin[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validate($admin));
    }

    public static function invalidFieldProvider(): array
    {
        return [
            'empty full name' => ['nombre_completo', ''],
            'blank full name' => ['nombre_completo', '   '],
            'too long full name' => ['nombre_completo', str_repeat('a', 151)],
            'empty username' => ['username', ''],
            'too long username' => ['username', str_repeat('u', 51)],
            'short password' => ['password', 'Clave12'],
            'empty password' => ['password', ''],
        ];
    }

    #[DataProvider('requiredFieldProvider')]
    public function testRejectsMissingFields(string $field): void
    {
        $admin = $this->validAdmin();
        unset($admin[$field]);

        self::assertArrayHasKey($field, $this->validator->validate($admin));
    }

    public static function requiredFieldProvider(): array
    {
        return [
            'missing full name' => ['nombre_completo'],
            'missing username' => ['username'],
            'missing password' => ['password'],
        ];
    }

    public function testUpdateAcceptsOnlyTheName(): void
    {
        $errors = $this->validator->validateUpdate(['nombre_completo' => 'Ana Maria Solano']);

        self::assertSame([], $errors);
    }

    public function testUpdateIgnoresUsernameAndPassword(): void
    {
        $admin = $this->validAdmin();
        $admin['username'] = '';
        $admin['password'] = '1';

        self::assertSame([], $this->validator->validateUpdate($admin));
    }

    public function testUpdateRequiresTheName(): void
    {
        self::assertArrayHasKey('nombre_completo', $this->validator->validateUpdate([]));
    }

    #[DataProvider('invalidNameProvider')]
    public function testUpdateRejectsInvalidName(mixed $value): void
    {
        $errors = $this->validator->validateUpdate(['nombre_completo' => $value]);

        self::assertArrayHasKey('nombre_completo', $errors);
    }

    public static function invalidNameProvider(): array
    {
        return [
            'empty' => [''],
            'blank' => ['   '],
            'too long' => [str_repeat('a', 151)],
            'null' => [null],
        ];
    }

    private function validAdmin(): array
    {
        return [
            'nombre_completo' => 'Ana Maria Solano',
            'username' => 'adminana',
            'password' => 'Clave1234',
        ];
    }
}