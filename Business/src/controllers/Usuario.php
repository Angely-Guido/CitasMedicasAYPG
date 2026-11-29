<?php

declare(strict_types=1);

namespace App\controllers;

use App\Services\DataService;
use App\Validators\PasswordValidator;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Usuario
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function changePassword(Request $request, Response $response, array $args): Response
    {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = (new PasswordValidator())->validateChange($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        $usuarioId = $this->usuarioDelToken($request);
        if ($usuarioId < 1) {
            return $this->json($response, ['error' => 'No se pudo identificar al usuario.'], 403);
        }

        // Solo se reenvían la actual y la nueva; la confirmación se valida aquí
        $body = json_encode([
            'password_actual' => $data['password_actual'],
            'password_nueva' => $data['password_nueva'],
        ], JSON_THROW_ON_ERROR);

        return $this->reenviar($response, 'usuarios/' . $usuarioId . '/password', $body);
    }

    // El Admin asigna una contraseña temporal a otro usuario
    public function resetPassword(Request $request, Response $response, array $args): Response
    {
        $validator = new PasswordValidator();
        $id = $args['id'] ?? null;
        $idErrors = $validator->validateUserId($id);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = $validator->validateReset($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        if ((int) $id === $this->usuarioDelToken($request)) {
            return $this->json($response, [
                'error' => 'Para cambiar su propia contraseña use la opción Cambiar contraseña.',
            ], 403);
        }

        $body = json_encode(['password' => $data['password']], JSON_THROW_ON_ERROR);

        return $this->reenviar($response, 'usuarios/' . (int) $id . '/reset-password', $body);
    }

    private function reenviar(Response $response, string $path, string $body): Response
    {
        try {
            $upstream = $this->container->get(DataService::class)->patch($path, $body);
            return $this->proxyResponse($response, $upstream);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    private function usuarioDelToken(Request $request): int
    {
        $token = $request->getAttribute('token');
        return is_array($token) ? (int) ($token['sub'] ?? 0) : 0;
    }

    private function leerJson(Request $request): ?array
    {
        $request->getBody()->rewind();
        $data = json_decode((string) $request->getBody(), true);
        return is_array($data) && json_last_error() === JSON_ERROR_NONE ? $data : null;
    }

    private function proxyResponse(Response $response, Response $upstream): Response
    {
        $response->getBody()->write((string) $upstream->getBody());
        return $response
            ->withHeader('Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
            ->withStatus($upstream->getStatusCode());
    }

    private function json(Response $response, array $payload, int $status): Response
    {
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}