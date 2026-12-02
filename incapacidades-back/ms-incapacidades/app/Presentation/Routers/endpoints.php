<?php

use App\Controllers\IncapacidadController;
use App\Middleware\AuthMiddleware;
use Slim\App;

return function (App $app) {
    $controller = new IncapacidadController();
    $authMiddleware = new AuthMiddleware();

    // Listar y buscar incapacidades
    $app->get('/api/incapacidades', [$controller, 'index'])->add($authMiddleware);

    // Consultar una incapacidad por ID
    $app->get('/api/incapacidades/{id}', [$controller, 'show'])->add($authMiddleware);

    // Registrar una incapacidad
    $app->post('/api/incapacidades', [$controller, 'store'])->add($authMiddleware);

    // Editar una incapacidad
    $app->put('/api/incapacidades/{id}', [$controller, 'update'])->add($authMiddleware);

    // Cambiar el estado de una incapacidad
    $app->patch('/api/incapacidades/{id}/estado', [$controller, 'cambiarEstado'])->add($authMiddleware);

    // Finalizar una incapacidad
    $app->patch('/api/incapacidades/{id}/finalizar', [$controller, 'finalizar'])->add($authMiddleware);
};