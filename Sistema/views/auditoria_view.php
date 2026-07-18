<?php
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("Location: ../index.php");
    exit();
}

$columnas = $columnas ?? [];
$auditoria = $auditoria ?? [];
$error_msg = $error_msg ?? '';
$accionesDisponibles = $accionesDisponibles ?? [];
$filtros = $filtros ?? [
    'accion' => '',
    'usuario' => '',
    'texto' => '',
    'fecha_desde' => '',
    'fecha_hasta' => '',
];
$totalRegistros = $totalRegistros ?? count($auditoria);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Panel de auditoría del sistema con filtros accesibles para consultar acciones registradas por fecha, usuario y tipo.">
    <meta name="application-name" content="Panel de Auditoría">
    <meta name="color-scheme" content="light dark">
    <title>Auditoria del Sistema</title>
    <link rel="stylesheet" href="assets/css/cindex.css">
    <script src="assets/js/scriptsP2.js" defer></script>
    <script src="assets/js/modtema.js" defer></script>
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
    <h1>Auditoria del Sistema</h1>
    <p class="subtitle">Registro de acciones realizadas</p>
</header>

<nav>
    <div class="nav-left">
        <p class="welcome">Administrador: <?= htmlspecialchars($nombreUsuario) ?> <?= htmlspecialchars($apellidoUsuario) ?></p>
    </div>
    <div class="nav-center">
       
        <a class="buttonsubmit" href="index.php?controller=MisMarcas&action=listar">Gestión de marca</a>
        <a class="buttonsubmit" href="index.php?controller=usuario&action=index">Gestión de usuarios</a>
        <a class="buttonsubmit" href="index.php?controller=login&action=cerrar">Cerrar sesión</a>
    </div>
    <div class="nav-right">
        <button type="button" id="exportAuditoriaBtn" class="buttonsubmit">Exportar Excel</button>
    </div>
</nav>

<section class="aud-panel">
    <?php if (!empty($error_msg)): ?>
        <div class="aud-error-msg"><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <?php if (empty($error_msg)): ?>
        <div class="aud-tabla-panel">
            <div class="aud-container-tb"> 
                
                <div class="aud-header">
                    <h2>Registro de auditoría</h2>
                    <span class="aud-total">Total: <?= (int) $totalRegistros ?> registros</span>
                </div>

                <form class="aud-filtros" method="get" action="index.php">
                    <input type="hidden" name="controller" value="auditoria">
                    <input type="hidden" name="action" value="index">

                    <div class="aud-filtro-item">
                        <label for="fecha_desde">Desde</label>
                        <input class="aud-date" type="date" id="fecha_desde" name="fecha_desde" value="<?= htmlspecialchars($filtros['fecha_desde']) ?>">
                    </div>

                    <div class="aud-filtro-item">
                        <label for="fecha_hasta">Hasta</label>
                        <input class="aud-date" type="date" id="fecha_hasta" name="fecha_hasta" value="<?= htmlspecialchars($filtros['fecha_hasta']) ?>">
                    </div>

                    <div class="aud-filtro-item">
                        <label for="accion">Tipo registro</label>
                        <select id="accion" name="accion">
                            <option value="">Todos</option>
                            <?php foreach ($accionesDisponibles as $accion): ?>
                                <option value="<?= htmlspecialchars($accion) ?>" <?= $filtros['accion'] === $accion ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucfirst(strtolower($accion))) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="aud-filtro-item">
                        <label for="usuario">Usuario / ID</label>
                        <input type="text" id="usuario" name="usuario" placeholder="Ej: 12 o Ana" value="<?= htmlspecialchars($filtros['usuario']) ?>">
                    </div>

                    <div class="aud-filtro-item aud-filtro-texto">
                        <label for="texto">Buscar en descripción / tabla</label>
                        <input type="text" id="texto" name="texto" placeholder="Palabra clave" value="<?= htmlspecialchars($filtros['texto']) ?>">
                    </div>

                    <div class="aud-filtro-acciones" style= " gap:5px; display: flex; justify-content: center; align-items: center;">
                        <button class="buttonsubmit" type="submit">Aplicar filtros</button>
                        <a  href="index.php?controller=auditoria&action=index"class="buttonsubmit">Limpiar</a>
                    </div>
                </form>

                <div class="aud-tabla-seccion">
                    <div class="aud-tabla-wrap">
                        <table id="auditoria" class="aud-tabla">
                            <thead>
                                <tr>
                                    <?php foreach ($columnas as $columna): ?>
                                        <th><?= htmlspecialchars($columna['label']) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($auditoria)): ?>
                                    <?php foreach ($auditoria as $fila): ?>
                                        <tr>
                                            <?php foreach ($columnas as $columna): ?>
                                                <?php
                                                    $valor = $fila[$columna['key']] ?? '';
                                                    $clases = [];
                                                    switch ($columna['key']) {
                                                        case 'ID_Auditoria':
                                                            $clases[] = 'aud-col-id';
                                                            break;
                                                        case 'Fecha_Hora':
                                                            $clases[] = 'aud-col-fecha';
                                                            break;
                                                        case 'ID_Usuario':
                                                            $clases[] = 'aud-col-idusuario';
                                                            break;
                                                        case 'Usuario':
                                                            $clases[] = 'aud-col-usuario';
                                                            break;
                                                        case 'Accion':
                                                            $clases[] = 'aud-col-accion';
                                                            break;
                                                        case 'Tabla_Afectada':
                                                            $clases[] = 'aud-col-tabla';
                                                            break;
                                                        case 'Descripcion':
                                                            $clases[] = 'aud-col-descripcion';
                                                            break;
                                                    }
                                                    $classAttr = !empty($clases) ? ' class="' . implode(' ', $clases) . '"' : '';
                                                ?>
                                                <td<?= $classAttr ?>><?= htmlspecialchars((string) $valor) ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="<?= max(count($columnas), 1) ?>" style="text-align:center;">
                                            No se encontraron registros de auditoría.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    <?php endif; ?>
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

