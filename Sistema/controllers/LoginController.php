<?php
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    header("Location: ../index.php");
    exit();
}

class LoginController {
    public function index() {
        require_once "models/Usuario.php";
        global $conn;

        $error = "";
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $cedula = trim($_POST['ci'] ?? '');
            $clave = trim($_POST['psw'] ?? '');

            if ($cedula === '' || $clave === '') {
                $error = "Debe ingresar documento y contraseña.";
            } else {
                $usuario = Usuario::verificarCredenciales($conn, $cedula, $clave);
if ($usuario) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['usuario_id'] = $usuario['ID_Usuario'];
    $_SESSION['usuario_rol'] = $usuario['Rol'];
    $_SESSION['usuario_nombre'] = $usuario['Nombre'];
    $_SESSION['usuario_apellido'] = $usuario['Apellido'];
    $_SESSION['usuario_equipo'] = $usuario['Equipo'];

    // Registrar hora de entrada si es Funcionario
    if ($usuario['Rol'] === 'Funcionario') {
        require_once "models/Marca.php";
        Marca::registrarEntrada($conn, $usuario['ID_Usuario']);
    }

    // Redirección según rol
    $rol = strtolower($usuario['Rol']);
    $controller = match($rol) {
        'supervisor' => 'supervisor',
        'administrador' => 'usuario',
        'funcionario' => 'funcionario',
        default => 'login'
    };
    header("Location: index.php?controller=$controller&action=index");
    exit();
}else {
                    $error = "Documento o contraseña incorrectos.";
                }
            }
        }

        require "views/login_view.php";
    }

    public function cerrar() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!empty($_SESSION['usuario_id']) && !empty($_SESSION['usuario_rol'])) {
            $rol = strtolower($_SESSION['usuario_rol']);

            if ($rol === 'funcionario') {
                require_once "models/Marca.php";
                global $conn;

                $marcaEditable = Marca::obtenerMarcaEditable($conn, (int)$_SESSION['usuario_id']);
                $descansoActivo = $marcaEditable
                    && !empty($marcaEditable['FechayHoraDescansoEntrada'])
                    && empty($marcaEditable['FechayHoraDescansoSalida']);

                if ($descansoActivo) {
                    $_SESSION['error_msg'] = "No puedes cerrar sesion con un descanso activo. Finaliza el descanso antes de salir.";
                    header("Location: index.php?controller=funcionario&action=index");
                    exit();
                }

                Marca::registrarSalida($conn, (int)$_SESSION['usuario_id']);
            }
        }

        session_destroy();
        header("Location: index.php?controller=login&action=index");
        exit();
    }
}
?>

