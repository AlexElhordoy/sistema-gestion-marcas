<?php
require_once __DIR__ . '/../models/Marca.php';

class FuncionarioController {
    private $conn;
    private $usuarioId;
    private $nombre;
    private $apellido;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->verificarSesion();
        $this->cargarDatosUsuario();
    }

    private function verificarSesion() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['usuario_id'])) {
            header("Location: index.php?controller=login&action=index");
            exit();
        }

        if (strtolower($_SESSION['usuario_rol']) !== 'funcionario') {
            header("Location: index.php?controller=login&action=index");
            exit();
        }
    }

    private function cargarDatosUsuario() {
        $this->usuarioId = $_SESSION['usuario_id'];
        $this->nombre = $_SESSION['usuario_nombre'] ?? 'Funcionario';
        $this->apellido = $_SESSION['usuario_apellido'] ?? '';
    }

    public function index() {
        // Listar marcas del usuario
        $marcas = Marca::listarMarcasFuncionario($this->conn, $this->usuarioId);

        // Calcular horas trabajadas y tiempo de pausa
        $horasTrabajadasArray = Marca::horasTrabajo($this->conn, $this->usuarioId);
        $tiempoPausaArray = Marca::tiempoPausa($this->conn, $this->usuarioId);

        // Combinar datos por ID_Marca
        $marcasHoras = [];
        foreach ($horasTrabajadasArray as $h) {
            $marcasHoras[$h['ID_Marca']]['DiferenciaHoras'] = $h['DiferenciaHoras'];
        }
        foreach ($tiempoPausaArray as $t) {
            $id = $t['ID_Marca'];
            $marcasHoras[$id]['Tiempo_Descanso'] = $t['Tiempo_Descanso'] ?? 0;
        }

        $success_msg = $_SESSION['success_msg'] ?? '';
        $error_msg = $_SESSION['error_msg'] ?? '';
        unset($_SESSION['success_msg'], $_SESSION['error_msg']);

        $nombreUsuario = $this->nombre;
        $apellidoUsuario = $this->apellido;

        $marcaEditable = Marca::obtenerMarcaEditable($this->conn, $this->usuarioId);
        $puedeIniciarDescanso = false;
        $puedeFinalizarDescanso = false;

        if ($marcaEditable) {
            $puedeIniciarDescanso = empty($marcaEditable['FechayHoraDescansoEntrada']);
            $puedeFinalizarDescanso =
                !empty($marcaEditable['FechayHoraDescansoEntrada']) &&
                empty($marcaEditable['FechayHoraDescansoSalida']);
        }

        require __DIR__ . '/../views/funcionario_view.php';
    }

    public function cerrar() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $marcaEditable = Marca::obtenerMarcaEditable($this->conn, $this->usuarioId);
        $descansoActivo = $marcaEditable
            && !empty($marcaEditable['FechayHoraDescansoEntrada'])
            && empty($marcaEditable['FechayHoraDescansoSalida']);

        if ($descansoActivo) {
            $_SESSION['error_msg'] = "No puedes cerrar sesion con un descanso activo. Finaliza el descanso antes de salir.";
            header("Location: index.php?controller=funcionario&action=index");
            exit();
        }

        Marca::registrarSalida($this->conn, $this->usuarioId);
        session_destroy();
        header("Location: index.php?controller=login&action=index");
        exit();
    }

    // Registrar entrada automaticamente cuando un funcionario inicia sesion
    public function registrarEntrada() {
        Marca::registrarEntrada($this->conn, $this->usuarioId);
    }

    public function iniciarDescanso() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=funcionario&action=index");
            exit();
        }

        $exito = Marca::iniciarDescanso($this->conn, $this->usuarioId);
        if ($exito) {
            $_SESSION['success_msg'] = "Descanso iniciado.";
        } else {
            $_SESSION['error_msg'] = "No se pudo iniciar el descanso. Verifica si ya existe un descanso activo.";
        }

        header("Location: index.php?controller=funcionario&action=index");
        exit();
    }

    public function finalizarDescanso() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=funcionario&action=index");
            exit();
        }

        $exito = Marca::finalizarDescanso($this->conn, $this->usuarioId);
        if ($exito) {
            $_SESSION['success_msg'] = "Descanso finalizado.";
        } else {
            $_SESSION['error_msg'] = "No se pudo finalizar el descanso. Verifica si hay un descanso activo.";
        }

        header("Location: index.php?controller=funcionario&action=index");
        exit();
    }
}
?>




