<?php

namespace App\Presentation\Repositories;

use App\Models\Incapacidad;
use DateTime;
use Illuminate\Database\Capsule\Manager as Capsule;

class IncapacidadRepository
{
    private array $estadosPermitidos = [
        'registrada',
        'en_revision',
        'aprobada',
        'rechazada',
        'finalizada'
    ];

    private array $tiposPermitidos = [
        'enfermedad_general',
        'accidente_laboral',
        'licencia_medica',
        'incapacidad_temporal'
    ];

    public function esFechaValida(string $fecha): bool
    {
        $dt = DateTime::createFromFormat('!Y-m-d', $fecha);

        return $dt !== false && $dt->format('Y-m-d') === $fecha;
    }

    private function calcularDias(string $fechaInicio, string $fechaFin): int
    {
        $inicio = new DateTime($fechaInicio);
        $fin = new DateTime($fechaFin);

        return (int) $inicio->diff($fin)->days + 1;
    }

    /**
     * Valida que el empleado exista consultando la base de datos de
     * empleados (mismo patrón que la validación de sesión contra
     * la base de datos de autenticación). No hay llamadas HTTP entre
     * microservicios.
     */
    public function existeEmpleado(int $empleadoId): bool
    {
        $dbName = $_ENV['DB_EMPLEADOS_DATABASE']
            ?? getenv('DB_EMPLEADOS_DATABASE')
            ?: 'ms-empleados_db';

        $capsule = Capsule::instance();

        $capsule->addConnection([
            'driver'    => 'mysql',
            'host'      => $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1',
            'port'      => $_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '3306',
            'database'  => $dbName,
            'username'  => $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'root',
            'password'  => $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: '',
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix'    => '',
        ], 'empleados_check');

        return $capsule->getConnection('empleados_check')
            ->table('empleados')
            ->where('id', $empleadoId)
            ->exists();
    }

    /**
     * Devuelve null si el empleado existe o el error a responder.
     */
    private function validarEmpleado(int $empleadoId): ?array
    {
        try {
            if (!$this->existeEmpleado($empleadoId)) {
                return [
                    'error' => 'El empleado indicado no existe',
                    'status' => 400
                ];
            }
        } catch (\Throwable $e) {
            return [
                'error' => 'No fue posible validar el empleado',
                'status' => 503
            ];
        }

        return null;
    }

    /**
     * Una incapacidad es duplicada si el mismo empleado ya tiene otra
     * cuyo rango de fechas se cruza (o es igual) con el nuevo rango.
     */
    private function existeDuplicada(
        int $empleadoId,
        string $fechaInicio,
        string $fechaFin,
        ?int $excluirId = null
    ): bool {
        $query = Incapacidad::where('empleado_id', $empleadoId)
            ->where('fecha_inicio', '<=', $fechaFin)
            ->where('fecha_fin', '>=', $fechaInicio);

        if ($excluirId !== null) {
            $query->where('id', '!=', $excluirId);
        }

        return $query->exists();
    }

    public function listar(array $filtros = [])
    {
        $query = Incapacidad::query();

        if (!empty($filtros['empleado_id'])) {
            $query->where('empleado_id', (int) $filtros['empleado_id']);
        }

        if (!empty($filtros['estado'])) {
            $query->where('estado', trim((string) $filtros['estado']));
        }

        if (!empty($filtros['tipo'])) {
            $query->where('tipo', trim((string) $filtros['tipo']));
        }

        // Buscar por fecha: incapacidades vigentes en esa fecha.
        if (!empty($filtros['fecha'])) {
            $fecha = trim((string) $filtros['fecha']);

            if ($this->esFechaValida($fecha)) {
                $query->where('fecha_inicio', '<=', $fecha)
                    ->where('fecha_fin', '>=', $fecha);
            }
        }

        return $query->orderBy('id', 'desc')->get();
    }

    public function buscarPorId(int $id): ?Incapacidad
    {
        return Incapacidad::find($id);
    }

    public function crear(array $datos): array
    {
        $obligatorios = [
            'empleado_id',
            'fecha_inicio',
            'fecha_fin',
            'tipo',
            'diagnostico_general',
            'entidad_medica'
        ];

        foreach ($obligatorios as $campo) {
            if (!isset($datos[$campo]) || trim((string) $datos[$campo]) === '') {
                return [
                    'error' => "El campo {$campo} es obligatorio",
                    'status' => 400
                ];
            }
        }

        $empleadoId = (int) $datos['empleado_id'];

        if ($empleadoId <= 0) {
            return [
                'error' => 'El empleado_id debe ser un entero positivo',
                'status' => 400
            ];
        }

        $fechaInicio = trim((string) $datos['fecha_inicio']);
        $fechaFin = trim((string) $datos['fecha_fin']);

        if (!$this->esFechaValida($fechaInicio) || !$this->esFechaValida($fechaFin)) {
            return [
                'error' => 'Las fechas deben tener formato YYYY-MM-DD válido',
                'status' => 400
            ];
        }

        if ($fechaFin < $fechaInicio) {
            return [
                'error' => 'La fecha_fin no puede ser anterior a fecha_inicio',
                'status' => 400
            ];
        }

        $tipo = trim((string) $datos['tipo']);

        if (!in_array($tipo, $this->tiposPermitidos, true)) {
            return [
                'error' => 'El tipo de incapacidad no es válido. Use: '
                    . implode(', ', $this->tiposPermitidos),
                'status' => 400
            ];
        }

        $estado = trim((string) ($datos['estado'] ?? 'registrada'));

        if (!in_array($estado, $this->estadosPermitidos, true)) {
            return [
                'error' => 'El estado de la incapacidad no es válido',
                'status' => 400
            ];
        }

        $errorEmpleado = $this->validarEmpleado($empleadoId);

        if ($errorEmpleado !== null) {
            return $errorEmpleado;
        }

        if ($this->existeDuplicada($empleadoId, $fechaInicio, $fechaFin)) {
            return [
                'error' => 'El empleado ya tiene una incapacidad que se cruza con ese rango de fechas',
                'status' => 409
            ];
        }

        $incapacidad = Incapacidad::create([
            'empleado_id'         => $empleadoId,
            'fecha_inicio'        => $fechaInicio,
            'fecha_fin'           => $fechaFin,
            'tipo'                => $tipo,
            'diagnostico_general' => trim((string) $datos['diagnostico_general']),
            'entidad_medica'      => trim((string) $datos['entidad_medica']),
            'observaciones'       => isset($datos['observaciones'])
                ? trim((string) $datos['observaciones'])
                : null,
            'dias_incapacidad'    => $this->calcularDias($fechaInicio, $fechaFin),
            'estado'              => $estado
        ]);

        return [
            'data' => $incapacidad,
            'status' => 201
        ];
    }

    public function editar(int $id, array $datos): array
    {
        $incapacidad = Incapacidad::find($id);

        if (!$incapacidad) {
            return [
                'error' => 'Incapacidad no encontrada',
                'status' => 404
            ];
        }

        $empleadoId = array_key_exists('empleado_id', $datos)
            ? (int) $datos['empleado_id']
            : (int) $incapacidad->empleado_id;

        if ($empleadoId <= 0) {
            return [
                'error' => 'El empleado_id debe ser un entero positivo',
                'status' => 400
            ];
        }

        $fechaInicio = array_key_exists('fecha_inicio', $datos)
            ? trim((string) $datos['fecha_inicio'])
            : (string) $incapacidad->fecha_inicio;

        $fechaFin = array_key_exists('fecha_fin', $datos)
            ? trim((string) $datos['fecha_fin'])
            : (string) $incapacidad->fecha_fin;

        // El modelo puede devolver la fecha con hora; se deja solo Y-m-d.
        $fechaInicio = substr($fechaInicio, 0, 10);
        $fechaFin = substr($fechaFin, 0, 10);

        if (!$this->esFechaValida($fechaInicio) || !$this->esFechaValida($fechaFin)) {
            return [
                'error' => 'Las fechas deben tener formato YYYY-MM-DD válido',
                'status' => 400
            ];
        }

        if ($fechaFin < $fechaInicio) {
            return [
                'error' => 'La fecha_fin no puede ser anterior a fecha_inicio',
                'status' => 400
            ];
        }

        $tipo = array_key_exists('tipo', $datos)
            ? trim((string) $datos['tipo'])
            : (string) $incapacidad->tipo;

        if (!in_array($tipo, $this->tiposPermitidos, true)) {
            return [
                'error' => 'El tipo de incapacidad no es válido',
                'status' => 400
            ];
        }

        $diagnostico = array_key_exists('diagnostico_general', $datos)
            ? trim((string) $datos['diagnostico_general'])
            : (string) $incapacidad->diagnostico_general;

        $entidadMedica = array_key_exists('entidad_medica', $datos)
            ? trim((string) $datos['entidad_medica'])
            : (string) $incapacidad->entidad_medica;

        if ($diagnostico === '' || $entidadMedica === '') {
            return [
                'error' => 'El diagnóstico y la entidad médica son obligatorios',
                'status' => 400
            ];
        }

        $estado = array_key_exists('estado', $datos)
            ? trim((string) $datos['estado'])
            : (string) $incapacidad->estado;

        if (!in_array($estado, $this->estadosPermitidos, true)) {
            return [
                'error' => 'El estado de la incapacidad no es válido',
                'status' => 400
            ];
        }

        // Solo se consulta el empleado si cambió.
        if ($empleadoId !== (int) $incapacidad->empleado_id) {
            $errorEmpleado = $this->validarEmpleado($empleadoId);

            if ($errorEmpleado !== null) {
                return $errorEmpleado;
            }
        }

        if ($this->existeDuplicada($empleadoId, $fechaInicio, $fechaFin, $id)) {
            return [
                'error' => 'El empleado ya tiene otra incapacidad que se cruza con ese rango de fechas',
                'status' => 409
            ];
        }

        $incapacidad->empleado_id = $empleadoId;
        $incapacidad->fecha_inicio = $fechaInicio;
        $incapacidad->fecha_fin = $fechaFin;
        $incapacidad->tipo = $tipo;
        $incapacidad->diagnostico_general = $diagnostico;
        $incapacidad->entidad_medica = $entidadMedica;
        $incapacidad->estado = $estado;

        if (array_key_exists('observaciones', $datos)) {
            $incapacidad->observaciones = $datos['observaciones'] !== null
                ? trim((string) $datos['observaciones'])
                : null;
        }

        // Cálculo automático de la cantidad total de días.
        $incapacidad->dias_incapacidad = $this->calcularDias($fechaInicio, $fechaFin);

        $incapacidad->save();

        return [
            'data' => $incapacidad,
            'status' => 200
        ];
    }

    public function cambiarEstado(int $id, string $estado): array
    {
        $incapacidad = Incapacidad::find($id);

        if (!$incapacidad) {
            return [
                'error' => 'Incapacidad no encontrada',
                'status' => 404
            ];
        }

        $estado = trim($estado);

        if (!in_array($estado, $this->estadosPermitidos, true)) {
            return [
                'error' => 'El estado de la incapacidad no es válido. Use: '
                    . implode(', ', $this->estadosPermitidos),
                'status' => 400
            ];
        }

        $incapacidad->estado = $estado;
        $incapacidad->save();

        return [
            'data' => $incapacidad,
            'status' => 200
        ];
    }

    public function finalizar(int $id): array
    {
        $incapacidad = Incapacidad::find($id);

        if (!$incapacidad) {
            return [
                'error' => 'Incapacidad no encontrada',
                'status' => 404
            ];
        }

        if ($incapacidad->estado === 'finalizada') {
            return [
                'error' => 'La incapacidad ya se encuentra finalizada',
                'status' => 409
            ];
        }

        $incapacidad->estado = 'finalizada';
        $incapacidad->save();

        return [
            'data' => $incapacidad,
            'status' => 200
        ];
    }
}