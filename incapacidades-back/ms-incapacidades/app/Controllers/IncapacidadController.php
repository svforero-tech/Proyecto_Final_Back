<?php

namespace App\Controllers;

use App\Presentation\Repositories\IncapacidadRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class IncapacidadController
{
    private IncapacidadRepository $repository;

    public function __construct()
    {
        $this->repository = new IncapacidadRepository();
    }

    private function jsonResponse(Response $response, array $data, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }

    private function idInvalido(Response $response): Response
    {
        return $this->jsonResponse($response, [
            'ok' => false,
            'mensaje' => 'El ID de la incapacidad no es válido'
        ], 400);
    }

    private function respuestaResultado(Response $response, array $resultado, string $mensajeOk): Response
    {
        if (isset($resultado['error'])) {
            return $this->jsonResponse($response, [
                'ok' => false,
                'mensaje' => $resultado['error']
            ], $resultado['status']);
        }

        return $this->jsonResponse($response, [
            'ok' => true,
            'mensaje' => $mensajeOk,
            'data' => $resultado['data']
        ], $resultado['status']);
    }

    // Listar y buscar (empleado_id, fecha, estado, tipo)
    public function index(Request $request, Response $response): Response
    {
        $incapacidades = $this->repository->listar($request->getQueryParams());

        return $this->jsonResponse($response, [
            'ok' => true,
            'data' => $incapacidades
        ]);
    }

    // Consultar una incapacidad por ID
    public function show(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);

        if ($id <= 0) {
            return $this->idInvalido($response);
        }

        $incapacidad = $this->repository->buscarPorId($id);

        if (!$incapacidad) {
            return $this->jsonResponse($response, [
                'ok' => false,
                'mensaje' => 'Incapacidad no encontrada'
            ], 404);
        }

        return $this->jsonResponse($response, [
            'ok' => true,
            'data' => $incapacidad
        ]);
    }

    // Registrar una incapacidad
    public function store(Request $request, Response $response): Response
    {
        $datos = $request->getParsedBody() ?? [];

        $resultado = $this->repository->crear($datos);

        return $this->respuestaResultado($response, $resultado, 'Incapacidad registrada correctamente');
    }

    // Editar una incapacidad
    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);

        if ($id <= 0) {
            return $this->idInvalido($response);
        }

        $datos = $request->getParsedBody() ?? [];

        $resultado = $this->repository->editar($id, $datos);

        return $this->respuestaResultado($response, $resultado, 'Incapacidad actualizada correctamente');
    }

    // Cambiar el estado de una incapacidad
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);

        if ($id <= 0) {
            return $this->idInvalido($response);
        }

        $datos = $request->getParsedBody() ?? [];
        $estado = trim((string) ($datos['estado'] ?? ''));

        if ($estado === '') {
            return $this->jsonResponse($response, [
                'ok' => false,
                'mensaje' => 'Debes indicar el nuevo estado'
            ], 400);
        }

        $resultado = $this->repository->cambiarEstado($id, $estado);

        return $this->respuestaResultado($response, $resultado, 'Estado de la incapacidad actualizado correctamente');
    }

    // Finalizar una incapacidad
    public function finalizar(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);

        if ($id <= 0) {
            return $this->idInvalido($response);
        }

        $resultado = $this->repository->finalizar($id);

        return $this->respuestaResultado($response, $resultado, 'Incapacidad finalizada correctamente');
    }
}