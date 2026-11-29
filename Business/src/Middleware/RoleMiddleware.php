<?php
namespace App\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response as SlimResponse;

class RoleMiddleware implements MiddlewareInterface {
    public const ADMIN = 1;
    public const MEDICO = 2;
    public const PACIENTE = 3;

    public function __construct(private array $rolesPermitidos) {}

    public function process(Request $request, Handler $handler): Response {
        $token = $request->getAttribute('token');
        $rolId = is_array($token) ? (int) ($token['rol_id'] ?? 0) : 0;

        if (!in_array($rolId, $this->rolesPermitidos, true)) {
            $response = new SlimResponse();
            $response->getBody()->write(json_encode(
                ['error' => 'No tiene permiso para realizar esta operación.'],
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ));
            return $response
                ->withHeader('Content-Type', 'application/json; charset=utf-8')
                ->withStatus(403);
        }
        return $handler->handle($request);
    }
}