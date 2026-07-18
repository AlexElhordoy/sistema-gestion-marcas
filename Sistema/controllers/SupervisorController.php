<?php
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    header("Location: ../index.php");
    exit();
}
// controllers/SupervisorController.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../models/Marca.php';

class SupervisorController {

    private $conn;
    private $idUsuario;
    private $nombreUsuario;
    private $apellidoUsuario;
    private $rolUsuario;

    // Inicializa el controlador y valida que haya un supervisor autenticado.
    public function __construct($conn) {
        $this->conn = $conn;

        // Seguridad: solo usuarios logueados
        if (!isset($_SESSION['usuario_id'])) {
            header("Location: index.php?controller=login&action=index");
            exit();
        }

        $this->idUsuario = $_SESSION['usuario_id'];
        $this->rolUsuario = $_SESSION['usuario_rol'] ?? '';
        $this->nombreUsuario = $_SESSION['usuario_nombre'] ?? 'Supervisor';
        $this->apellidoUsuario = $_SESSION['usuario_apellido'] ?? '';

        // Verificar rol
        if (strtolower($this->rolUsuario) !== 'supervisor') {
            echo "Acceso denegado";
            exit();
        }
    }

    // Normaliza los campos de fecha recibidos y arma versiones SQL seguras para el rango.
    private function procesarFiltroFechas(?string $fechaDesdeInput, ?string $fechaHastaInput): array {
        $fechaDesdeInput = is_string($fechaDesdeInput) ? trim($fechaDesdeInput) : '';
        $fechaHastaInput = is_string($fechaHastaInput) ? trim($fechaHastaInput) : '';

        $fechaError = '';
        $fechaDesdeSql = null;
        $fechaHastaSql = null;

        if ($fechaDesdeInput !== '') {
            $desde = DateTime::createFromFormat('Y-m-d', $fechaDesdeInput);
            if ($desde && $desde->format('Y-m-d') === $fechaDesdeInput) {
                $fechaDesdeSql = $desde->format('Y-m-d 00:00:00');
            } else {
                $fechaError = 'La fecha desde no tiene el formato valido (YYYY-MM-DD).';
            }
        }

        if ($fechaHastaInput !== '') {
            $hasta = DateTime::createFromFormat('Y-m-d', $fechaHastaInput);
            if ($hasta && $hasta->format('Y-m-d') === $fechaHastaInput) {
                $fechaHastaSql = $hasta->format('Y-m-d 23:59:59');
            } else {
                $fechaError = 'La fecha hasta no tiene el formato valido (YYYY-MM-DD).';
            }
        }

        if ($fechaError === '' && $fechaDesdeSql !== null && $fechaHastaSql !== null && $fechaDesdeSql > $fechaHastaSql) {
            $fechaError = 'La fecha inicial no puede ser posterior a la fecha final.';
        }

        return [
            'fechaDesde' => $fechaDesdeInput,
            'fechaHasta' => $fechaHastaInput,
            'fechaError' => $fechaError,
            'fechaDesdeSql' => $fechaDesdeSql,
            'fechaHastaSql' => $fechaHastaSql,
        ];
    }

    // Combina los filtros del formulario (checkboxes) para armar la consulta final a la vista.
    private function obtenerFiltrosSupervisor(): array {
        $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        $equipoSeleccionado = isset($_REQUEST['equipo']) && is_string($_REQUEST['equipo'])
            ? trim($_REQUEST['equipo'])
            : '';
        $aplicarEquipo = isset($_REQUEST['aplicar_equipo']) && $_REQUEST['aplicar_equipo'] === '1';
        if (!$aplicarEquipo && $metodo === 'POST' && $equipoSeleccionado !== '') {
            // Compatibilidad con formularios antiguos que solo enviaban el equipo por POST.
            $aplicarEquipo = true;
        }
        $equipoError = '';
        $aplicarEquipoValido = $aplicarEquipo && $equipoSeleccionado !== '';

        $aplicarFecha = isset($_REQUEST['aplicar_fecha']) && $_REQUEST['aplicar_fecha'] === '1';
        $fechaDesdeEntrada = isset($_REQUEST['fecha_desde']) && is_string($_REQUEST['fecha_desde'])
            ? $_REQUEST['fecha_desde']
            : '';
        $fechaHastaEntrada = isset($_REQUEST['fecha_hasta']) && is_string($_REQUEST['fecha_hasta'])
            ? $_REQUEST['fecha_hasta']
            : '';

        $filtroFechas = $this->procesarFiltroFechas($fechaDesdeEntrada, $fechaHastaEntrada);
        $fechaError = $aplicarFecha ? $filtroFechas['fechaError'] : '';

        if ($aplicarFecha && $fechaError === '' && $filtroFechas['fechaDesdeSql'] === null && $filtroFechas['fechaHastaSql'] === null) {
            $fechaError = 'Debe ingresar al menos una fecha para aplicar el filtro.';
        }

        if (!$aplicarFecha) {
            $fechaError = '';
        }

        $aplicarFechaValido = $aplicarFecha && $fechaError === '' && ($filtroFechas['fechaDesdeSql'] !== null || $filtroFechas['fechaHastaSql'] !== null);
        $fechaDesdeSql = $aplicarFechaValido ? $filtroFechas['fechaDesdeSql'] : null;
        $fechaHastaSql = $aplicarFechaValido ? $filtroFechas['fechaHastaSql'] : null;
        $equipoSql = $aplicarEquipoValido ? $equipoSeleccionado : null;
        $filtrosAplicados = $aplicarFechaValido || $aplicarEquipoValido;

        $marcasFiltradas = [];
        if ($fechaError === '' && $equipoError === '') {
            $marcasFiltradas = Marca::listarVistaSupervisor($this->conn, $fechaDesdeSql, $fechaHastaSql, $equipoSql);
        }

        return [
            'aplicarEquipo' => $aplicarEquipo,
            'aplicarFecha' => $aplicarFecha,
            'equipoSeleccionado' => $equipoSeleccionado,
            'equipoError' => $equipoError,
            'fechaDesde' => $filtroFechas['fechaDesde'],
            'fechaHasta' => $filtroFechas['fechaHasta'],
            'fechaError' => $fechaError,
            'marcasFiltradas' => $marcasFiltradas,
            'filtrosAplicados' => $filtrosAplicados,
        ];
    }

    // Cierra la sesion del usuario actual y redirige al login.
    public function cerrar() {
        session_destroy();
        header("Location: index.php?controller=login&action=index");
        exit();
    }



    
    // Renderiza el panel principal del supervisor con metricas y filtros aplicados.
    public function index() {
        // Listar todas las marcas
        $marcas = Marca::listarMarcas($this->conn);

        // Calcular horas trabajadas y tiempo en pausa por marca
        $horasTrabajadasArray = Marca::horasTrabajo($this->conn);
        $tiempoPausaArray = Marca::tiempoPausa($this->conn);

        $marcasHoras = [];
        foreach ($horasTrabajadasArray as $h) {
            if (!isset($h['ID_Marca'])) {
                continue;
            }
            $id = $h['ID_Marca'];
            $marcasHoras[$id]['DiferenciaHoras'] = $h['DiferenciaHoras'] ?? 0;
        }
        foreach ($tiempoPausaArray as $t) {
            if (!isset($t['ID_Marca'])) {
                continue;
            }
            $id = $t['ID_Marca'];
            $marcasHoras[$id]['Tiempo_Descanso'] = $t['Tiempo_Descanso'] ?? 0;
        }

        $nombreUsuario = $this->nombreUsuario;
        $apellidoUsuario = $this->apellidoUsuario;
        $success_msg = '';
        $error_msg = '';
        if (isset($_GET['msg'])) {
            if ($_GET['msg'] === 'ok') {
                $success_msg = 'Marca validada.';
            } else {
                $error_msg = 'No se pudo validar la marca.';
            }
        }

        $equiposDisponibles = Marca::listarEquiposConMarcas($this->conn);
        $filtros = $this->obtenerFiltrosSupervisor();
        $aplicarEquipo = $filtros['aplicarEquipo'];
        $aplicarFecha = $filtros['aplicarFecha'];
        $equipoSeleccionado = $filtros['equipoSeleccionado'];
        $equipoError = $filtros['equipoError'];
        $fechaDesde = $filtros['fechaDesde'];
        $fechaHasta = $filtros['fechaHasta'];
        $fechaError = $filtros['fechaError'];
        $marcasFiltradas = $filtros['marcasFiltradas'];
        $filtrosAplicados = $filtros['filtrosAplicados'];

        require __DIR__ . '/../views/supervisor_view.php';
    }

    // Procesa la validacion manual de una marca recibida por formulario.
    public function validarMarca() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=supervisor&action=index");
            exit();
        }

        $idMarca = isset($_POST['id_marca']) ? (int)$_POST['id_marca'] : 0;
        if ($idMarca <= 0) {
            header("Location: index.php?controller=supervisor&action=index&msg=fail");
            exit();
        }

        $ok = Marca::validarMarca($this->conn, $idMarca);
        $flag = $ok ? 'ok' : 'fail';
        header("Location: index.php?controller=supervisor&action=index&msg={$flag}");
        exit();
    }




}





