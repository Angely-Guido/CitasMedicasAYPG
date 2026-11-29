<?php
namespace App\controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Container\ContainerInterface;
use App\Services\DataService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use App\Validators\AdministradorValidator;

class Administrador {

    public function __construct(private ContainerInterface $container) {}

    public function read(Request $request, Response $response, array $args): Response {
        try {
            $dataService = $this->container->get(DataService::class);
            $path = isset($args['id']) ? 'administradores/' . rawurlencode($args['id']) : 'administradores';

            return $this->proxy($response, $dataService->get($path));
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    public function filter(Request $request, Response $response, array $args): Response {
        try {
            $dataService = $this->container->get(DataService::class);
            $path = 'administradores/filter/' . rawurlencode($args['offset']) . '/' . rawurlencode($args['limit']);

            return $this->proxy($response, $dataService->get($path, $request->getQueryParams()));
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    public function create(Request $request, Response $response, array $args): Response {
        try {
            $data = $this->leerJson($request);
            if ($data === null) {
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 422);
            }

            $errors = (new AdministradorValidator())->validate($data);
            if ($errors !== []) {
                return $this->json($response, ['errors' => $errors], 422);
            }

            $campos = array_intersect_key($data, array_flip(['nombre_completo', 'username', 'password']));
            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->post('administradores', json_encode($campos, JSON_THROW_ON_ERROR));

            return $this->proxy($response, $upstream);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    public function update(Request $request, Response $response, array $args): Response {
        try {
            $data = $this->leerJson($request);
            if ($data === null) {
                return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido']], 422);
            }

            $errors = (new AdministradorValidator())->validateUpdate($data);
            if ($errors !== []) {
                return $this->json($response, ['errors' => $errors], 422);
            }

            $dataService = $this->container->get(DataService::class);
            $upstream = $dataService->put(
                'administradores/' . rawurlencode($args['id']),
                json_encode(['nombre_completo' => $data['nombre_completo']], JSON_THROW_ON_ERROR)
            );

            return $this->proxy($response, $upstream);
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    public function delete(Request $request, Response $response, array $args): Response {
        try {
            $dataService = $this->container->get(DataService::class);
            $path = 'administradores/' . rawurlencode($args['id']);

            // Se consulta primero al administrador para saber a qué usuario pertenece
            $existente = $dataService->get($path);
            if ($existente->getStatusCode() !== 200) {
                return $this->proxy($response, $existente);
            }

            $datos = json_decode((string) $existente->getBody(), true);
            $usuarioDelAdmin = (int) ($datos['data']['usuario_id'] ?? 0);

            $token = $request->getAttribute('token');
            $usuarioDelToken = is_array($token) ? (int) ($token['sub'] ?? 0) : 0;

            if ($usuarioDelToken > 0 && $usuarioDelAdmin === $usuarioDelToken) {
                return $this->json($response, ['error' => 'Un administrador no puede eliminarse a sí mismo.'], 403);
            }

            return $this->proxy($response, $dataService->delete($path));
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos'], 502);
        }
    }

    private function leerJson(Request $request): ?array {
        $request->getBody()->rewind();
        $data = json_decode((string) $request->getBody(), true);

        return is_array($data) ? $data : null;
    }

    private function proxy(Response $response, Response $upstream): Response {
        // Reenvía la respuesta de la capa de datos tal cual (aunque no sea JSON válido)
        $response->getBody()->write((string) $upstream->getBody());
        return $response
            ->withHeader('Content-Type', $upstream->getHeaderLine('Content-Type') ?: 'application/json; charset=utf-8')
            ->withStatus($upstream->getStatusCode());
    }

    private function json(Response $response, array $payload, int $status): Response {
        $response->getBody()->write(json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}