<?php
$container->set('config', function() {
    return (object) [
        'api_data' => rtrim($_ENV['API_DATA'], '/'),
        'key' => $_ENV['KEY'],
        'timeout' => (float) ($_ENV['API_TIMEOUT'] ?? 5),
        'jwt_ttl' => (int) ($_ENV['JWT_TTL'] ?? 3600),
        // Clave distinta para el token de refresco: así no sirve como token de acceso.
        // Si falta KEY_REF (imagen sin reconstruir) se deriva una clave diferente de KEY.
        'key_ref' => $_ENV['KEY_REF'] ?? hash('sha256', $_ENV['KEY'] . '|refresh'),
        'jwt_ref_ttl' => (int) ($_ENV['JWT_REF_TTL'] ?? 604800)
    ];
});
$container->set(\App\Services\DataService::class, function($container) {
    return new \App\Services\DataService($container->get('config'));
});