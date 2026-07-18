<?php
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("Location: ../index.php");
    exit();
}

class AuditoriaController
{
    /**
     * @var mysqli
     */
    private $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['usuario_id'])) {
            header("Location: index.php?controller=login&action=index");
            exit();
        }

        $rol = strtolower($_SESSION['usuario_rol'] ?? '');
        if ($rol !== 'administrador') {
            echo "Acceso denegado";
            exit();
        }
    }

    public function index(): void
    {
        $auditoria = [];
        $columnas = [
            ['key' => 'ID_Auditoria', 'label' => 'ID'],
            ['key' => 'Fecha_Hora', 'label' => 'Fecha y hora'],
            ['key' => 'ID_Usuario', 'label' => 'ID usuario'],
            ['key' => 'Usuario', 'label' => 'Usuario'],
            ['key' => 'Accion', 'label' => 'Tipo registro'],
            ['key' => 'Tabla_Afectada', 'label' => 'Tabla afectada'],
            ['key' => 'Descripcion', 'label' => 'Descripcion'],
        ];
        $error_msg = '';
        $accionesDisponibles = ['INSERT', 'UPDATE', 'DELETE'];
        $filtros = [
            'accion' => strtoupper(trim($_GET['accion'] ?? '')),
            'usuario' => trim($_GET['usuario'] ?? ''),
            'texto' => trim($_GET['texto'] ?? ''),
            'fecha_desde' => trim($_GET['fecha_desde'] ?? ''),
            'fecha_hasta' => trim($_GET['fecha_hasta'] ?? ''),
        ];
        $consultaBase = "
            SELECT 
                a.ID_Auditoria,
                a.ID_Usuario,
                CONCAT(COALESCE(p.Nombre, ''), ' ', COALESCE(p.Apellido, '')) AS Usuario,
                a.Accion,
                a.Tabla_Afectada,
                a.Fecha_Hora,
                a.Descripcion
            FROM auditoria a
            LEFT JOIN usuario u ON a.ID_Usuario = u.ID_Usuario
            LEFT JOIN persona p ON u.Cedula = p.Cedula
            WHERE 1 = 1
        ";

        $condiciones = [];
        $tipos = '';
        $valores = [];

        if ($filtros['accion'] !== '' && in_array($filtros['accion'], $accionesDisponibles, true)) {
            $condiciones[] = 'a.Accion = ?';
            $tipos .= 's';
            $valores[] = $filtros['accion'];
        } else {
            $filtros['accion'] = '';
        }

        if ($filtros['usuario'] !== '') {
            if (ctype_digit($filtros['usuario'])) {
                $condiciones[] = 'a.ID_Usuario = ?';
                $tipos .= 'i';
                $valores[] = (int) $filtros['usuario'];
            } else {
                $condiciones[] = "(p.Nombre LIKE ? OR p.Apellido LIKE ? OR CONCAT(p.Nombre, ' ', p.Apellido) LIKE ?)";
                $likeUsuario = '%' . $filtros['usuario'] . '%';
                $tipos .= 'sss';
                $valores[] = $likeUsuario;
                $valores[] = $likeUsuario;
                $valores[] = $likeUsuario;
            }
        }

        if ($filtros['texto'] !== '') {
            $condiciones[] = "(a.Descripcion LIKE ? OR a.Tabla_Afectada LIKE ?)";
            $likeTexto = '%' . $filtros['texto'] . '%';
            $tipos .= 'ss';
            $valores[] = $likeTexto;
            $valores[] = $likeTexto;
        }

        if ($filtros['fecha_desde'] !== '') {
            $desde = DateTime::createFromFormat('Y-m-d', $filtros['fecha_desde']);
            if ($desde !== false) {
                $condiciones[] = 'a.Fecha_Hora >= ?';
                $tipos .= 's';
                $valores[] = $desde->format('Y-m-d 00:00:00');
            } else {
                $filtros['fecha_desde'] = '';
            }
        }

        if ($filtros['fecha_hasta'] !== '') {
            $hasta = DateTime::createFromFormat('Y-m-d', $filtros['fecha_hasta']);
            if ($hasta !== false) {
                $condiciones[] = 'a.Fecha_Hora <= ?';
                $tipos .= 's';
                $valores[] = $hasta->format('Y-m-d 23:59:59');
            } else {
                $filtros['fecha_hasta'] = '';
            }
        }

        $consultaSql = $consultaBase;
        if (!empty($condiciones)) {
            $consultaSql .= ' AND ' . implode(' AND ', $condiciones);
        }
        $consultaSql .= ' ORDER BY a.Fecha_Hora DESC LIMIT 500';

        try {
            $stmt = $this->conn->prepare($consultaSql);
            if (! $stmt) {
                throw new RuntimeException('No se pudo preparar la consulta de auditoria.');
            }

            if (!empty($valores)) {
                $refs = [];
                foreach ($valores as $idx => $valor) {
                    $refs[$idx] = &$valores[$idx];
                }
                $stmt->bind_param($tipos, ...$refs);
            }

            if ($stmt->execute()) {
                $resultado = $stmt->get_result();
                if ($resultado) {
                    while ($fila = $resultado->fetch_assoc()) {
                        $auditoria[] = [
                            'ID_Auditoria' => $fila['ID_Auditoria'],
                            'Fecha_Hora' => $fila['Fecha_Hora'],
                            'ID_Usuario' => $fila['ID_Usuario'] ?? 'N/A',
                            'Usuario' => trim((string) ($fila['Usuario'] ?? '')) !== '' ? trim((string) $fila['Usuario']) : 'Sin datos',
                            'Accion' => ucfirst(strtolower((string) ($fila['Accion'] ?? 'Otro'))),
                            'Tabla_Afectada' => $fila['Tabla_Afectada'] ?? '',
                            'Descripcion' => $fila['Descripcion'] ?? '',
                        ];
                    }
                    $resultado->free();
                }
            }

            $stmt->close();
        } catch (mysqli_sql_exception | RuntimeException $e) {
            $error_msg = "No se pudo cargar la auditoria: " . $e->getMessage();
        }

        $totalRegistros = count($auditoria);
        $nombreUsuario = $_SESSION['usuario_nombre'] ?? '';
        $apellidoUsuario = $_SESSION['usuario_apellido'] ?? '';

        require __DIR__ . '/../views/auditoria_view.php';
    }
}
