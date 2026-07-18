<?php
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("Location: ../index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Panel del supervisor para validar marcas, aplicar filtros por equipo y gestionar incidencias.">
    <meta name="application-name" content="Panel Supervisor">
    <meta name="color-scheme" content="light dark">
    <title>Panel Supervisor</title>
    <link rel="stylesheet" href="assets/css/cindex.css">
    <script src="assets/js/scriptsP2.js" defer ></script>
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
    <h1>Panel de Supervisor</h1>
    <p class="subtitle">Gestión de usuarios y marcas</p>
</header>


<nav>
    <div class="nav-left">
        <p class="welcome">Bienvenido, <?= htmlspecialchars($nombreUsuario ?? '', ENT_QUOTES, 'UTF-8') ?>
            <?= htmlspecialchars($apellidoUsuario ?? '', ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <div class="nav-center">
        <ul>
            <li><a class="buttonsubmit" href="index.php?controller=login&action=cerrar">Cerrar sesión</a></li>
        </ul>
    </div>

    <div class="nav-right"></div>
</nav>

<?php if (!empty($success_msg)): ?>
    <div class="success_msg"><?= htmlspecialchars($success_msg, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if (!empty($error_msg)): ?>
    <div class="error_msg"><?= htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>


<section class="sv-container">

    
<div class="sv-top-row tablas-superiores" role="region" aria-label="Tablas superiores">

        
<div class="sv-card bloque-tabla-filtradas" aria-labelledby="titulo-filtradas">

<div class="panel-filtros"> 
    <h2 class="titulo-filtros">Filtrar marcas</h2>

    <form method="get" action="index.php" class="form-filtros">
        <input type="hidden" name="controller" value="supervisor">
        <input type="hidden" name="action" value="index">

        <!-- Filtro por equipo -->
        <div class="filtro-grupo">
            <label for="aplicar-equipo">
                <input type="checkbox" id="aplicar-equipo" name="aplicar_equipo" value="1" <?= !empty($aplicarEquipo) ? 'checked' : '' ?>>
                Por equipo
            </label>
            <select id="equipo" name="equipo">
                <option value="">Todos</option>
                <?php if (!empty($equiposDisponibles)): ?>
                    <?php foreach ($equiposDisponibles as $equipo): ?>
                        <option value="<?= htmlspecialchars($equipo, ENT_QUOTES, 'UTF-8') ?>" <?= ($equipoSeleccionado ?? '') === $equipo ? 'selected' : '' ?>>
                            <?= htmlspecialchars($equipo, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>

        <!-- Filtro por fecha -->
        <div class="filtro-grupo">
            <label for="aplicar-fecha">
                <input type="checkbox" id="aplicar-fecha" name="aplicar_fecha" value="1" <?= !empty($aplicarFecha) ? 'checked' : '' ?>>
                Por fecha
            </label>
            <input type="date" id="fecha-desde" name="fecha_desde" value="<?= htmlspecialchars($fechaDesde ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Desde">
            <input type="date" id="fecha-hasta" name="fecha_hasta" value="<?= htmlspecialchars($fechaHasta ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Hasta">
        </div>

        <!-- Botones -->
        <div class="acciones-filtro">
            <button class="buttonsubmit" type="submit">Aplicar filtros</button>
            <a class="buttonsubmit" href="index.php?controller=supervisor&action=index">Limpiar</a>
        </div>

        <!-- Mensajes de error -->
        <?php if (!empty($equipoError)): ?>
            <div class="mensaje-error"><?= htmlspecialchars($equipoError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if (!empty($fechaError)): ?>
            <div class="mensaje-error"><?= htmlspecialchars($fechaError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
    </form>
</div>
            <h3 id="titulo-filtradas">Marcas filtradas</h3>

            <div class="sv-table-wrap tabla-scroll" role="table" aria-describedby="desc-filtradas">
                <table class="user-table" aria-describedby="desc-filtradas">
                    <thead>
                        <tr>
                            <th>Funcionario</th>
                            <th>Equipo</th>
                            <th>Turno</th>
                            <th>Entrada</th>
                            <th>Salida</th>
                            <th>Descanso Entrada</th>
                            <th>Descanso Salida</th>
                            <th>Minutos Trabajados</th>
                            <th>Validación</th>
                            <th>Tipo</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($marcasFiltradas)): ?>
                            <?php foreach ($marcasFiltradas as $registro): ?>
                                <tr>
                                    <td><?= htmlspecialchars(trim(($registro['Nombre'] ?? '') . ' ' . ($registro['Apellido'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($registro['Equipo'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($registro['Turno'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($registro['FechayHora_Entrada'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($registro['FechayHora_Salida'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($registro['FechayHoraDescansoEntrada'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($registro['FechayHoraDescansoSalida'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string)($registro['MinutosTrabajados'] ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= !empty($registro['Validacion']) ? 'S&iacute;' : 'No' ?></td>
                                    <td><?= htmlspecialchars($registro['TipoDeMarca'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= isset($registro['Motivo']) && $registro['Motivo'] !== '' ? htmlspecialchars($registro['Motivo'], ENT_QUOTES, 'UTF-8') : '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" style="text-align:center;">
                                    <?php if (!empty($equipoError) || !empty($fechaError)): ?>
                                        Corrija los filtros para ver resultados.
                                    <?php elseif (!empty($filtrosAplicados)): ?>
                                        Sin resultados para los filtros seleccionados.
                                    <?php else: ?>
                                        No hay marcas registradas en la vista.
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- CARD: todas las marcas -->
        <div class="sv-card bloque-tabla-normales" aria-labelledby="titulo-todas">
            <h3 id="titulo-todas">Todas las Marcas</h3>

            <div class="sv-table-wrap tabla-scroll" role="table" aria-describedby="desc-todas">
                <table id="tabla-marcas" class="user-table">
                    <thead>
                        <tr>
                            <th>ID Marca</th>
                            <th>Entrada</th>
                            <th>Salida</th>
                            <th>Descanso Entrada</th>
                            <th>Descanso Salida</th>
                            <th>Motivo</th>
                            <th>Validación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($marcas)): ?>
                            <?php foreach ($marcas as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['ID_Marca'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= !empty($row['FechayHora_Entrada']) ? htmlspecialchars($row['FechayHora_Entrada'], ENT_QUOTES, 'UTF-8') : '-' ?></td>
                                    <td><?= !empty($row['FechayHora_Salida']) ? htmlspecialchars($row['FechayHora_Salida'], ENT_QUOTES, 'UTF-8') : '-' ?></td>
                                    <td><?= !empty($row['FechayHoraDescansoEntrada']) ? htmlspecialchars($row['FechayHoraDescansoEntrada'], ENT_QUOTES, 'UTF-8') : '-' ?></td>
                                    <td><?= !empty($row['FechayHoraDescansoSalida']) ? htmlspecialchars($row['FechayHoraDescansoSalida'], ENT_QUOTES, 'UTF-8') : '-' ?></td>
                                    <td><?= isset($row['Motivo']) && $row['Motivo'] !== '' ? htmlspecialchars($row['Motivo'], ENT_QUOTES, 'UTF-8') : '-' ?></td>
                                    <td>
                                        <?php if (!empty($row['Validacion'])): ?>
                                            S&iacute;
                                        <?php else: ?>
                                            <form action="index.php?controller=supervisor&action=validarMarca" method="post" style="display:inline;">
                                                <input type="hidden" name="id_marca" value="<?= isset($row['ID_Marca']) ? (int)$row['ID_Marca'] : 0 ?>">
                                                <button type="submit" class="buttonsubmit" style="padding:6px 10px;">Validar</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" style="text-align:center;">No hay marcas registradas</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <h3>Horas Laborales</h3>

        <div class="sv-table-wrap tabla-scroll" style="max-width:900px; margin: 0 auto; display: flex; justify-content: center;"> <!-- obligo a que centre la tabla de horas, en css esta molestando user-table todo el rato -->

           <table id="tabla-horas" class="user-table" style="margin: 0 auto; width: auto;"> <!-- lo mismo, obligo a que centre la tabla de horas, en css esta molestando user-table todo el rato -->
                <thead>
                    <tr>
                        <th>ID Marca</th>
                        <th>Horas Trabajadas</th>
                        <th>Minutos en Pausa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($marcasHoras)): ?>
                        <?php foreach ($marcasHoras as $idMarca => $valores): ?>
                            <tr>
                                <td><?= htmlspecialchars($idMarca, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars(number_format((float)($valores['DiferenciaHoras'] ?? 0), 2), ENT_QUOTES, 'UTF-8') ?></td> <!--ENT_quotes lo que hace es ignorar comillas simples y comillas dobles para evitar inyeccion sql -->
                                <td><?= htmlspecialchars(number_format((float)($valores['Tiempo_Descanso'] ?? 0), 2), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="text-align:center;">Sin datos de horas disponibles</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        </div>

    </div> <!-- end sv-top-row -->

  

</section>

<footer>
    <p>&copy; 2025. Todos los derechos reservados. Diseñado por APM® S.R.L</p>
    <div class="info-section">
        <div><strong>Dirección:</strong> Calle 1234, 99999 Montevideo, Departamento de Montevideo</div>
        <div><strong>Teléfono:</strong> 2399 9999</div>
        <div><strong>Email:</strong> correo@gmail.com</div>
    </div>
</footer> 

</body>




</html>



