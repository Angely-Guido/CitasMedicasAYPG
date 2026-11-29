<?php
namespace App\controllers;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

use Slim\Routing\RouteCollectorProxy;

$app->get('/', function (Request $request, Response $response, array $args) {
    
    $response->getBody()->write("Hola Slim");
    return $response;
});
$app->get('/hello/{name}', function (Request $request, Response $response, array $args) {
    $name = $args['name'];
    $response->getBody()->write("Hello, $name");
    return $response;
});

$app->group('/api', function(RouteCollectorProxy $api) {
    $api->group('/auth', function(RouteCollectorProxy $endpoint) {
        $endpoint->post('/credentials', Auth::class . ':credentials');  
        $endpoint->put('/tkref/{id}', Auth::class . ':updateTokenRef');
        $endpoint->post('/verify_token/{id}', Auth::class . ':verifyToken');
    });
   
    $api->group('/medicos', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Medico::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Medico::class . ':filter');
        $endpoint->post('', Medico::class . ':create');
        $endpoint->put('/{id}', Medico::class . ':update');
        $endpoint->delete('/{id}', Medico::class . ':delete');
    });
    $api->group('/pacientes', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Paciente::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Paciente::class . ':filter');
        $endpoint->post('', Paciente::class . ':create');
        $endpoint->put('/{id}', Paciente::class . ':update');
        $endpoint->delete('/{id}', Paciente::class . ':delete');
    });
    $api->group('/citas', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/filter/{offset}/{limit}', Citas::class . ':filter');
        $endpoint->get('/{id:[0-9]+}', Citas::class . ':readOne');
        $endpoint->get('/paciente/{id}', Citas::class . ':readPaciente');
        $endpoint->get('/medico/{id}', Citas::class . ':readMedico');
        $endpoint->post('', Citas::class . ':create');
        $endpoint->put('/{id}', Citas::class . ':update'); //modificar cita: fecha/hora, doctor, paciente
        $endpoint->patch('/cancel/{id}', Citas::class . ':cancel'); //cancelar cita
        $endpoint->patch('/estado/{id}', Citas::class . ':updateEstado'); //actualizar estado de la cita
        $endpoint->delete('/{id}', Citas::class . ':delete');
    });

    $api->group('/administradores', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Administrador::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Administrador::class . ':filter');
        $endpoint->post('', Administrador::class . ':create');
        $endpoint->put('/{id}', Administrador::class . ':update');
        $endpoint->delete('/{id}', Administrador::class . ':delete');
    });

    $api->group('/usuarios', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/{id}/perfil', Usuario::class . ':perfil');
        $endpoint->patch('/{id}/password', Usuario::class . ':cambiarPassword');
        $endpoint->patch('/{id}/reset-password', Usuario::class . ':resetearPassword');
    });
});
