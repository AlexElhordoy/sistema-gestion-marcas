<?php
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("Location: ../index.php");
    exit();
}
$mapTurnos = [
    '1' => 'Matutino',
    '2' => 'Vespertino',
    '3' => 'Nocturno',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="Panel del administrador para gestionar marcas y descargar reportes del personal.">
    <meta name="application-name" content="Panel Administrador - Marcas">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="color-scheme" content="light dark">
    <title>Panel Administrador - Marcas</title>
    <link rel="stylesheet" href="assets/css/cindex.css">
    <script src="assets/js/scriptsP2.js" defer></script>
    <script src="assets/js/modtema.js" defer></script>
    <script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js" defer></script>
</head>
<body>
<header class="main-header">
    <div class="logo-container">
        <img class="logohead" src="https://lh3.googleusercontent.com/d/1JXFBsznWhuHqMnUoMH07sBQKuD3sNYeW" alt="Logo APM">
    </div>
    <div class="theme-toggle theme-toggle-header">
        <label class="switch" aria-label="Cambiar modo de color">
            <input type="checkbox" id="toggle-tema">
            <span class="slider"></span>
        </label>
        <span class="theme-toggle-label" data-theme-toggle-text>Modo claro</span>
    </div>
    <h1>Panel de Administración</h1>
    <p class="subtitle">Gestión de marcas</p>
</header>

<nav>
    <div class="nav-left">
        <p class="welcome">Bienvenido, <?= htmlspecialchars($nombreUsuario) ?> <?= htmlspecialchars($apellidoUsuario) ?></p>
    </div>

    <div class="nav-center">
        <ul>
            <li class="text"><a class="buttonsubmit" href="index.php?controller=usuario&action=index">Gestión de usuarios</a></li>
            <a class="buttonsubmit" href="index.php?controller=auditoria&action=index">Ver auditoria</a>
            <li><a class="buttonsubmit" href="index.php?controller=login&action=cerrar">Cerrar sesión</a></li>
        </ul>
    </div>

    <div class="nav-right">
        <button class="buttonsubmit" type="button" id="btn-exportar-validadas">Exportar Marcas validadas a Excel</button>
        <button class="buttonsubmit" type="button" id="btn-exportar-no-validadas">Exportar Marcas NO validadas a Excel</button>
    </div>
</nav>

<section class="panel-marcas">

    <?php if (!empty($success_msg)): ?>
        <div class="success_msg"><?= htmlspecialchars($success_msg) ?></div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="error_msg"><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <?php if (!empty($esAdministrador) && !empty($marcaEditar)): ?>
        <?php
        $entradaValue = !empty($marcaEditar['FechayHora_Entrada']) ? date('Y-m-d\TH:i', strtotime($marcaEditar['FechayHora_Entrada'])) : '';
        $salidaValue = !empty($marcaEditar['FechayHora_Salida']) ? date('Y-m-d\TH:i', strtotime($marcaEditar['FechayHora_Salida'])) : '';
        $descEntradaValue = !empty($marcaEditar['FechayHoraDescansoEntrada']) ? date('Y-m-d\TH:i', strtotime($marcaEditar['FechayHoraDescansoEntrada'])) : '';
        $descSalidaValue = !empty($marcaEditar['FechayHoraDescansoSalida']) ? date('Y-m-d\TH:i', strtotime($marcaEditar['FechayHoraDescansoSalida'])) : '';
        ?>
        <div class="contenedormarca">
            
            <form class="formmarca" method="post" action="index.php?controller=MisMarcas&action=listar">
                <h2>Editar marca #<?= htmlspecialchars($marcaEditar['ID_Marca']) ?></h2>
                <input type="hidden" name="id_marca" value="<?= htmlspecialchars($marcaEditar['ID_Marca']) ?>">

                <div>
                    <label>
                        <span>ID Usuario</span>
                        <input type="text" value="<?= htmlspecialchars($marcaEditar['ID_Usuario']) ?>" readonly>
                    </label>
                    <label>
                        <span>Turno</span>
                        <input type="text" value="<?= htmlspecialchars($mapTurnos[(string)($marcaEditar['ID_Horario'] ?? '')] ?? ($marcaEditar['ID_Horario'] ?? '-')) ?>" readonly>
                    </label>
                    <label>
                        <span>Validación</span>
                        <select name="validacion">
                            <option value="0" <?= empty($marcaEditar['Validacion']) ? 'selected' : '' ?>>No</option>
                            <option value="1" <?= !empty($marcaEditar['Validacion']) ? 'selected' : '' ?>>Sí</option>
                        </select>
                    </label>
                </div>

                <div>
                    <label>
                        <span>Entrada</span>
                        <input class="aud-date" type="datetime-local" name="entrada" value="<?= htmlspecialchars($entradaValue) ?>" required>
                    </label>
                    <label>
                        <span>Salida</span>
                        <input class="aud-date" type="datetime-local" name="salida" value="<?= htmlspecialchars($salidaValue) ?>">
                    </label>
                </div>

                <div>
                    <label>
                        <span>Descanso entrada</span>
                        <input class="aud-date" type="datetime-local" name="descanso_entrada" value="<?= htmlspecialchars($descEntradaValue) ?>">
                    </label>
                    <label>
                        <span>Descanso salida</span>
                        <input class="aud-date" type="datetime-local" name="descanso_salida" value="<?= htmlspecialchars($descSalidaValue) ?>">
                    </label>
                </div>

                <label>
                    <span>Motivo</span>
                    <textarea class="textarea" name="motivo" rows="3"><?= htmlspecialchars($marcaEditar['Motivo'] ?? '') ?></textarea>
                </label>

                <div class="botones-edicion">
                    <button class="buttonsubmit" type="submit" name="guardar_edicion">Guardar</button>
                    <a class="buttonsubmit" href="index.php?controller=MisMarcas&action=listar">Cancelar</a>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="formmarca">
        <form method="post" action="index.php?controller=MisMarcas&action=listar">
            <h2>Buscar marca no validada por ID de usuario</h2>
            <input type="text" id="buscar-id-no-validadas" name="buscar_id" placeholder="Ingrese ID de usuario" value="<?= htmlspecialchars($buscar_id) ?>" required>
            <button class="buttonsubmit" type="button" id="btn-buscar-no-validadas" onclick="buscarMarcas('no-validadas')">Buscar</button>
        </form>

        <h2>Marcas a validar</h2>
        <div class="tabla-scroll">
            <table class="user-table" id="tabla-no-validadas">
                <thead>
                    <tr>
                        <th>ID Marca</th>
                        <th>ID Usuario</th>
                        <th>Nombre</th>
                        <th>Turno</th>
                        <th>Entrada</th>
                        <th>Salida</th>
                        <th>Descanso Entrada</th>
                        <th>Descanso Salida</th>
                        <th>Validación</th>
                        <?php if (!empty($esAdministrador)): ?>
                            <th>Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($marcasNoValidadas)): ?>
                        <?php foreach ($marcasNoValidadas as $marca): ?>
                            <tr>
                                <td><?= htmlspecialchars($marca['ID_Marca'] ?? $marca['id_marca'] ?? '') ?></td>
                                <td><?= htmlspecialchars($marca['ID_Usuario'] ?? $marca['id_usuario'] ?? '') ?></td>
                                <td><?= htmlspecialchars($marca['Nombre'] ?? $marca['nombre'] ?? '') ?></td>
                                <td><?= htmlspecialchars($mapTurnos[(string)($marca['ID_Horario'] ?? $marca['id_horario'] ?? '')] ?? ($marca['ID_Horario'] ?? $marca['id_horario'] ?? '-')) ?></td>
                                <td><?= htmlspecialchars($marca['FechayHora_Entrada'] ?? $marca['entrada'] ?? '') ?></td>
                                <td><?= htmlspecialchars($marca['FechayHora_Salida'] ?? $marca['salida'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($marca['FechayHoraDescansoEntrada'] ?? $marca['descanso_entrada'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($marca['FechayHoraDescansoSalida'] ?? $marca['descanso_salida'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($marca['Validacion'] ?? $marca['validacion'] ?? 0) ?></td>
                                <?php if (!empty($esAdministrador)): ?>
                                    <td>
                                        <form method="post" action="index.php?controller=MisMarcas&action=listar">
                                            <input type="hidden" name="editar_id" value="<?= htmlspecialchars($marca['ID_Marca'] ?? $marca['id_marca'] ?? 0) ?>">
                                            <button class="buttonsubmit" type="submit">Editar</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= !empty($esAdministrador) ? '10' : '9' ?>">No hay marcas a validar</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="formmarca">
        <form method="post" action="index.php?controller=MisMarcas&action=listar">
            <h2>Buscar marca validada por ID de usuario</h2>
            <input type="text" id="buscar-id-validadas" name="buscar_id" placeholder="Ingrese ID de usuario" value="<?= htmlspecialchars($buscar_id) ?>" required>
            <button class="buttonsubmit" type="button" id="btn-buscar-validadas" onclick="buscarMarcas('validadas')">Buscar</button>
        </form>

        <h2>Marcas validadas</h2>
        <div class="tabla-scroll">
            <table class="user-table" id="tabla-validadas">
                <thead>
                    <tr>
                        <th>ID Marca</th>
                        <th>ID Usuario</th>
                        <th>Nombre</th>
                        <th>Turno</th>
                        <th>Entrada</th>
                        <th>Salida</th>
                        <th>Descanso Entrada</th>
                        <th>Descanso Salida</th>
                        <th>Validación</th>
                        <?php if (!empty($esAdministrador)): ?>
                            <th>Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($marcasValidadas)): ?>
                        <?php foreach ($marcasValidadas as $marca): ?>
                            <tr>
                                <td><?= htmlspecialchars($marca['ID_Marca'] ?? $marca['id_marca'] ?? '') ?></td>
                                <td><?= htmlspecialchars($marca['ID_Usuario'] ?? $marca['id_usuario'] ?? '') ?></td>
                                <td><?= htmlspecialchars($marca['Nombre'] ?? $marca['nombre'] ?? '') ?></td>
                                <td><?= htmlspecialchars($mapTurnos[(string)($marca['ID_Horario'] ?? $marca['id_horario'] ?? '')] ?? ($marca['ID_Horario'] ?? $marca['id_horario'] ?? '-')) ?></td>
                                <td><?= htmlspecialchars($marca['FechayHora_Entrada'] ?? $marca['entrada'] ?? '') ?></td>
                                <td><?= htmlspecialchars($marca['FechayHora_Salida'] ?? $marca['salida'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($marca['FechayHoraDescansoEntrada'] ?? $marca['descanso_entrada'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($marca['FechayHoraDescansoSalida'] ?? $marca['descanso_salida'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($marca['Validacion'] ?? $marca['validacion'] ?? 1) ?></td>
                                <?php if (!empty($esAdministrador)): ?>
                                    <td>
                                        <form method="post" action="index.php?controller=MisMarcas&action=listar">
                                            <input type="hidden" name="editar_id" value="<?= htmlspecialchars($marca['ID_Marca'] ?? $marca['id_marca'] ?? 0) ?>">
                                            <button class="buttonsubmit" type="submit">Editar</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= !empty($esAdministrador) ? '10' : '9' ?>">No hay marcas validadas</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<script>
document.addEventListener("DOMContentLoaded", function () {
    var botonValidadas = document.getElementById("btn-exportar-validadas");
    var botonNoValidadas = document.getElementById("btn-exportar-no-validadas");

    function exportarTabla(idTabla, nombreArchivo) {
        var tabla = document.getElementById(idTabla);
        if (!tabla) {
            alert("No encontré la tabla " + idTabla + ", fijate el id.");
            return;
        }
        if (!window.XLSX || !XLSX.utils || !XLSX.writeFile) {
            alert("La librería XLSX no está cargada, revisalo.");
            return;
        }
        var tablaClon = tabla.cloneNode(true);

        var encabezados = tablaClon.querySelectorAll("thead tr th");
        if (encabezados.length > 0) {
            var ultimo = encabezados[encabezados.length - 1];
            if (ultimo && ultimo.textContent && ultimo.textContent.trim().toLowerCase() === "acciones") {
                ultimo.parentNode.removeChild(ultimo);

                var filasCuerpo = tablaClon.querySelectorAll("tbody tr");
                filasCuerpo.forEach(function (fila) {
                    var celdas = fila.querySelectorAll("td");
                    if (celdas.length > 0) {
                        var ultimaCelda = celdas[celdas.length - 1];
                        if (ultimaCelda) {
                            ultimaCelda.parentNode.removeChild(ultimaCelda);
                        }
                    }
                });
            }
        }

        var libro = XLSX.utils.table_to_book(tablaClon, { sheet: "Marcas" });
        XLSX.writeFile(libro, nombreArchivo);
    }

    if (botonValidadas) {
        botonValidadas.addEventListener("click", function () {
            exportarTabla("tabla-validadas", "marcas_validadas.xlsx");
        });
    }

    if (botonNoValidadas) {
        botonNoValidadas.addEventListener("click", function () {
            exportarTabla("tabla-no-validadas", "marcas_no_validadas.xlsx");
        });
    }
});
</script>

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
