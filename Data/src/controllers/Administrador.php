<?php

namespace App\controllers;

use App\Models\AdministradorModel as AdminModel;
use App\Models\User;
use Illuminate\Database\QueryException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;

class Administrador
{
    private ContainerInterface $container;

    public function __construct(ContainerInterface $c)
    {
        $this->container = $c;
    }

    public function read(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        if (isset($args['id'])) {
            $admin = AdminModel::query()
                ->select(['administradores.id', 'administradores.usuario_id', 'administradores.nombre_completo', 'usuarios.username'])
                ->join('usuarios', 'administradores.usuario_id', '=', 'usuarios.id')
                ->find($args['id']);

            if ($admin === null) {
                return $this->json($response, ['error' => 'Administrador no encontrado.'], 404);
            }

            return $this->json($response, ['data' => $admin], 200);
        }

        $admins = AdminModel::query()
            ->select(['id', 'usuario_id', 'nombre_completo'])
            ->get()
            ->toArray();
        return $this->json($response, ['data' => $admins], 200);
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $offset = filter_var($args['offset'] ?? 0, FILTER_VALIDATE_INT);
        $limit = filter_var($args['limit'] ?? 20, FILTER_VALIDATE_INT);

        if ($offset === false || $offset < 0 || $limit === false || $limit < 1 || $limit > 100) {
            return $this->json(
                $response,
                ['error' => 'El offset debe ser mayor o igual a 0 y el límite deber estar entre 1 y 100'],
                422
            );
        }
        $params = $request->getQueryParams();
        $name = trim((string) ($params['nombre'] ?? $params['nombre_completo'] ?? ''));

        $query = AdminModel::query()
            ->select([
                'administradores.id',
                'administradores.nombre_completo',
                'administradores.usuario_id',
                'usuarios.username'
            ])
            ->join('usuarios', 'administradores.usuario_id', '=', 'usuarios.id');

        if ($name !== '') {
            $query->where('administradores.nombre_completo', 'like', "%{$name}%");
        }

        $total = (clone $query)->count('administradores.id');

        $admins = $query
            ->orderBy('administradores.nombre_completo')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $admins,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total
            ]
        ], 200);
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        $data = $request->getParsedBody();

        $data = is_array($data) ? $data : [];

        $errors = [];
        $fullName = trim((string) ($data['nombre_completo'] ?? ''));
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($fullName === '' || mb_strlen($fullName) > 150) {
            $errors['nombre_completo'] = 'Es obligatorio y debe tener máximo 150 caracteres.';
        }
        if ($username === '' || mb_strlen($username) > 50) {
            $errors['username'] = 'Es obligatorio y debe tener máximo 50 caracteres.';
        }
        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Debe tener al menos 8 caracteres.';
        }

        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        try {
            $eloquent = $this->container->get('eloquent');
            $admin = $eloquent->connection()->transaction(
                static function () use ($fullName, $username, $password): AdminModel {
                    $roleId = User::query()
                        ->from('roles')
                        ->where('nombre', 'Administrador')
                        ->value('id');

                    if ($roleId === null) {
                        throw new \RuntimeException('El rol Administrador no está configurado.');
                    }

                    $user = User::create([
                        'username' => $username,
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                        'rol_id' => $roleId,
                        'activo' => true,
                    ]);

                    return AdminModel::create([
                        'usuario_id' => $user->id,
                        'nombre_completo' => $fullName
                    ]);
                }
            );
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return $this->json($response, ['error' => 'El nombre de usuario ya está registrado.'], 409);
            }

            throw $exception;
        }

        return $this->json($response, ['data' => $admin->toArray()], 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        if (isset($args['id'])) {
            $admin = AdminModel::find($args['id']);

            if ($admin === null) {
                return $this->json($response, ['error' => 'Administrador no encontrado.'], 404);
            }

            $data = $request->getParsedBody();
            $data = is_array($data) ? $data : [];

            if (isset($data['nombre_completo'])) {
                $fullName = trim((string) $data['nombre_completo']);
                if ($fullName === '' || mb_strlen($fullName) > 150) {
                    return $this->json($response, ['error' => 'Nombre completo inválido.'], 422);
                }
                $admin->nombre_completo = $fullName;
            }

            $admin->save();

            return $this->json($response, ['data' => $admin->toArray()], 200);
        }
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        if (isset($args['id'])) {
            $admin = AdminModel::find($args['id']);

            if ($admin === null) {
                return $this->json($response, ['error' => 'Administrador no encontrado.'], 404);
            }

            $eloquent->connection()->transaction(static function () use ($admin): void {
                $usuarioId = $admin->usuario_id;

                $admin->delete();

                if ($usuarioId !== null) {
                    $usuario = User::find($usuarioId);
                    if ($usuario !== null) {
                        $usuario->delete();
                    }
                }
            });
            return $this->json($response, ['message' => 'Administrador eliminado exitosamente'], 200);
        }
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
