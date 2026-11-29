<?php

declare(strict_types=1);

namespace App\controllers;

use Illuminate\Database\QueryException;
use App\Models\CitasModel;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Illuminate\Database\Eloquent\Builder;

class Citas
{


    public function __construct(private ContainerInterface $container) {}

    public function create(Request $request, Response $response, array $args): Response
    {
        $eloquent = $this->container->get('eloquent');
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];

        $patientId = $data['paciente_id'] ?? null;
        $doctorId = $data['medico_id'] ?? null;
        $dateTime = trim((string) ($data['fecha_hora'] ?? ''));
        $reason = isset($data['motivo']) ? trim((string) $data['motivo']) : null;
        if ($reason !== null && $reason === '') {
            $reason = null;
        }
        if ($reason !== null && mb_strlen($reason) > 500) {
            return $this->json($response, ['error' => 'El motivo no puede superar los 500 caracteres.'], 422);
        }

        if ($this->hayConflicto('paciente_id', $patientId, $dateTime)) {
            return $this->json($response, ['error' => 'El paciente ya tiene una cita programada en ese horario.'], 409);
        }

        try {
            $eloquent->connection()->statement(
                'CALL sp_crear_cita(?, ?, ?, ?, @resultado)',
                [$patientId, $doctorId, $dateTime, $reason]
            );
            $result = $eloquent->connection()->selectOne('SELECT @resultado AS resultado');
            $message = (string) ($result->resultado ?? '');
        } catch (QueryException $exception) {
            if ($this->esDuplicado($exception)) {
                return $this->json($response, ['error' => $this->mensajeDuplicado($exception)], 409);
            }
            return $this->json($response, [
                'error' => 'No fue posible agendar la cita. Verifique que el paciente y el médico existan.',
            ], 422);
        }

        if (str_starts_with($message, 'Error:')) {
            return $this->json($response, ['error' => $message], 409);
        }

        return $this->json($response, ['message' => $message], 201);
    }


    public function readPaciente(Request $request, Response $response, array $args): Response
    {
        $patientId = $args['id'] ?? $request->getQueryParams()['paciente_id'] ?? null;

        $eloquent = $this->container->get('eloquent');
        $citas = $eloquent->connection()->select(
            'CALL sp_obtener_citas_paciente(?)',
            [$patientId]
        );
        $status = sizeOf($citas) > 0 ? 200 : 404;
        return $this->json($response, ['data' => $citas], $status);
    }
    public function readMedico(Request $request, Response $response, array $args): Response
    {
        $doctorId = $args['id'] ?? $request->getQueryParams()['medico_id'] ?? null;

        $eloquent = $this->container->get('eloquent');
        $citas = $eloquent->connection()->select(
            'CALL sp_obtener_citas_medico(?)',
            [$doctorId]
        );
        $status = sizeOf($citas) > 0 ? 200 : 404;
        return $this->json($response, ['data' => $citas], $status);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $cita = CitasModel::find($args['id'] ?? null);
        if ($cita === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }
        if ($cita->estado !== 'Programada') {
            return $this->json($response, ['error' => 'Solo las citas programadas se pueden modificar.'], 409);
        }

        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $changes = array_intersect_key($data, array_flip(['paciente_id', 'medico_id', 'fecha_hora', 'motivo']));

        $doctorId = $changes['medico_id'] ?? $cita->medico_id;
        $patientId = $changes['paciente_id'] ?? $cita->paciente_id;
        $dateTime = $changes['fecha_hora'] ?? $cita->fecha_hora;

        if ($this->hayConflicto('medico_id', $doctorId, $dateTime, $cita->id)) {
            return $this->json($response, ['error' => 'El médico ya tiene una cita programada en ese horario.'], 409);
        }
        if ($this->hayConflicto('paciente_id', $patientId, $dateTime, $cita->id)) {
            return $this->json($response, ['error' => 'El paciente ya tiene una cita programada en ese horario.'], 409);
        }

        try {
            $cita->fill($changes);
            $cita->save();
        } catch (QueryException $exception) {
            if ($this->esDuplicado($exception)) {
                return $this->json($response, ['error' => $this->mensajeDuplicado($exception)], 409);
            }
            return $this->json($response, [
                'error' => 'No fue posible actualizar la cita. Verifique que el paciente y el médico existan.',
            ], 422);
        }

        return $this->json($response, ['data' => $cita->toArray()], 200);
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
        $query = $this->consultaCompleta();

        $estado = trim((string) ($params['estado'] ?? ''));
        if ($estado !== '') {
            $query->where('citas.estado', $estado);
        }
        $medicoId = filter_var($params['medico_id'] ?? null, FILTER_VALIDATE_INT);
        if ($medicoId !== false) {
            $query->where('citas.medico_id', $medicoId);
        }
        $pacienteId = filter_var($params['paciente_id'] ?? null, FILTER_VALIDATE_INT);
        if ($pacienteId !== false) {
            $query->where('citas.paciente_id', $pacienteId);
        }
        $desde = trim((string) ($params['desde'] ?? ''));
        if ($desde !== '') {
            $query->where('citas.fecha_hora', '>=', $desde . ' 00:00:00');
        }
        $hasta = trim((string) ($params['hasta'] ?? ''));
        if ($hasta !== '') {
            $query->where('citas.fecha_hora', '<=', $hasta . ' 23:59:59');
        }

        $total = (clone $query)->count('citas.id');

        $citas = $query
            ->orderBy('citas.fecha_hora', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->toArray();

        return $this->json($response, [
            'data' => $citas,
            'pagination' => [
                'offset' => $offset,
                'limit' => $limit,
                'total' => $total
            ]
        ], 200);
    }

    public function cancel(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $cita = CitasModel::find($args['id'] ?? null);
        if ($cita === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }
        if ($cita->estado !== 'Programada') {
            return $this->json($response, ['error' => 'Solo las citas programadas se pueden cancelar.'], 409);
        }

        $cita->estado = 'Cancelada';
        $cita->save();

        return $this->json($response, ['data' => $cita->toArray()], 200);
    }

    public function updateEstado(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $data = $request->getParsedBody();
        $data = is_array($data) ? $data : [];
        $estado = (string) ($data['estado'] ?? '');

        if (!in_array($estado, ['Completada', 'Cancelada'], true)) {
            return $this->json($response, ['error' => 'El estado debe ser Completada o Cancelada.'], 422);
        }

        $cita = CitasModel::find($args['id'] ?? null);
        if ($cita === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }
        if ($cita->estado !== 'Programada') {
            return $this->json($response, ['error' => 'Solo las citas programadas pueden cambiar de estado.'], 409);
        }

        $cita->estado = $estado;
        $cita->save();

        return $this->json($response, ['data' => $cita->toArray()], 200);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');
        $cita = CitasModel::find($args['id'] ?? null);
        if ($cita === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }
        if ($cita->estado !== 'Cancelada') {
            return $this->json($response, ['error' => 'Solo se pueden eliminar citas canceladas.'], 409);
        }

        $cita->delete();

        return $this->json($response, ['message' => 'Cita eliminada exitosamente'], 200);
    }

    public function readOne(Request $request, Response $response, array $args): Response
    {
        $this->container->get('eloquent');

        $cita = $this->consultaCompleta()->where('citas.id', $args['id'])->first();
        if ($cita === null) {
            return $this->json($response, ['error' => 'Cita no encontrada.'], 404);
        }

        return $this->json($response, ['data' => $cita->toArray()], 200);
    }

    private function consultaCompleta(): Builder
    {
        return CitasModel::query()
            ->select([
                'citas.id',
                'citas.paciente_id',
                'pacientes.nombre_completo as paciente',
                'citas.medico_id',
                'medicos.nombre_completo as medico',
                'citas.fecha_hora',
                'citas.estado',
                'citas.motivo',
            ])
            ->join('pacientes', 'citas.paciente_id', '=', 'pacientes.id')
            ->join('medicos', 'citas.medico_id', '=', 'medicos.id');
    }

    private function hayConflicto(string $campo, mixed $id, mixed $fechaHora, ?int $excluirId = null): bool
    {
        $consulta = CitasModel::query()
            ->where($campo, $id)
            ->where('fecha_hora', $fechaHora)
            ->where('estado', 'Programada');

        if ($excluirId !== null) {
            $consulta->where('id', '<>', $excluirId);
        }

        return $consulta->exists();
    }


    // 1062 = violación de índice único (uq_cita_medico_horario)
    private function esDuplicado(QueryException $exception): bool
    {
        return (int) ($exception->errorInfo[1] ?? 0) === 1062;
    }

    private function mensajeDuplicado(QueryException $exception): string
    {
        return str_contains((string) ($exception->errorInfo[2] ?? ''), 'uq_cita_paciente_horario')
            ? 'El paciente ya tiene una cita programada en ese horario.'
            : 'El médico ya tiene una cita programada en ese horario.';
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
