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