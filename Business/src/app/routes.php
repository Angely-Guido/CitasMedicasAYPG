<?php
namespace App\controllers;

use Slim\Routing\RouteCollectorProxy;
use App\Middleware\RoleMiddleware;


$app->group('/api', function(RouteCollectorProxy $api) {
    $api->group('/auth', function(RouteCollectorProxy $endpoint) {
        $endpoint->post('/login', Auth::class . ':login');
        $endpoint->delete('/loggout/{id}', Auth::class . ':loggout');
        $endpoint->patch('/refresh-session/{id}', Auth::class . ':refreshSession');
    });
    
    $api->group('/medicos', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Medico::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Medico::class . ':filter');
        $endpoint->post('', Medico::class . ':create');
        $endpoint->put('/{id}', Medico::class . ':update');
        $endpoint->delete('/{id}', Medico::class . ':delete');
    })->add(new RoleMiddleware([RoleMiddleware::ADMIN]));

    $api->group('/pacientes', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Paciente::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Paciente::class . ':filter');
        $endpoint->post('', Paciente::class . ':create');
        $endpoint->put('/{id}', Paciente::class . ':update');
        $endpoint->delete('/{id}', Paciente::class . ':delete');
    })->add(new RoleMiddleware([RoleMiddleware::ADMIN]));

        $api->group('/administradores', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('[/{id}]', Administrador::class . ':read');
        $endpoint->get('/filter/{offset}/{limit}', Administrador::class . ':filter');
        $endpoint->post('', Administrador::class . ':create');
        $endpoint->put('/{id}', Administrador::class . ':update');
        $endpoint->delete('/{id}', Administrador::class . ':delete');
    })->add(new RoleMiddleware([RoleMiddleware::ADMIN]));

        $api->group('/usuarios', function(RouteCollectorProxy $endpoint) {
        $endpoint->patch('/password', Usuario::class . ':changePassword')
            ->add(new RoleMiddleware([RoleMiddleware::ADMIN, RoleMiddleware::MEDICO, RoleMiddleware::PACIENTE]));
        $endpoint->patch('/reset-password/{id}', Usuario::class . ':resetPassword')
            ->add(new RoleMiddleware([RoleMiddleware::ADMIN]));
    });

    $api->group('/citas', function(RouteCollectorProxy $endpoint) {
        $endpoint->get('/filter/{offset}/{limit}', Citas::class . ':filter')
            ->add(new RoleMiddleware([RoleMiddleware::ADMIN]));
        $endpoint->get('/mis-citas', Citas::class . ':misCitas')
            ->add(new RoleMiddleware([RoleMiddleware::MEDICO, RoleMiddleware::PACIENTE]));
        $endpoint->get('/paciente/{id}', Citas::class . ':readPaciente')
            ->add(new RoleMiddleware([RoleMiddleware::ADMIN, RoleMiddleware::PACIENTE]));
        $endpoint->get('/medico/{id}', Citas::class . ':readMedico')
            ->add(new RoleMiddleware([RoleMiddleware::ADMIN, RoleMiddleware::MEDICO]));
        $endpoint->post('', Citas::class . ':create')
            ->add(new RoleMiddleware([RoleMiddleware::ADMIN]));
        $endpoint->put('/{id}', Citas::class . ':update')
            ->add(new RoleMiddleware([RoleMiddleware::ADMIN]));
        $endpoint->patch('/cancel/{id}', Citas::class . ':cancel')
            ->add(new RoleMiddleware([RoleMiddleware::ADMIN, RoleMiddleware::PACIENTE]));
        $endpoint->patch('/estado/{id}', Citas::class . ':updateEstado')
            ->add(new RoleMiddleware([RoleMiddleware::ADMIN, RoleMiddleware::MEDICO]));
        $endpoint->delete('/{id}', Citas::class . ':delete')
            ->add(new RoleMiddleware([RoleMiddleware::ADMIN]));
    });
});
