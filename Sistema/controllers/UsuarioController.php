<?php
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . '/../models/Usuario.php';

class UsuarioController
{
    /**
     * @var mysqli
     */
    private mysqli $conn;

    private string $nombreUsuario;
    private string $apellidoUsuario;
    private bool $mostrarBajas;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['usuario_rol']) || strtolower((string) $_SESSION['usuario_rol']) !== 'administrador') {
            header("Location: index.php?controller=login&action=index");
            exit();
        }

        $this->nombreUsuario = $_SESSION['usuario_nombre'] ?? '';
        $this->apellidoUsuario = $_SESSION['usuario_apellido'] ?? '';
        $this->mostrarBajas = $this->obtenerFlagMostrarBajas();
    }

    public function index(): void
    {
        $success_msg = '';
        $error_msg = '';
        $buscar_id = '';
        $busqueda_realizada = false;
        $hay_resultados_busqueda = false;
        $usuariosBusqueda = [];
        $usuariosListado = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $accion = $_POST['accion'] ?? '';
            $mensajes = ['success' => '', 'error' => ''];

            switch ($accion) {
                case 'crear':
                    $mensajes = $this->procesarCreacion();
                    break;
                case 'borrar':
                    $mensajes = $this->procesarCambioEstado(true);
                    break;
                case 'alta':
                    $mensajes = $this->procesarCambioEstado(false);
                    break;
                case 'editar':
                    $mensajes = $this->procesarEdicion();
                    break;
                case 'buscar':
                    $buscar_id = trim($_POST['buscar_id'] ?? '');
                    $busqueda_realizada = true;
                    $resultadoBusqueda = $this->buscarUsuario($buscar_id, $this->mostrarBajas);
                    $usuariosBusqueda = $resultadoBusqueda['filas'];
                    $hay_resultados_busqueda = $resultadoBusqueda['hay'];
                    $mensajes = [
                        'success' => '',
                        'error' => $resultadoBusqueda['error'],
                    ];
                    break;
            }

            $success_msg = $this->combinarMensajes($success_msg, $mensajes['success'] ?? '');
            $error_msg = $this->combinarMensajes($error_msg, $mensajes['error'] ?? '');

            // Recalculo el flag porque puede venir actualizado en el POST.
            $this->mostrarBajas = $this->obtenerFlagMostrarBajas();
        }

        try {
            $usuariosListado = $this->obtenerListado($this->mostrarBajas);
        } catch (mysqli_sql_exception $e) {
            $error_msg = $this->combinarMensajes(
                $error_msg,
                'No se pudo cargar la lista de usuarios: ' . $e->getMessage()
            );
        }

        $nombreUsuario = $this->nombreUsuario;
        $apellidoUsuario = $this->apellidoUsuario;
        $mostrarBajas = $this->mostrarBajas;
        $res_buscar = $usuariosBusqueda;
        $result = $usuariosListado;

        require __DIR__ . '/../views/admin_view.php';
    }

    private function procesarCreacion(): array
    {
        $success = '';
        $error = '';

        $ci = trim($_POST['ci'] ?? '');
        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $clave = $_POST['clave'] ?? '';
        $rol = trim($_POST['cargo'] ?? '');
        $turno = trim($_POST['turno'] ?? '');
        $equipo = trim($_POST['equipo'] ?? 'Analista');

        if (
            $ci === '' ||
            $nombre === '' ||
            $apellido === '' ||
            $clave === '' ||
            $rol === '' ||
            $turno === ''
        ) {
            $error = 'Todos los campos son obligatorios para crear un usuario.';
            return ['success' => $success, 'error' => $error];
        }

        if (!ctype_digit($ci) || !ctype_digit($turno)) {
            $error = 'Cédula y turno deben ser numéricos.';
            return ['success' => $success, 'error' => $error];
        }

        if (strcasecmp($rol, 'Administrativo') === 0) {
            $error = 'No esta permitido crear usuarios con rol Administrativo.';
            return ['success' => $success, 'error' => $error];
        }

        if (!in_array($rol, ['Funcionario', 'Supervisor'], true)) {
            $error = 'El rol seleccionado no es válido.';
            return ['success' => $success, 'error' => $error];
        }

        if (Usuario::cedulaRegistrada($this->conn, (int) $ci)) {
            $error = 'La cédula ingresada ya se encuentra registrada.';
            return ['success' => $success, 'error' => $error];
        }

        try {
            $usuario = new Usuario(
                null,
                (int) $ci,
                $nombre,
                $apellido,
                $rol,
                $clave,
                $equipo !== '' ? $equipo : 'Analista',
                (int) $turno,
                0
            );

            if ($usuario->guardar($this->conn)) {
                $success = 'Usuario creado correctamente.';
            } else {
                $error = 'Error al crear el usuario (posible duplicado o error en la base de datos).';
            }
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }

        return ['success' => $success, 'error' => $error];
    }

    private function procesarCambioEstado(bool $darDeBaja): array
    {
        $success = '';
        $error = '';

        $ci = trim($_POST['ci'] ?? '');
        if ($ci === '' || !ctype_digit($ci)) {
            $error = 'No se recibió un ID válido.';
            return ['success' => $success, 'error' => $error];
        }

        $idUsuario = (int) $ci;
        $nuevoEstado = $darDeBaja ? 1 : 0;
        $mensajeOk = $darDeBaja
            ? 'Usuario dado de baja correctamente.'
            : 'Usuario reactivado correctamente.';
        $mensajeError = $darDeBaja
            ? 'Error al dar de baja el usuario.'
            : 'No se pudo reactivar el usuario.';

        $stmt = $this->conn->prepare(
            'UPDATE usuario SET Baja = ? WHERE ID_Usuario = ? AND Rol <> \'Administrador\''
        );
        $stmt->bind_param('ii', $nuevoEstado, $idUsuario);

        try {
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $success = $mensajeOk;
            } else {
                $error = $mensajeError;
            }
        } catch (mysqli_sql_exception $e) {
            $error = $mensajeError . ' Detalle: ' . $e->getMessage();
        } finally {
            $stmt->close();
        }

        return ['success' => $success, 'error' => $error];
    }

    private function procesarEdicion(): array
    {
        $success = '';
        $error = '';

        $ci = trim($_POST['ci'] ?? '');
        $modCedula = trim($_POST['modcedula'] ?? '');
        $modClave = $_POST['modclave'] ?? '';
        $modNombre = trim($_POST['modnombre'] ?? '');
        $modApellido = trim($_POST['modapellido'] ?? '');
        $modCargo = trim($_POST['modcargo'] ?? '');
        $modTurno = trim($_POST['modturno'] ?? '');
        $modEquipo = trim($_POST['modequipo'] ?? '');

        if ($ci === '' || !ctype_digit($ci)) {
            $error = 'Debe ingresar un ID válido para modificar.';
            return ['success' => $success, 'error' => $error];
        }

        $idUsuario = (int) $ci;

        $stmtOld = $this->conn->prepare('SELECT Cedula, Rol FROM usuario WHERE ID_Usuario = ?');
        $stmtOld->bind_param('i', $idUsuario);
        $stmtOld->execute();
        $stmtOld->bind_result($cedulaVieja, $rolActual);
        $tieneUsuario = $stmtOld->fetch();
        $stmtOld->close();

        if (!$tieneUsuario) {
            $error = 'No se encontró un usuario con la ID especificada.';
            return ['success' => $success, 'error' => $error];
        }

        if (strtolower((string) $rolActual) === 'administrador') {
            $error = 'No es posible editar usuarios con rol Administrador.';
            return ['success' => $success, 'error' => $error];
        }

        if ($modCargo !== '') {
            if (strcasecmp($modCargo, 'Administrativo') === 0) {
                $error = 'No esta permitido asignar el rol Administrativo.';
                return ['success' => $success, 'error' => $error];
            }

            if (!in_array($modCargo, ['Funcionario', 'Supervisor'], true)) {
                $error = 'El rol seleccionado no es valido.';
                return ['success' => $success, 'error' => $error];
            }
        }

        $cedulaReferencia = (int) $cedulaVieja;

        if ($modCedula !== '') {
            if (!ctype_digit($modCedula)) {
                $error = $this->combinarMensajes($error, 'La cedula nueva debe ser numerica.');
                $modCedula = '';
            } else {
                $cedulaNueva = (int) $modCedula;
                $stmtCheck = $this->conn->prepare('SELECT Cedula FROM persona WHERE Cedula = ?');
                $stmtCheck->bind_param('i', $cedulaNueva);
                $stmtCheck->execute();
                $stmtCheck->store_result();

                if ($stmtCheck->num_rows > 0) {
                    $error = $this->combinarMensajes($error, 'La cedula ingresada ya existe.');
                    $stmtCheck->close();
                } else {
                    $stmtCheck->close();

                    $this->conn->begin_transaction();
                    try {
                        $stmtPersonaDatos = $this->conn->prepare(
                            'SELECT Nombre, Apellido, Baja FROM persona WHERE Cedula = ?'
                        );
                        if (! $stmtPersonaDatos) {
                            throw new RuntimeException('No se pudo cargar la persona actual.');
                        }
                        $stmtPersonaDatos->bind_param('i', $cedulaReferencia);
                        $stmtPersonaDatos->execute();
                        $datosPersona = $stmtPersonaDatos->get_result()->fetch_assoc();
                        $stmtPersonaDatos->close();

                        $nombreActual = $datosPersona['Nombre'] ?? '';
                        $apellidoActual = $datosPersona['Apellido'] ?? '';
                        $bajaActual = (int) ($datosPersona['Baja'] ?? 0);

                        $stmtInsertPersona = $this->conn->prepare(
                            'INSERT INTO persona (Cedula, Nombre, Apellido, Baja) VALUES (?, ?, ?, ?)'
                        );
                        if (! $stmtInsertPersona) {
                            throw new RuntimeException('No se pudo preparar la insercion de la nueva cedula.');
                        }
                        $stmtInsertPersona->bind_param(
                            'issi',
                            $cedulaNueva,
                            $nombreActual,
                            $apellidoActual,
                            $bajaActual
                        );
                        if (! $stmtInsertPersona->execute()) {
                            throw new RuntimeException('No se pudo crear la persona con la nueva cedula.');
                        }
                        $stmtInsertPersona->close();

                        $stmtUpdateUsuario = $this->conn->prepare(
                            'UPDATE usuario SET Cedula = ? WHERE ID_Usuario = ? AND Rol <> \'Administrador\''
                        );
                        if (! $stmtUpdateUsuario) {
                            throw new RuntimeException('No se pudo preparar la actualizacion del usuario.');
                        }
                        $stmtUpdateUsuario->bind_param('ii', $cedulaNueva, $idUsuario);
                        if (! $stmtUpdateUsuario->execute()) {
                            throw new RuntimeException('No se pudo actualizar el usuario con la nueva cedula.');
                        }
                        $stmtUpdateUsuario->close();

                        $stmtDeletePersona = $this->conn->prepare(
                            'DELETE FROM persona WHERE Cedula = ?'
                        );
                        if (! $stmtDeletePersona) {
                            throw new RuntimeException('No se pudo preparar la eliminacion de la cedula anterior.');
                        }
                        $stmtDeletePersona->bind_param('i', $cedulaReferencia);
                        if (! $stmtDeletePersona->execute()) {
                            throw new RuntimeException('No se pudo eliminar la cedula anterior.');
                        }
                        $stmtDeletePersona->close();

                        $this->conn->commit();

                        $cedulaReferencia = $cedulaNueva;
                        $success = $this->combinarMensajes($success, 'Cedula actualizada correctamente.');
                    } catch (Throwable $e) {
                        $this->conn->rollback();
                        $error = $this->combinarMensajes($error, 'No se pudo actualizar la cedula: ' . $e->getMessage());
                    }
                }
            }
        }
        $updates = [];
        $params = [];
        $types = '';

        if ($modClave !== '') {
            $updates[] = 'Clave = ?';
            $params[] = password_hash($modClave, PASSWORD_DEFAULT);
            $types .= 's';
        }
        if ($modCargo !== '') {
            $updates[] = 'Rol = ?';
            $params[] = $modCargo;
            $types .= 's';
        }
        if ($modTurno !== '' && ctype_digit($modTurno)) {
            $updates[] = 'ID_Horario = ?';
            $params[] = (int) $modTurno;
            $types .= 'i';
        }
        if ($modEquipo !== '') {
            $updates[] = 'Equipo = ?';
            $params[] = $modEquipo;
            $types .= 's';
        }

        if (!empty($updates)) {
            $sql = 'UPDATE usuario SET ' . implode(', ', $updates) . ' WHERE ID_Usuario = ? AND Rol <> \'Administrador\'';
            $params[] = $idUsuario;
            $types .= 'i';

            $stmtUpdate = $this->conn->prepare($sql);
            $stmtUpdate->bind_param($types, ...$params);

            try {
                if ($stmtUpdate->execute() && $stmtUpdate->affected_rows > 0) {
                    $success = $this->combinarMensajes(
                        $success,
                        'Datos del usuario actualizados correctamente.'
                    );
                } else {
                    $error = $this->combinarMensajes(
                        $error,
                        'No se realizaron cambios en los datos del usuario.'
                    );
                }
            } catch (mysqli_sql_exception $e) {
                $error = $this->combinarMensajes(
                    $error,
                    'Error al actualizar el usuario: ' . $e->getMessage()
                );
            } finally {
                $stmtUpdate->close();
            }
        }

        if ($modNombre !== '' || $modApellido !== '') {
            $campos = [];
            $paramsPersona = [];
            $typesPersona = '';

            if ($modNombre !== '') {
                $campos[] = 'Nombre = ?';
                $paramsPersona[] = $modNombre;
                $typesPersona .= 's';
            }
            if ($modApellido !== '') {
                $campos[] = 'Apellido = ?';
                $paramsPersona[] = $modApellido;
                $typesPersona .= 's';
            }

            if (!empty($campos)) {
                $sqlPersona = 'UPDATE persona SET ' . implode(', ', $campos) . ' WHERE Cedula = ?';
                $paramsPersona[] = $cedulaReferencia;
                $typesPersona .= 'i';

                $stmtPersona = $this->conn->prepare($sqlPersona);
                $stmtPersona->bind_param($typesPersona, ...$paramsPersona);

                try {
                    if ($stmtPersona->execute() && $stmtPersona->affected_rows > 0) {
                        $success = $this->combinarMensajes(
                            $success,
                            'Nombre/Apellido actualizados.'
                        );
                    } else {
                        $error = $this->combinarMensajes(
                            $error,
                            'No se realizaron cambios en Persona.'
                        );
                    }
                } catch (mysqli_sql_exception $e) {
                    $error = $this->combinarMensajes(
                        $error,
                        'Error al actualizar Persona: ' . $e->getMessage()
                    );
                } finally {
                    $stmtPersona->close();
                }
            }
        }

        return ['success' => $success, 'error' => $error];
    }

    /**
     * @return array{filas: array<int, array<string, mixed>>, hay: bool, error: string}
     */
    private function buscarUsuario(string $buscarId, bool $mostrarBajas): array
    {
        if ($buscarId === '') {
            return ['filas' => [], 'hay' => false, 'error' => ''];
        }

        if (!ctype_digit($buscarId)) {
            return [
                'filas' => [],
                'hay' => false,
                'error' => 'El ID buscado debe ser numérico.',
            ];
        }

        $idBuscado = (int) $buscarId;
        $estadoBusqueda = $mostrarBajas ? 1 : 0;

        $stmt = $this->conn->prepare(
            "SELECT 
                p.Cedula,
                u.ID_Usuario,
                u.Equipo,
                p.Nombre,
                p.Apellido,
                u.Rol,
                u.ID_Horario
            FROM usuario u
            JOIN persona p ON u.Cedula = p.Cedula
            WHERE u.Baja = ? 
              AND u.ID_Usuario = ? 
              AND u.Rol IN ('Funcionario','Supervisor')"
        );

        $stmt->bind_param('ii', $estadoBusqueda, $idBuscado);
        $stmt->execute();
        $resultado = $stmt->get_result();

        $filas = [];
        if ($resultado) {
            while ($fila = $resultado->fetch_assoc()) {
                $filas[] = $fila;
            }
            $resultado->free();
        }
        $stmt->close();

        return [
            'filas' => $filas,
            'hay' => !empty($filas),
            'error' => '',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function obtenerListado(bool $mostrarBajas): array
    {
        $estadoListado = $mostrarBajas ? 1 : 0;

        $stmt = $this->conn->prepare(
            "SELECT 
                u.ID_Usuario,
                u.Equipo,
                p.Nombre,
                p.Apellido,
                u.Rol,
                u.ID_Horario
            FROM usuario u
            JOIN persona p ON u.Cedula = p.Cedula
            WHERE u.Baja = ?
              AND u.Rol IN ('Funcionario', 'Supervisor')
            ORDER BY p.Apellido, p.Nombre"
        );

        $stmt->bind_param('i', $estadoListado);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $filas = [];
        if ($resultado) {
            while ($fila = $resultado->fetch_assoc()) {
                $filas[] = $fila;
            }
            $resultado->free();
        }
        $stmt->close();

        return $filas;
    }

    private function obtenerFlagMostrarBajas(): bool
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return isset($_POST['mostrar_bajas']) && $_POST['mostrar_bajas'] === '1';
        }

        return isset($_GET['mostrar_bajas']) && $_GET['mostrar_bajas'] === '1';
    }

    private function combinarMensajes(string $original, string $nuevo): string
    {
        if ($nuevo === '') {
            return $original;
        }

        if ($original === '') {
            return $nuevo;
        }

        return $original . ' ' . $nuevo;
    }
}



