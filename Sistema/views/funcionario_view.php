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
    <meta name="description" content="Panel del funcionario para consultar marcas personales, horarios y gestionar novedades.">
    <meta name="application-name" content="Panel Funcionario">
    <meta name="color-scheme" content="light dark">
    <title>Panel Funcionario</title>
    <link rel="stylesheet" href="assets/css/cindex.css">
    <!-- Lo dejo relativo como en los otros paneles así el js carga también acá -->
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
  <h1>Panel de Funcionario</h1>
  <p class="subtitle">Gestión de marcas y horas laborales</p>
</header>

<nav>
    <div class="nav-left">
        <p class="welcome">Bienvenido, <?= htmlspecialchars($nombreUsuario) ?> <?= htmlspecialchars($apellidoUsuario) ?></p>
    </div>

    <div class="nav-center">
        <ul>
            <li><a class="buttonsubmit" href="index.php?controller=login&action=cerrar">Cerrar sesión</a></li>
        </ul>
    </div>

    <div class="nav-right">
        
        <?php if (!empty($success_msg)): ?>
            <span class="success_msg"><?= htmlspecialchars($success_msg) ?></span>
        <?php endif; ?>
        <?php if (!empty($error_msg)): ?>
            <span class="error_msg"><?= htmlspecialchars($error_msg) ?></span>
        <?php endif; ?>
    </div>
</nav>

<section class="funcionariocontainer">

    <!-- Panel izquierdo - botones -->
    <div class="formulario">
        <h2 style="text-align:center;">Acciones</h2>
        <form action="index.php?controller=funcionario&action=iniciarDescanso" method="post">
            <button class="buttonsubmit" type="submit" <?= $puedeIniciarDescanso ? '' : 'disabled' ?>>Iniciar Descanso</button>
        </form>
        <form action="index.php?controller=funcionario&action=finalizarDescanso" method="post">
            <button class="buttonsubmit" type="submit" <?= $puedeFinalizarDescanso ? '' : 'disabled' ?>>Finalizar Descanso</button>
        </form>
        <!-- Podés agregar más botones aquí -->
    </div>

    <!-- Panel central - tabla de marcas -->
    <div class="formmarca">
        <h2 style="text-align:center; margin-bottom:20px;">Tus Marcas</h2>
        <table class="user-table">
            <thead>
                <tr>
                    <th>ID Marca</th>
                    <th>Entrada</th>
                    <th>Salida</th>
                    <th>Descanso Entrada</th>
                    <th>Descanso Salida</th>
                    <th>Validación</th>
                    <th>Motivo</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($marcas)): ?>
                    <?php foreach ($marcas as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['ID_Marca']) ?></td>
                            <td><?= htmlspecialchars($row['FechayHora_Entrada']) ?></td>
                            <td><?= !empty($row['FechayHora_Salida']) ? htmlspecialchars($row['FechayHora_Salida']) : '-' ?></td>
                            <td><?= !empty($row['FechayHoraDescansoEntrada']) ? htmlspecialchars($row['FechayHoraDescansoEntrada']) : '-' ?></td>
                            <td><?= !empty($row['FechayHoraDescansoSalida']) ? htmlspecialchars($row['FechayHoraDescansoSalida']) : '-' ?></td>
                            <td><?= !empty($row['Validacion']) ? 'Sí' : 'No' ?></td>
                            <td><?= isset($row['Motivo']) && $row['Motivo'] !== '' ? htmlspecialchars($row['Motivo']) : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center;">No hay marcas registradas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Panel derecho - horas laborales -->
    <div class="formmarca">
        <h2 style="text-align:center; margin-bottom:20px;">Horas Laborales</h2>
        <table class="user-table">
            <thead>
                <tr>
                    <th>ID Marca</th>
                    <th>Horas Trabajadas</th>
                    <th>Descanso Total</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($marcasHoras)): ?>
                    <?php foreach ($marcasHoras as $idMarca => $valores): ?>
                        <tr>
                            <td><?= htmlspecialchars($idMarca) ?></td>
                            <td><?= htmlspecialchars(number_format($valores['DiferenciaHoras'] ?? 0, 2)) ?></td>
                            <td><?= htmlspecialchars(number_format($valores['Tiempo_Descanso'] ?? 0, 2)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3" style="text-align:center;">No hay datos de horas disponibles.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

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


