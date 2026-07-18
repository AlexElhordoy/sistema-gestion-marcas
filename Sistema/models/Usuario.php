<?php
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    header("Location: ../index.php");
    exit();
}

class Usuario {
    public $ID_Usuario;
    public $Cedula;
    public $Nombre;
    public $Apellido;
    public $Rol;
    public $Clave;
    public $Equipo;
    public $ID_Horario;
    public $Baja;


    public function __construct(
        $ID_Usuario = null,
        $Cedula = null,
        $Nombre = null,
        $Apellido = null,
        $Rol = null,
        $Clave = null,
        $Equipo = "Analista",
        $ID_Horario = null,
        $Baja = 0
    ) 
    {
        $this->ID_Usuario = $ID_Usuario;
        $this->Cedula = $Cedula;
        $this->Nombre = $Nombre;
        $this->Apellido = $Apellido;
        $this->Rol = $Rol;
        $this->Clave = $Clave;
        $this->Equipo = $Equipo;
        $this->ID_Horario = $ID_Horario;
        $this->Baja = $Baja;
    }

    public static function cedulaRegistrada($conn, $cedula) {
        $stmt = $conn->prepare("SELECT 1 FROM usuario WHERE Cedula = ? LIMIT 1");
        $cedulaInt = (int)$cedula;
        $stmt->bind_param("i", $cedulaInt);
        $stmt->execute();
        $stmt->store_result();
        $existe = $stmt->num_rows > 0;
        $stmt->close();

        return $existe;
    }

    // Guardar usuario nuevo
    public function guardar($conn) {
        if (empty($this->Clave)) {
            throw new Exception("La clave no puede estar vacía al crear un usuario.");
        }
        $hash = password_hash($this->Clave, PASSWORD_DEFAULT);

        if (self::cedulaRegistrada($conn, $this->Cedula)) {
            return false;
        }

        // Insertar Persona si no existe
        $stmt1 = $conn->prepare("SELECT Cedula FROM persona WHERE Cedula = ?");
        $stmt1->bind_param("i", $this->Cedula);
        $stmt1->execute();
        $stmt1->store_result();
        $existePersona = $stmt1->num_rows > 0;
        $stmt1->close();

        if (!$existePersona) {
            $stmt2 = $conn->prepare("INSERT INTO persona (Cedula, Nombre, Apellido) VALUES (?, ?, ?)");
            $stmt2->bind_param("iss", $this->Cedula, $this->Nombre, $this->Apellido);
            if (!$stmt2->execute()) {
                $stmt2->close();
                return false;
            }
            $stmt2->close();
        }

        // Insertar Usuario
        $stmt3 = $conn->prepare("
            INSERT INTO usuario (Cedula, Rol, Clave, Equipo, ID_Horario, Baja)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt3->bind_param("isssii", $this->Cedula, $this->Rol, $hash, $this->Equipo, $this->ID_Horario, $this->Baja);
        $ok = $stmt3->execute();
        $stmt3->close();

        return $ok;
    }

    // Actualizar usuario existente
    public function actualizar($conn) {
        $stmtRol = $conn->prepare("SELECT Rol FROM usuario WHERE Cedula = ? LIMIT 1");
        $stmtRol->bind_param("i", $this->Cedula);
        $stmtRol->execute();
        $stmtRol->bind_result($rolActual);
        $tieneRol = $stmtRol->fetch();
        $stmtRol->close();

        if (!$tieneRol || strtolower((string) $rolActual) === 'administrador') {
            return false;
        }

        // Actualizar Persona
        $stmt1 = $conn->prepare("UPDATE persona SET Nombre=?, Apellido=? WHERE Cedula=?");
        $stmt1->bind_param("ssi", $this->Nombre, $this->Apellido, $this->Cedula);
        $ok1 = $stmt1->execute();
        $stmt1->close();
        if (!$ok1) return false;

        // Actualizar Usuario
        if (!empty($this->Clave)) {
            $hash = password_hash($this->Clave, PASSWORD_DEFAULT);
            $stmt2 = $conn->prepare("
                UPDATE usuario
                SET Rol=?, Clave=?, Equipo=?, ID_Horario=?
                WHERE Cedula=? AND Baja=0 AND Rol <> 'Administrador'
            ");
            $stmt2->bind_param("sssii", $this->Rol, $hash, $this->Equipo, $this->ID_Horario, $this->Cedula);
        } else {
            $stmt2 = $conn->prepare("
                UPDATE usuario
                SET Rol=?, Equipo=?, ID_Horario=?
                WHERE Cedula=? AND Baja=0 AND Rol <> 'Administrador'
            ");
            $stmt2->bind_param("ssii", $this->Rol, $this->Equipo, $this->ID_Horario, $this->Cedula);
        }
        $ok2 = $stmt2->execute();
        $stmt2->close();

        return $ok2;
    }

    // Dar baja lógica (Usuario y Persona)
    public function darBaja($conn) {
        $stmt1 = $conn->prepare("UPDATE usuario SET Baja=1 WHERE Cedula=?");
        $stmt1->bind_param("i", $this->Cedula);
        $ok1 = $stmt1->execute();
        $stmt1->close();

        if (!$ok1) return false;

        $stmt2 = $conn->prepare("UPDATE persona SET Baja=1 WHERE Cedula=?");
        $stmt2->bind_param("i", $this->Cedula);
        $ok2 = $stmt2->execute();
        $stmt2->close();

        return $ok2;
    }

    //  Buscar usuario por cédula
    public static function buscarPorCedula($conn, $cedula) {
        $stmt = $conn->prepare("
            SELECT u.ID_Usuario, u.Cedula, p.Nombre, p.Apellido, u.Rol, u.Equipo,
                   u.Clave, u.ID_Horario, u.Baja
            FROM usuario u
            JOIN persona p ON u.Cedula = p.Cedula
            WHERE u.Cedula=? AND u.Baja=0 AND p.Baja=0
        ");
        $stmt->bind_param("i", $cedula);
        $stmt->execute();
        $res = $stmt->get_result();
        $usuario = $res->fetch_assoc() ?: null;
        $stmt->close();

        return $usuario;
    }


// Buscar usuario por ID_Usuario
public static function buscarPorID($conn, $idUsuario) {
    $stmt = $conn->prepare("
        SELECT 
            u.ID_Usuario,
            u.Cedula,
            p.Nombre,
            p.Apellido,
            u.Rol,
            u.Equipo,
            u.Clave,
            u.ID_Horario,
            u.Baja
        FROM usuario u
        JOIN persona p ON u.Cedula = p.Cedula
        WHERE u.ID_Usuario = ? 
          AND u.Baja = 0 
          AND p.Baja = 0
    ");
    
    $stmt->bind_param("i", $idUsuario);
    $stmt->execute();
    $res = $stmt->get_result();
    $usuario = $res->fetch_assoc() ?: null;
    $stmt->close();

    return $usuario;
}

    //  Verificar credenciales (Login)
    public static function verificarCredenciales($conn, $cedula, $clave) {
        $stmt = $conn->prepare("
            SELECT u.ID_Usuario, u.Cedula, p.Nombre, p.Apellido, u.Rol, u.Equipo,
                   u.Clave, u.ID_Horario, u.Baja
            FROM usuario u
            JOIN persona p ON u.Cedula = p.Cedula
            WHERE u.Cedula=? AND u.Baja=0 AND p.Baja=0
        ");
        $stmt->bind_param("i", $cedula);
        $stmt->execute();
        $res = $stmt->get_result();
        $usuario = $res->fetch_assoc();
        $stmt->close();

        if ($usuario && password_verify($clave, $usuario['Clave'])) {
            return $usuario;
        }

        return false;
    }
}

?>
