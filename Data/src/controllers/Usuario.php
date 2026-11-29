<?php

declare(strict_types=1);

namespace App\controllers;

use App\Models\Medico as MedicoModel;
use App\Models\PacienteModel;
use App\Models\User;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class Usuario
{
    public function __construct(private ContainerInterface $container) {}

    public function perfil(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $usuario = User::find($args['id'] ?? null);
        if ($usuario === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
        }

        $medicoId = MedicoModel::query()->where('usuario_id', $usuario->id)->value('id');
        $pacienteId = PacienteModel::query()->where('usuario_id', $usuario->id)->value('id');

        return $this->json($response, ['data' => [
            'usuario_id' => $usuario->id,
            'rol_id' => $usuario->rol_id,
            'medico_id' => $medicoId !== null ? (int) $medicoId : null,
            'paciente_id' => $pacienteId !== null ? (int) $pacienteId : null,
        ]], 200);
    }

        public function cambiarPassword(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $actual = (string) ($data['password_actual'] ?? '');
        $nueva = (string) ($data['password_nueva'] ?? '');

        $errors = [];
        if ($actual === '') {
            $errors['password_actual'] = 'La contraseña actual es obligatoria.';
        }
        $errors += $this->validarNueva($nueva, 'password_nueva');
        if ($errors === [] && $actual === $nueva) {
            $errors['password_nueva'] = 'La nueva contraseña debe ser distinta de la actual.';
        }
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $usuario = User::find($args['id'] ?? null);
        if ($usuario === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
        }
        if (!password_verify($actual, (string) $usuario->password)) {
            return $this->json($response, [
                'errors' => ['password_actual' => 'La contraseña actual no es correcta.'],
            ], 422);
        }

        $usuario->password = password_hash($nueva, PASSWORD_DEFAULT);
        $usuario->save();

        return $this->json($response, ['message' => 'Contraseña actualizada exitosamente'], 200);
    }

    // El Admin asigna una contraseña temporal a otro usuario
    public function resetearPassword(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $errors = $this->validarNueva((string) ($data['password'] ?? ''), 'password');
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $usuario = User::find($args['id'] ?? null);
        if ($usuario === null) {
            return $this->json($response, ['error' => 'Usuario no encontrado.'], 404);
        }

        $usuario->password = password_hash((string) $data['password'], PASSWORD_DEFAULT);
        $usuario->tkRef = ''; // invalida el token de refresco: el usuario debe iniciar sesión de nuevo
        $usuario->save();

        return $this->json($response, ['message' => 'Contraseña restablecida exitosamente'], 200);
    }

    private function validarNueva(string $password, string $campo): array
    {
        $largo = mb_strlen($password);
        if ($largo < 8 || $largo > 64) {
            return [$campo => 'La contraseña debe tener entre 8 y 64 caracteres.'];
        }
        return [];
    }

    private function json(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}