<?php
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("Location: ../index.php");
    exit();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../models/Marca.php';

class MisMarcasController {

    private $conn;
    private $idUsuario;
    private $rolUsuario;
    private $nombreUsuario;
    private $apellidoUsuario;

    public function __construct($conn) {
        $this->conn = $conn;

        if (!isset($_SESSION['usuario_id'])) {
            header("Location: index.php?controller=login&action=index");
            exit();
        }

        $this->idUsuario = $_SESSION['usuario_id'];
        $this->rolUsuario = $_SESSION['usuario_rol'] ?? 'Funcionario';
        $this->nombreUsuario = $_SESSION['usuario_nombre'] ?? '';
        $this->apellidoUsuario = $_SESSION['usuario_apellido'] ?? '';
    }

    private function normalizarFecha($valor) {
        $valor = trim((string)$valor);
        if ($valor === '') {
            return null;
        }
        $timestamp = strtotime($valor);
        if ($timestamp === false) {
            return null;
        }
        return date("Y-m-d H:i:s", $timestamp);
    }

    public function cerrar() {
        session_destroy();
        header("Location: index.php?controller=login&action=index");
        exit();
    }

    public function listar() {
        $success_msg = '';
        $error_msg = '';
        $marcaEditar = null;

        $esAdmin = strtolower($this->rolUsuario) === 'administrador';

        if ($esAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['guardar_edicion'])) {
                $idMarca = (int)($_POST['id_marca'] ?? 0);
                $entrada = $this->normalizarFecha($_POST['entrada'] ?? '');
                $salida = $this->normalizarFecha($_POST['salida'] ?? '');
                $descEntrada = $this->normalizarFecha($_POST['descanso_entrada'] ?? '');
                $descSalida = $this->normalizarFecha($_POST['descanso_salida'] ?? '');
                $motivo = trim($_POST['motivo'] ?? '');
                if ($motivo === '') {
                    $motivo = null;
                }
                $validacion = isset($_POST['validacion']) ? (int)$_POST['validacion'] : 0;
                $validacion = $validacion === 1 ? 1 : 0;

                if ($idMarca <= 0) {
                    $error_msg = "ID de marca Inválido.";
                } elseif ($entrada === null) {
                    $error_msg = "La fecha de entrada no es válida.";
                } elseif ($salida !== null && strtotime($salida) < strtotime($entrada)) {
                    $error_msg = "La salida no puede ser anterior a la entrada.";
                } elseif ($descSalida !== null && $descEntrada === null) {
                    $error_msg = "Para registrar la salida del descanso primero debes indicar su inicio.";
                } elseif ($descEntrada !== null && strtotime($descEntrada) < strtotime($entrada)) {
                    $error_msg = "El descanso debe ser luego de la entrada.";
                } elseif ($salida !== null && $descEntrada !== null && strtotime($descEntrada) > strtotime($salida)) {
                    $error_msg = "El descanso no puede iniciar después de la salida.";
                } elseif ($descSalida !== null && $descEntrada !== null && strtotime($descSalida) < strtotime($descEntrada)) {
                    $error_msg = "La salida del descanso no puede ser antes de su inicio.";
                } elseif ($salida !== null && $descSalida !== null && strtotime($descSalida) > strtotime($salida)) {
                    $error_msg = "La salida del descanso debe ocurrir antes de la salida.";
                } else {
                    $ok = Marca::actualizarMarca(
                        $this->conn,
                        $idMarca,
                        $entrada,
                        $salida,
                        $descEntrada,
                        $descSalida,
                        $motivo,
                        $validacion
                    );
                    if ($ok) {
                        $success_msg = "Marca actualizada correctamente.";
                    } else {
                        $error_msg = "No se pudo actualizar la marca.";
                    }
                }

                if ($error_msg !== '') {
                    $marcaEditar = Marca::obtenerPorId($this->conn, $idMarca);
                }
            } elseif (isset($_POST['editar_id'])) {
                $idEditar = (int)$_POST['editar_id'];
                if ($idEditar > 0) {
                    $marcaEditar = Marca::obtenerPorId($this->conn, $idEditar);
                    if (!$marcaEditar) {
                        $error_msg = "No se encontró la marca solicitada.";
                    }
                }
            }
        }

        if ($esAdmin) {
            $todasMarcas = Marca::listarMarcas($this->conn);
            $marcasNoValidadas = array_filter($todasMarcas, fn($m) => $m['Validacion'] == 0);
            $marcasValidadas = array_filter($todasMarcas, fn($m) => $m['Validacion'] == 1);
        } else {
            $marcasNoValidadas = Marca::listarMarcasFuncionario($this->conn, $this->idUsuario);
            $marcasValidadas = [];
        }

        $buscar_id = $_POST['buscar_id'] ?? '';
        $nombreUsuario = $this->nombreUsuario;
        $apellidoUsuario = $this->apellidoUsuario;
        $esAdministrador = $esAdmin;

        require __DIR__ . '/../views/admin_marca_view.php';
    }
}
