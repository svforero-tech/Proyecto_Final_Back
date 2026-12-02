<?php

namespace App\Presentation\Repositories;

use App\Models\Seguimiento;
use DateTime;
use Illuminate\Database\Capsule\Manager as Capsule;

class SeguimientoRepository
{
    private array $estadosPermitidos = [
        'registrada',
        'en_revision',
        'aprobada',
        'rechazada',
        'finalizada'
    ];

    public function esFechaValida(string $fecha): bool
    {
        $dt = DateTime::createFromFormat('!Y-m-d', $fecha);

        return $dt !== false && $dt->format('Y-m-d') === $fecha;
    }

    /**
     * Valida que la incapacidad exista consultando la base de datos
     * de incapacidades (mismo patrón que se usa para validar la sesión
     * contra la base de datos de autenticación).
     */
    private function existeIncapacidad(int $incapacidadId): bool
    {
        $dbName = $_ENV['DB_INCAPACIDADES_DATABASE']
            ?? getenv('DB_INCAPACIDADES_DATABASE')
            ?: 'ms-incapacidades_db';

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
        ], 'incapacidades_check');

        return $capsule->getConnection('incapacidades_check')
            ->table('incapacidades')
            ->where('id', $incapacidadId)
            ->exists();
    }

    public function listar(array $filtros = [])
    {
        $query = Seguimiento::query();

        if (!empty($filtros['incapacidad_id'])) {
            $query->where('incapacidad_id', (int) $filtros['incapacidad_id']);
        }

        if (!empty($filtros['estado'])) {
            $query->where('estado', trim((string) $filtros['estado']));
        }

        return $query->orderBy('fecha', 'desc')->orderBy('id', 'desc')->get();
    }

    public function listarPorIncapacidad(int $incapacidadId)
    {
        return Seguimiento::where('incapacidad_id', $incapacidadId)
            ->orderBy('fecha', 'desc')
            ->orderBy('id', 'desc')
            ->get();
    }

    public function buscarPorId(int $id): ?Seguimiento
    {
        return Seguimiento::find($id);
    }

    public function crear(array $datos, ?string $usuarioResponsable): array
    {
        // Usuario responsable: se toma del token de la sesión activa.
        $usuarioResponsable = trim((string) $usuarioResponsable);

        if ($usuarioResponsable === '') {
            return [
                'error' => 'No fue posible identificar al usuario responsable',
                'status' => 401
            ];
        }

        $incapacidadId = (int) ($datos['incapacidad_id'] ?? 0);

        if ($incapacidadId <= 0) {
            return [
                'error' => 'El campo incapacidad_id es obligatorio y debe ser un entero positivo',
                'status' => 400
            ];
        }

        // No se permiten seguimientos vacíos.
        $comentario = trim((string) ($datos['comentario'] ?? ''));

        if ($comentario === '') {
            return [
                'error' => 'El comentario es obligatorio; no se permiten seguimientos vacíos',
                'status' => 400
            ];
        }

        $estado = trim((string) ($datos['estado'] ?? ''));

        if (!in_array($estado, $this->estadosPermitidos, true)) {
            return [
                'error' => 'El estado no es válido. Use: '
                    . implode(', ', $this->estadosPermitidos),
                'status' => 400
            ];
        }

        $fecha = trim((string) ($datos['fecha'] ?? ''));

        if ($fecha === '') {
            $fecha = date('Y-m-d');
        }

        if (!$this->esFechaValida($fecha)) {
            return [
                'error' => 'La fecha no es válida (use YYYY-MM-DD)',
                'status' => 400
            ];
        }

        // Validar existencia de la incapacidad.
        try {
            if (!$this->existeIncapacidad($incapacidadId)) {
                return [
                    'error' => 'La incapacidad indicada no existe',
                    'status' => 404
                ];
            }
        } catch (\Throwable $e) {
            return [
                'error' => 'No fue posible validar la incapacidad',
                'status' => 503
            ];
        }

        $seguimiento = Seguimiento::create([
            'incapacidad_id'      => $incapacidadId,
            'fecha'               => $fecha,
            'comentario'          => $comentario,
            'estado'              => $estado,
            'usuario_responsable' => $usuarioResponsable,
        ]);

        return [
            'data' => $seguimiento,
            'status' => 201
        ];
    }
}