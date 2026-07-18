<?php

class Marca {
    private $idMarca;
    private $idUsuario;
    private $fechaEntrada;
    private $fechaSalida;
    private $fechaDescansoEntrada;
    private $fechaDescansoSalida;
    private $validacion;
    private $tipoDeMarca;
    private $motivo;

    public function __construct(
        $idMarca = null,
        $idUsuario = null,
        $fechaEntrada = null,
        $fechaSalida = null,
        $fechaDescansoEntrada = null,
        $fechaDescansoSalida = null,
        $validacion = 0,
        $tipoDeMarca = "Regular",
        $motivo = null
    ) {
        $this->idMarca = $idMarca;
        $this->idUsuario = $idUsuario;
        $this->fechaEntrada = $fechaEntrada ?? date("Y-m-d H:i:s"); 
        $this->fechaSalida = $fechaSalida;                           
        $this->fechaDescansoEntrada = $fechaDescansoEntrada;         
        $this->fechaDescansoSalida = $fechaDescansoSalida;           
        $this->validacion = $validacion;
        $this->tipoDeMarca = $tipoDeMarca;
        $this->motivo = $motivo;
    }
    // Lista todas las marcas con los datos basicos del usuario asociado.
    public static function listarMarcas($conn) {
        $query = "
            SELECT m.ID_Marca, m.ID_Usuario, p.Nombre, p.Apellido, u.Rol, u.ID_Horario,
                   m.FechayHora_Entrada, m.FechayHora_Salida,
                   m.FechayHoraDescansoEntrada, m.FechayHoraDescansoSalida,
                   m.Validacion, m.TipoDeMarca, m.Motivo
            FROM marca m
            JOIN usuario u ON m.ID_Usuario = u.ID_Usuario
            JOIN persona p ON u.Cedula = p.Cedula
            ORDER BY m.FechayHora_Entrada DESC
        ";
        $res = $conn->query($query);
        $marcas = [];
        if ($res && $res->num_rows > 0) {
            while($row = $res->fetch_assoc()) {
                $marcas[] = $row;
            }
        }
        return $marcas;
    }
    // Devuelve todas las marcas pertenecientes a un usuario en particular.
    public static function listarMarcasFuncionario($conn, $idUsuario) {
        $stmt = $conn->prepare("
            SELECT m.ID_Marca, p.Nombre, p.Apellido, u.Rol, u.ID_Horario,
                   m.FechayHora_Entrada, m.FechayHora_Salida,
                   m.FechayHoraDescansoEntrada, m.FechayHoraDescansoSalida,
                   m.Validacion, m.TipoDeMarca, m.Motivo
            FROM marca m
            JOIN usuario u ON m.ID_Usuario = u.ID_Usuario
            JOIN persona p ON u.Cedula = p.Cedula
            WHERE m.ID_Usuario = ?
            ORDER BY m.FechayHora_Entrada DESC
        ");
        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();
        $res = $stmt->get_result();
        $marcas = [];
        while ($row = $res->fetch_assoc()) {
            $marcas[] = $row;
        }
        $stmt->close();
        return $marcas;
    }
    // Obtiene las marcas agrupadas por equipo, con soporte para un filtro puntual.
    public static function listarMarcasPorEquipo($conn, $equipo = null) {
        $sqlBase = "
            SELECT m.ID_Marca, m.ID_Usuario, p.Nombre, p.Apellido, u.Equipo,
                   m.FechayHora_Entrada, m.FechayHora_Salida,
                   m.FechayHoraDescansoEntrada, m.FechayHoraDescansoSalida,
                   m.Validacion, m.Motivo
            FROM marca m
            JOIN usuario u ON m.ID_Usuario = u.ID_Usuario
            JOIN persona p ON u.Cedula = p.Cedula
        ";

        $marcas = [];

        if ($equipo !== null && $equipo !== '') {
            $sql = $sqlBase . "
                WHERE u.Equipo = ?
                ORDER BY m.FechayHora_Entrada DESC
            ";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                return $marcas;
            }
            $stmt->bind_param("s", $equipo);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $marcas[] = $row;
            }
            $stmt->close();
        } else {
            $sql = $sqlBase . "
                ORDER BY u.Equipo ASC, m.FechayHora_Entrada DESC
            ";
            $res = $conn->query($sql);
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $marcas[] = $row;
                }
                $res->free();
            }
        }

        return $marcas;
    }

    // Consulta la vista de supervision aplicando filtros opcionales de fecha y equipo.
    public static function listarVistaSupervisor($conn, $fechaDesde = null, $fechaHasta = null, $equipo = null) {
        $sql = "SELECT * FROM vw_supervision_empleados";
        $condiciones = [];
        $tipos = "";
        $params = [];

        if (!empty($fechaDesde)) {
            $condiciones[] = "FechayHora_Entrada >= ?";
            $tipos .= "s";
            $params[] = $fechaDesde;
        }

        if (!empty($fechaHasta)) {
            $condiciones[] = "FechayHora_Entrada <= ?";
            $tipos .= "s";
            $params[] = $fechaHasta;
        }

        if (!empty($equipo)) {
            $condiciones[] = "Equipo = ?";
            $tipos .= "s";
            $params[] = $equipo;
        }

        if (!empty($condiciones)) {
            $sql .= " WHERE " . implode(" AND ", $condiciones);
        }

        $sql .= " ORDER BY FechayHora_Entrada DESC";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return [];
        }

        if (!empty($params)) {
            $stmt->bind_param($tipos, ...$params);
        }

        $stmt->execute();
        $res = $stmt->get_result();
        $filas = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $filas[] = $row;
            }
        }

        $stmt->close();

        return $filas;
    }

    // Retorna los equipos que cuentan con al menos una marca registrada.
    public static function listarEquiposConMarcas($conn) {
        $sql = "
            SELECT DISTINCT u.Equipo
            FROM usuario u
            JOIN marca m ON m.ID_Usuario = u.ID_Usuario
            WHERE u.Equipo IS NOT NULL AND u.Equipo <> ''
            ORDER BY u.Equipo ASC
        ";
        $equipos = [];
        $res = $conn->query($sql);
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $equipos[] = $row['Equipo'];
            }
            $res->free();
        }
        return $equipos;
    }
    // Crea una nueva marca de entrada para el usuario dado.
    public static function registrarEntrada($conn, $idUsuario) {
        $stmt = $conn->prepare("
            INSERT INTO marca (ID_Usuario, FechayHora_Entrada, TipoDeMarca) 
            VALUES (?, NOW(), 'Regular')
        ");
        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();
        $stmt->close();
    }
    // Registra la hora de salida en la ultima marca activa del usuario.
    public static function registrarSalida($conn, $idUsuario) {
        $stmt = $conn->prepare("
            UPDATE marca
            SET FechayHora_Salida = NOW()
            WHERE ID_Usuario = ?
              AND FechayHora_Salida IS NULL
            ORDER BY FechayHora_Entrada DESC
            LIMIT 1
        ");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();
        $actualizado = $stmt->affected_rows > 0;
        $stmt->close();
        return $actualizado;
    }

    // Calcula la diferencia de horas entre entrada y salida por marca.
    public static function horasTrabajo($conn, $idUsuario = null) {
        $sql = "
            SELECT ID_Marca,
                   TIMESTAMPDIFF(HOUR, FechayHora_Entrada, FechayHora_Salida) AS DiferenciaHoras
            FROM marca
            WHERE FechayHora_Salida IS NOT NULL
        ";

        if ($idUsuario !== null) {
            $sql .= " AND ID_Usuario = ?";
        }

        $sql .= " ORDER BY FechayHora_Entrada DESC";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return [];
        }

        if ($idUsuario !== null) {
            $stmt->bind_param("i", $idUsuario);
        }

        $stmt->execute();
        $res = $stmt->get_result();
        $horas = [];
        while ($row = $res->fetch_assoc()) {
            $horas[] = $row;
        }
        $stmt->close();
        return $horas;
    }

    // Calcula la duracion de los descansos registrados en minutos.
    public static function tiempoPausa($conn, $idUsuario = null) {
        $sql = "
            SELECT ID_Marca,
                   TIMESTAMPDIFF(MINUTE, FechayHoraDescansoEntrada, FechayHoraDescansoSalida) AS Tiempo_Descanso
            FROM marca
            WHERE FechayHoraDescansoEntrada IS NOT NULL
              AND FechayHoraDescansoSalida IS NOT NULL
        ";

        if ($idUsuario !== null) {
            $sql .= " AND ID_Usuario = ?";
        }

        $sql .= " ORDER BY FechayHora_Entrada DESC";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return [];
        }

        if ($idUsuario !== null) {
            $stmt->bind_param("i", $idUsuario);
        }

        $stmt->execute();
        $res = $stmt->get_result();
        $pausa = [];
        while ($row = $res->fetch_assoc()) {
            $pausa[] = $row;
        }
        $stmt->close();
    
        return $pausa;
    
    }
    // Obtiene la ultima marca editable (no validada) del usuario.
    public static function obtenerMarcaEditable($conn, $idUsuario) {
        $stmt = $conn->prepare("
            SELECT ID_Marca, FechayHoraDescansoEntrada, FechayHoraDescansoSalida
            FROM marca
            WHERE ID_Usuario = ? AND Validacion = 0
            ORDER BY FechayHora_Entrada DESC
            LIMIT 1
        ");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();
        $res = $stmt->get_result();
        $marca = $res->fetch_assoc() ?: null;
        $stmt->close();

        return $marca;
    }
    // Marca el inicio de un descanso para la ultima marca abierta.
    public static function iniciarDescanso($conn, $idUsuario) {
        $stmt = $conn->prepare("
            UPDATE marca
            SET FechayHoraDescansoEntrada = NOW()
            WHERE ID_Usuario = ?
              AND Validacion = 0
              AND FechayHoraDescansoEntrada IS NULL
            ORDER BY FechayHora_Entrada DESC
            LIMIT 1
        ");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();
        $exito = $stmt->affected_rows > 0;
        $stmt->close();

        return $exito;
    }
    // Marca el fin de un descanso en la ultima marca que lo tenga abierto.
    public static function finalizarDescanso($conn, $idUsuario) {
        $stmt = $conn->prepare("
            UPDATE marca
            SET FechayHoraDescansoSalida = NOW()
            WHERE ID_Usuario = ?
              AND Validacion = 0
              AND FechayHoraDescansoEntrada IS NOT NULL
              AND FechayHoraDescansoSalida IS NULL
            ORDER BY FechayHora_Entrada DESC
            LIMIT 1
        ");

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();
        $exito = $stmt->affected_rows > 0;
        $stmt->close();

        return $exito;
    }
    // Cambia el estado de validacion a aprobado para la marca indicada.
    public static function validarMarca($conn, $idMarca) {
        $stmt = $conn->prepare("UPDATE marca SET Validacion = 1 WHERE ID_Marca = ? AND Validacion = 0");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("i", $idMarca);
        $stmt->execute();
        $ok = $stmt->affected_rows > 0;
        $stmt->close();
        return $ok;
    }

    // Recupera todos los campos de una marca puntual por su identificador.
    public static function obtenerPorId($conn, $idMarca) {
        $stmt = $conn->prepare("
            SELECT ID_Marca, ID_Usuario, FechayHora_Entrada, FechayHora_Salida,
                   FechayHoraDescansoEntrada, FechayHoraDescansoSalida,
                   Motivo, Validacion
            FROM marca
            WHERE ID_Marca = ?
        ");
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param("i", $idMarca);
        $stmt->execute();
        $res = $stmt->get_result();
        $marca = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        return $marca;
    }

    // Actualiza los datos principales de una marca existente.
    public static function actualizarMarca($conn, $idMarca, $entrada, $salida, $descEntrada, $descSalida, $motivo, $validacion) {
        $stmt = $conn->prepare("
            UPDATE marca
            SET FechayHora_Entrada = ?, 
                FechayHora_Salida = ?, 
                FechayHoraDescansoEntrada = ?, 
                FechayHoraDescansoSalida = ?, 
                Motivo = ?, 
                Validacion = ?
            WHERE ID_Marca = ?
        ");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param(
            "ssssssi",
            $entrada,
            $salida,
            $descEntrada,
            $descSalida,
            $motivo,
            $validacion,
            $idMarca
        );
        $stmt->execute();
        $ok = $stmt->affected_rows >= 0;
        $stmt->close();
        return $ok;
    }

}

?>
