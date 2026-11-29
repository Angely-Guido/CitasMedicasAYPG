<?php

declare(strict_types=1);

namespace App\controllers;

use App\Middleware\RoleMiddleware;
use App\Services\DataService;
use App\Validators\CitasValidator;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class Citas
{
    public function __construct(private ContainerInterface $container)
    {
    }

    public function filter(Request $request, Response $response, array $args): Response
    {
        $validator = $this->validator();
        $params = $request->getQueryParams();
        $errors = $validator->validatePaginacion($args['offset'] ?? null, $args['limit'] ?? null)
            + $validator->validateFiltro($params);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->ejecutar($response, function () use ($response, $args, $params): Response {
            $upstream = $this->data()->get(
                'citas/filter/' . (int) $args['offset'] . '/' . (int) $args['limit'],
                $this->filtros($params, ['estado', 'medico_id', 'paciente_id', 'desde', 'hasta'])
            );
            return $this->proxyResponse($response, $upstream);
        });
    }

    public function misCitas(Request $request, Response $response, array $args): Response
    {
        $validator = $this->validator();
        $params = $request->getQueryParams();
        $errors = $validator->validatePaginacion($params['offset'] ?? 0, $params['limit'] ?? 20)
            + $validator->validateFiltro(array_intersect_key($params, array_flip(['estado', 'desde', 'hasta'])));
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->ejecutar($response, function () use ($request, $response, $params): Response {
            $rol = $this->rolId($request);
            $campo = match ($rol) {
                RoleMiddleware::MEDICO => 'medico_id',
                RoleMiddleware::PACIENTE => 'paciente_id',
                default => null,
            };
            if ($campo === null) {
                return $this->json($response, ['error' => 'No tiene permiso para realizar esta operación.'], 403);
            }

            $perfil = $this->perfil($request, $response);
            if ($perfil instanceof Response) {
                return $perfil;
            }
            if ($perfil[$campo] === null) {
                return $this->json($response, ['error' => 'El usuario no tiene un perfil asociado.'], 403);
            }

            $query = $this->filtros($params, ['estado', 'desde', 'hasta']);
            $query[$campo] = $perfil[$campo];

            $upstream = $this->data()->get(
                'citas/filter/' . (int) ($params['offset'] ?? 0) . '/' . (int) ($params['limit'] ?? 20),
                $query
            );
            return $this->proxyResponse($response, $upstream);
        });
    }

    public function readPaciente(Request $request, Response $response, array $args): Response
    {
        return $this->leerPorId($request, $response, $args['id'] ?? null, 'paciente_id', 'citas/paciente/', RoleMiddleware::PACIENTE);
    }

    public function readMedico(Request $request, Response $response, array $args): Response
    {
        return $this->leerPorId($request, $response, $args['id'] ?? null, 'medico_id', 'citas/medico/', RoleMiddleware::MEDICO);
    }

    public function create(Request $request, Response $response, array $args): Response
    {
        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = $this->validator()->validateCreate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        $body = json_encode($this->normalize($data), JSON_THROW_ON_ERROR);

        return $this->ejecutar($response, function () use ($response, $body): Response {
            return $this->proxyResponse($response, $this->data()->post('citas', $body));
        });
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $validator = $this->validator();
        $id = $args['id'] ?? null;
        $idErrors = $validator->validateId($id);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }

        $errors = $validator->validateUpdate($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        $body = json_encode($this->normalize($data), JSON_THROW_ON_ERROR);

        return $this->ejecutar($response, function () use ($response, $id, $body): Response {
            $cita = $this->cargarCita($response, (int) $id);
            if ($cita instanceof Response) {
                return $cita;
            }
            // RN-04
            if ($cita['estado'] !== 'Programada') {
                return $this->json($response, ['error' => 'Solo las citas programadas se pueden modificar.'], 409);
            }

            return $this->proxyResponse($response, $this->data()->put('citas/' . (int) $id, $body));
        });
    }

    public function cancel(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'] ?? null;
        $idErrors = $this->validator()->validateId($id);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        return $this->ejecutar($response, function () use ($request, $response, $id): Response {
            $cita = $this->cargarCita($response, (int) $id);
            if ($cita instanceof Response) {
                return $cita;
            }

            $esPaciente = $this->rolId($request) === RoleMiddleware::PACIENTE;
            if ($esPaciente) {
                $perfil = $this->perfil($request, $response);
                if ($perfil instanceof Response) {
                    return $perfil;
                }
                if ((int) $cita['paciente_id'] !== $perfil['paciente_id']) {
                    return $this->json($response, ['error' => 'No puede cancelar citas de otro paciente.'], 403);
                }
            }

            // RN-04
            if ($cita['estado'] !== 'Programada') {
                return $this->json($response, ['error' => 'Solo las citas programadas se pueden cancelar.'], 409);
            }

            if ($esPaciente) {
                $validator = $this->validator();
                $horas = $this->container->get('config')->horas_min_cancelacion;
                $fecha = $validator->fechaHora($cita['fecha_hora']);
                if ($fecha === null || $fecha < $validator->ahora()->modify('+' . $horas . ' hours')) {
                    return $this->json($response, [
                        'error' => 'Solo puede cancelar una cita con al menos ' . $horas . ' horas de anticipación.',
                    ], 403);
                }
            }

            return $this->proxyResponse($response, $this->data()->patch('citas/cancel/' . (int) $id));
        });
    }

    public function updateEstado(Request $request, Response $response, array $args): Response
    {
        $validator = $this->validator();
        $id = $args['id'] ?? null;
        $idErrors = $validator->validateId($id);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        $data = $this->leerJson($request);
        if ($data === null) {
            return $this->json($response, ['errors' => ['body' => 'Debe enviar un objeto JSON válido.']], 422);
        }
        $errors = $validator->validateEstado($data);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }
        $estado = (string) $data['estado'];

        $esMedico = $this->rolId($request) === RoleMiddleware::MEDICO;
        if ($esMedico && $estado !== 'Completada') {
            return $this->json($response, ['error' => 'El médico solo puede marcar la cita como Completada.'], 403);
        }

        return $this->ejecutar($response, function () use ($request, $response, $id, $estado, $esMedico, $validator): Response {
            $cita = $this->cargarCita($response, (int) $id);
            if ($cita instanceof Response) {
                return $cita;
            }

            if ($esMedico) {
                $perfil = $this->perfil($request, $response);
                if ($perfil instanceof Response) {
                    return $perfil;
                }
                if ((int) $cita['medico_id'] !== $perfil['medico_id']) {
                    return $this->json($response, ['error' => 'No puede cambiar el estado de citas de otro médico.'], 403);
                }
            }

            
            if ($cita['estado'] !== 'Programada') {
                return $this->json($response, ['error' => 'Solo las citas programadas pueden cambiar de estado.'], 409);
            }

            
            if ($estado === 'Completada') {
                $fecha = $validator->fechaHora($cita['fecha_hora']);
                if ($fecha === null || $fecha > $validator->ahora()) {
                    return $this->json($response, [
                        'error' => 'No se puede marcar como atendida una cita antes de su fecha y hora.',
                    ], 409);
                }
            }

            $body = json_encode(['estado' => $estado], JSON_THROW_ON_ERROR);
            return $this->proxyResponse($response, $this->data()->patch('citas/estado/' . (int) $id, $body));
        });
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $id = $args['id'] ?? null;
        $idErrors = $this->validator()->validateId($id);
        if ($idErrors !== []) {
            return $this->json($response, ['errors' => $idErrors], 422);
        }

        return $this->ejecutar($response, function () use ($response, $id): Response {
            $cita = $this->cargarCita($response, (int) $id);
            if ($cita instanceof Response) {
                return $cita;
            }
            // RN-07
            if ($cita['estado'] !== 'Cancelada') {
                return $this->json($response, ['error' => 'Solo se pueden eliminar citas canceladas.'], 409);
            }

            return $this->proxyResponse($response, $this->data()->delete('citas/' . (int) $id));
        });
    }

    // Consulta por paciente o médico: el Admin ve cualquiera; el dueño solo las suyas
    private function leerPorId(Request $request, Response $response, mixed $id, string $campo, string $path, int $rolDueno): Response
    {
        $errors = $this->validator()->validateId($id, $campo);
        if ($errors !== []) {
            return $this->json($response, ['errors' => $errors], 422);
        }

        return $this->ejecutar($response, function () use ($request, $response, $id, $campo, $path, $rolDueno): Response {
            if ($this->rolId($request) === $rolDueno) {
                $perfil = $this->perfil($request, $response);
                if ($perfil instanceof Response) {
                    return $perfil;
                }
                if ($perfil[$campo] !== (int) $id) {
                    return $this->json($response, ['error' => 'Solo puede consultar sus propias citas.'], 403);
                }
            }

            return $this->proxyResponse($response, $this->data()->get($path . rawurlencode((string) $id)));
        });
    }

    // Devuelve la cita (con nombres) o la respuesta de error de Data (404, 502...)
    private function cargarCita(Response $response, int $id): array|Response
    {
        $upstream = $this->data()->get('citas/' . $id);
        if ($upstream->getStatusCode() !== 200) {
            return $this->proxyResponse($response, $upstream);
        }

        $payload = json_decode((string) $upstream->getBody(), true);
        $cita = is_array($payload) ? ($payload['data'] ?? null) : null;

        return is_array($cita)
            ? $cita
            : $this->json($response, ['error' => 'Respuesta inválida del servicio de datos.'], 502);
    }

    private function perfil(Request $request, Response $response): array|Response
    {
        $usuarioId = (int) ($this->token($request)['sub'] ?? 0);
        $upstream = $this->data()->get('usuarios/' . $usuarioId . '/perfil');
        if ($upstream->getStatusCode() !== 200) {
            return $this->json($response, ['error' => 'No se pudo identificar el perfil del usuario.'], 403);
        }

        $payload = json_decode((string) $upstream->getBody(), true);
        $data = is_array($payload) && is_array($payload['data'] ?? null) ? $payload['data'] : [];

        return [
            'medico_id' => isset($data['medico_id']) ? (int) $data['medico_id'] : null,
            'paciente_id' => isset($data['paciente_id']) ? (int) $data['paciente_id'] : null,
        ];
    }

    private function token(Request $request): array
    {
        $token = $request->getAttribute('token');
        return is_array($token) ? $token : [];
    }

    private function rolId(Request $request): int
    {
        return (int) ($this->token($request)['rol_id'] ?? 0);
    }

    private function validator(): CitasValidator
    {
        return new CitasValidator(null, $this->container->get('config')->timezone);
    }

    private function data(): DataService
    {
        return $this->container->get(DataService::class);
    }

    private function filtros(array $params, array $permitidos): array
    {
        $query = [];
        foreach ($permitidos as $campo) {
            $valor = $params[$campo] ?? '';
            if (is_string($valor) && trim($valor) !== '') {
                $query[$campo] = trim($valor);
            }
        }
        return $query;
    }

    private function ejecutar(Response $response, callable $accion): Response
    {
        try {
            return $accion();
        } catch (ConnectException) {
            return $this->json($response, ['error' => 'El servicio de datos no está disponible.'], 502);
        } catch (RequestException) {
            return $this->json($response, ['error' => 'No se pudo consultar el servicio de datos.'], 502);
        }
    }

    private function leerJson(Request $request): ?array
    {
        $request->getBody()->rewind();
        $data = json_decode((string) $request->getBody(), true);
        return is_array($data) && json_last_error() === JSON_ERROR_NONE ? $data : null;
    }

    private function normalize(array $data): array
    {
        foreach (['paciente_id', 'medico_id'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = (int) $data[$field];
            }
        }

        if (array_key_exists('fecha_hora', $data)) {
            $data['fecha_hora'] = trim($data['fecha_hora']);
        }
        if (isset($data['motivo'])) {
            $data['motivo'] = trim($data['motivo']);
            if ($data['motivo'] === '') {
                $data['motivo'] = null;
            }
        }

        return $data;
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