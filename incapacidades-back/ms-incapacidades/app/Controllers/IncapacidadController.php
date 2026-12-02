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

    private function jsonResponse(
        Response $response,
        array $data,
        int $status = 200
    ): Response {
        $response->getBody()->write(
            json_encode($data, JSON_UNESCAPED_UNICODE)
        );

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($status);
    }

    /**
     * Comprueba que el empleado exista consultando
     * el microservicio de empleados.
     */
    private function verificarEmpleado(
        int $empleadoId,
        string $token
    ): array {
        $urlBase = $_ENV['MS_EMPLEADOS_URL']
            ?? getenv('MS_EMPLEADOS_URL')
            ?: 'http://localhost:8002';

        $url = rtrim($urlBase, '/') .
            '/api/empleados/' . $empleadoId;

        $opciones = [
            'http' => [
                'method' => 'GET',
                'header' => [
                    'Authorization: ' . $token,
                    'Accept: application/json'
                ],
                'timeout' => 5,
                'ignore_errors' => true
            ]
        ];

        $contexto = stream_context_create($opciones);

        $respuesta = @file_get_contents($url, false, $contexto);

        if ($respuesta === false) {
            return [
                'error' => 'No fue posible comunicarse con el microservicio de empleados',
                'status' => 503
            ];
        }

        $codigoHttp = 0;

        if (isset($http_response_header[0])) {
            preg_match(
                '/\s(\d{3})\s/',
                $http_response_header[0],
                $coincidencias
            );

            $codigoHttp = (int) ($coincidencias[1] ?? 0);
        }

        $datos = json_decode($respuesta, true);

        if ($codigoHttp === 200 && ($datos['ok'] ?? false)) {
            return [
                'ok' => true
            ];
        }

        if ($codigoHttp === 404) {
            return [
                'error' => 'El empleado indicado no existe',
                'status' => 400
            ];
        }

        if ($codigoHttp === 401 || $codigoHttp === 403) {
            return [
                'error' => 'No fue posible validar la sesión en el microservicio de empleados',
                'status' => $codigoHttp
            ];
        }

        return [
            'error' => 'No se pudo validar el empleado. Intenta nuevamente',
            'status' => 503
        ];
    }

    // Listar y buscar incapacidades
    public function index(Request $request, Response $response): Response
    {
        $filtros = $request->getQueryParams();

        $incapacidades = $this->repository->listar($filtros);

        return $this->jsonResponse($response, [
            'ok' => true,
            'data' => $incapacidades
        ]);
    }

    // Consultar una incapacidad por su ID
    public function show(
        Request $request,
        Response $response,
        array $args
    ): Response {
        $id = (int) ($args['id'] ?? 0);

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

        $empleadoId = (int) ($datos['empleado_id'] ?? 0);

        if ($empleadoId <= 0) {
            return $this->jsonResponse($response, [
                'ok' => false,
                'mensaje' => 'Debes indicar un empleado válido'
            ], 400);
        }

        // Se conserva el token recibido en la solicitud.
        $token = $request->getHeaderLine('Authorization');

        $validacion = $this->verificarEmpleado(
            $empleadoId,
            $token
        );

        if (isset($validacion['error'])) {
            return $this->jsonResponse($response, [
                'ok' => false,
                'mensaje' => $validacion['error']
            ], $validacion['status']);
        }

        // Si el empleado existe, se registra la incapacidad.
        $resultado = $this->repository->crear($datos);

        if (isset($resultado['error'])) {
            return $this->jsonResponse($response, [
                'ok' => false,
                'mensaje' => $resultado['error']
            ], $resultado['status']);
        }

        return $this->jsonResponse($response, [
            'ok' => true,
            'mensaje' => 'Incapacidad registrada correctamente',
            'data' => $resultado['data']
        ], $resultado['status']);
    }

    // Editar una incapacidad
    public function update(
        Request $request,
        Response $response,
        array $args
    ): Response {
        $id = (int) ($args['id'] ?? 0);

        $datos = $request->getParsedBody() ?? [];

        $resultado = $this->repository->editar($id, $datos);

        if (isset($resultado['error'])) {
            return $this->jsonResponse($response, [
                'ok' => false,
                'mensaje' => $resultado['error']
            ], $resultado['status']);
        }

        return $this->jsonResponse($response, [
            'ok' => true,
            'mensaje' => 'Incapacidad actualizada correctamente',
            'data' => $resultado['data']
        ]);
    }

    // Cambiar el estado de una incapacidad
    public function cambiarEstado(
        Request $request,
        Response $response,
        array $args
    ): Response {
        $id = (int) ($args['id'] ?? 0);

        $datos = $request->getParsedBody() ?? [];

        $estado = trim((string) ($datos['estado'] ?? ''));

        $resultado = $this->repository->cambiarEstado($id, $estado);

        if (isset($resultado['error'])) {
            return $this->jsonResponse($response, [
                'ok' => false,
                'mensaje' => $resultado['error']
            ], $resultado['status']);
        }

        return $this->jsonResponse($response, [
            'ok' => true,
            'mensaje' => 'Estado de la incapacidad actualizado correctamente',
            'data' => $resultado['data']
        ]);
    }
}

