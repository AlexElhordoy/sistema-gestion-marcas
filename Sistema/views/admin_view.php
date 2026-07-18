<!-- este lo que hace es hacer que no se pueda acceder a la view sin pasar por el logueo -->
<?php
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    header("Location: ../index.php");
    exit();
}

$mapTurnos = [
    '1' => 'Matutino',
    '2' => 'Vespertino', //identificador para que se sepa de q turno es y no salga 123 
    '3' => 'Nocturno',
];


$mostrarBajas = $mostrarBajas ?? false; // por las dudas lo piso si no viene seteado
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Panel de administración para gestionar usuarios, equipos y auditorías del sistema.">
    <meta name="application-name" content="Panel Administrador">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <title>Panel Administrador</title>
    <link rel="stylesheet" href="assets/css/cindex.css">
    <script src="assets/js/scriptsP2.js" defer></script>
    <script src="assets/js/modtema.js" defer></script>
    <script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js" defer ></script> <!-- Hoja de caracteres para exportacion de tabla excel -->
</head>
<body>

<header class="main-header">
    
     <div class="logo-container">
    <img class=logohead src="https://lh3.googleusercontent.com/d/1JXFBsznWhuHqMnUoMH07sBQKuD3sNYeW"  alt="Logo APM">
  </div>

    <div class="theme-toggle theme-toggle-header">
        <label class="switch" aria-label="Cambiar modo de color">
            <input type="checkbox" id="toggle-tema">
            <span class="slider"></span>
        </label>
        <span class="theme-toggle-label" data-theme-toggle-text>Modo claro</span>
    </div>
  <h1>Panel de Administración</h1>
  <p class="subtitle">Gestión de usuarios</p>
</header>

<nav>
    <div class="nav-left">
        <p class="welcome">Bienvenido, <?= htmlspecialchars($nombreUsuario) ?> <?= htmlspecialchars($apellidoUsuario) ?></p>
    </div>
    <div class="nav-center">
       
           <a class="buttonsubmit" href="index.php?controller=MisMarcas&action=listar">Gestión de marca</a>
           <a class="buttonsubmit" href="index.php?controller=auditoria&action=index">Ver auditoria</a>
<a class="buttonsubmit" href="index.php?controller=login&action=cerrar">Cerrar sesión</a>
       
    </div>
    <div class="nav-right">
        <button class="buttonsubmit" onclick="exportarExcel('usuarios', 'usuarios.xlsx')">Exportar Usuarios a Excel</button>
    </div>
</nav>

<section class="admin-panel">

 <!-- Mensajes -->
    <?php if (!empty($success_msg)): ?>
        <div class="success_msg"><?= htmlspecialchars($success_msg) ?></div>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="error_msg"><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <!-- Crear usuario -->
    <form class="formulario" method="post" action="index.php?controller=usuario&action=index">
        <h2>Crear usuario</h2>
        <input type="hidden" name="accion" value="crear">
        <?php if ($mostrarBajas): ?>
            <input type="hidden" name="mostrar_bajas" value="1">
        <?php endif; ?>
        <label>Cédula:</label>
        <input type="number" name="ci" required placeholder="Ingrese Cédula">
        <label>Nombre:</label>
        <input type="text" name="nombre" required placeholder="Ingrese Nombre" data-letters-only="true">
        <label>Apellido:</label>
        <input type="text" name="apellido" required placeholder="Ingrese Apellido" data-letters-only="true">
        <label>Clave:</label>
        <input type="password" name="clave" required placeholder="Ingrese Clave">
        <label>Rol:</label>
        <select name="cargo" required>
            <option value="">Seleccione opcion</option>
            <option value="Funcionario">Funcionario</option>
            <option value="Supervisor">Supervisor</option>
        </select>
        <label>Equipo:</label>
        <select name="equipo" required>
            <option value="">Seleccione opcion</option>
            <option value="Analista">Analista</option>
            <option value="Testing">Testing</option>
            <option value="Programador">Programador</option>
        </select>
        <label>Horario:</label>
        <select name="turno" required>
            <option value="">Seleccione opcion</option>
            <option value="1">Matutino</option>
            <option value="2">Vespertino</option>
            <option value="3">Nocturno</option>
        </select>
        <button class="buttonsubmit" type="submit">Crear Usuario</button>
    </form>

    <!-- Tabla central con usuarios activos -->
    <div class="tabla-panel">
    <div class="containertb"> <!-- Contenedor con fondo -->
        <form method="get" action="index.php" style="width:100%; display:flex; justify-content:flex-end; margin-bottom:12px;">
            <input type="hidden" name="controller" value="usuario">
            <input type="hidden" name="action" value="index">
            <!-- Dejo este check adentro del contenedor así queda pegado a la tabla -->
            <label style="display:flex; align-items:center; gap:8px; font-weight:600;">
                <input type="checkbox" name="mostrar_bajas" value="1" <?= $mostrarBajas ? 'checked' : '' ?> onchange="this.form.submit()">
                <label>Mostrar usuarios dados de baja o activos</label>
            </label>
        </form>
        
            <h2 style="text-align:center; margin-top:0px;"><?= $mostrarBajas ? 'Usuarios dados de baja' : 'Usuarios Activos' ?></h2>
            <table id="usuarios" class="user-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Apellido</th>
                        <th>Rol</th>
                        <th>Equipo</th>
                        <th>Turno</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($result)): ?>
                        <?php foreach ($result as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['ID_Usuario']) ?></td>
                                <td><?= htmlspecialchars($row['Nombre']) ?></td>
                                <td><?= htmlspecialchars($row['Apellido']) ?></td>
                                <td><?= htmlspecialchars($row['Rol']) ?></td>
                                <td><?= htmlspecialchars($row['Equipo']) ?></td>
                                <td><?= htmlspecialchars($mapTurnos[$row['ID_Horario']] ?? $row['ID_Horario']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= $mostrarBajas ? '7' : '6' ?>" style="text-align:center;">
                                <?= $mostrarBajas ? 'No hay usuarios dados de baja para mostrar.' : 'No hay usuarios activos para mostrar.' ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        
    </div>

    <!-- Buscador fuera del contenedor, debajo de la tabla -->
    <form class="formbus" method="post" style="margin-top:20px;" action="index.php?controller=usuario&action=index">
        <h2>Buscar usuario por ID</h2>
        <?php if ($mostrarBajas): ?>
            <input type="hidden" name="mostrar_bajas" value="1">
        <?php endif; ?>
        <input type="text" name="buscar_id" placeholder="Ingrese ID de usuario" value="<?= htmlspecialchars($buscar_id) ?>" required data-digits-only="true">
        <button class="buttonsubmit" type="submit" name="accion" value="buscar">Buscar</button>
    </form>

    <?php if ($busqueda_realizada): ?>
            <?php if ($hay_resultados_busqueda): ?>
<div class="containertb-search">
    <h2 style="text-align:center; margin-top:0px;">Resultado de búsqueda</h2>
    <table class="user-table_d">
        <thead>
            <tr>
                <th>ID</th>
                <th>Cédula</th>
                <th>Nombre</th>
                <th>Apellido</th>
                <th>Rol</th>
                <th>Equipo</th>
                <th>Turno</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($res_buscar as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['ID_Usuario']) ?></td>
                <td><?= htmlspecialchars($row['Cedula']) ?></td>
                <td><?= htmlspecialchars($row['Nombre']) ?></td>
                <td><?= htmlspecialchars($row['Apellido']) ?></td>
                <td><?= htmlspecialchars($row['Rol']) ?></td>
                <td><?= htmlspecialchars($row['Equipo'] ?? '') ?></td>
                <td><?= htmlspecialchars($mapTurnos[$row['ID_Horario']] ?? $row['ID_Horario']) ?></td>
                <td>
                    <?php if ($mostrarBajas): ?>
                        <form method="post" action="index.php?controller=usuario&action=index">
                            <input type="hidden" name="accion" value="alta">
                            <input type="hidden" name="ci" value="<?= htmlspecialchars($row['ID_Usuario']) ?>">
                            <input type="hidden" name="mostrar_bajas" value="1">
                            <button class="buttonsubmit" type="submit">Dar alta</button>
                        </form>
                    <?php else: ?>
                        <form method="post" action="index.php?controller=usuario&action=index" onsubmit="return confirm('¿Dar baja lógica a este usuario?')">
                            <input type="hidden" name="accion" value="borrar">
                            <input type="hidden" name="ci" value="<?= htmlspecialchars($row['ID_Usuario']) ?>">
                            <button class="buttondelete" type="submit">Eliminar</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
                <p style="color:red; text-align:center;">No se encontró usuario con ID <?= htmlspecialchars($buscar_id) ?></p>
            <?php endif; ?>
<?php endif; ?>
</div>

    <!-- Modificar usuario -->
    <form class="formulario" method="post" action="index.php?controller=usuario&action=index">
        <h2>Modificar usuario</h2>
        <input type="hidden" name="accion" value="editar">
        <?php if ($mostrarBajas): ?>
            <input type="hidden" name="mostrar_bajas" value="1">
        <?php endif; ?>
        <label>Ingrese la ID de usuario que desea editar:</label>
        <input type="number" name="ci" required placeholder="Ingrese ID Usuario actual">
        <label>Nueva cédula:</label>
        <input type="number" name="modcedula" placeholder="Dejar vacío si no cambia">
        <label>Nueva contraseña:</label>
        <input type="password" name="modclave" placeholder="Dejar vacío si no cambia">
        <label>Nombre:</label>
        <input type="text" name="modnombre" placeholder="Dejar vacío si no cambia" data-letters-only="true">
        <label>Apellido:</label>
        <input type="text" name="modapellido" placeholder="Dejar vacío si no cambia" data-letters-only="true">
        <label>Nuevo cargo:</label>
        <select name="modcargo">
            <option value="">-- Sin cambio --</option>
            <option value="Funcionario">Funcionario</option>
            <option value="Supervisor">Supervisor</option>
        </select>
        <label>Nuevo equipo:</label>
        <select name="modequipo">
            <option value="">-- Sin cambio --</option>
            <option value="Analista">Analista</option>
            <option value="Testing">Testing</option>
            <option value="Programador">Programador</option>
        </select>
        <label>Turno:</label>
        <select name="modturno">
            <option value="">-- Sin cambio --</option>
            <option value="1">Matutino</option>
            <option value="2">Vespertino</option>
            <option value="3">Nocturno</option>
        </select>
        <button class="buttonsubmit" type="submit">Confirmar cambio</button>
    </form>

</section>



</body>
<footer>
    <p>&copy; 2025. Todos los derechos reservados. Diseñado por APM® S.R.L</p>
    <div class="info-section">
        <div><strong>Dirección:</strong> Calle 1234, 99999 Montevideo, Departamento de Montevideo</div>
        <div><strong>Teléfono:</strong> 2399 9999</div>
        <div><strong>Email:</strong> correo@gmail.com</div>
    </div>
</footer> 
</html>


