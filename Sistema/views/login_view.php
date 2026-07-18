<!-- este lo que hace es hacer que no se pueda acceder a la view sin pasar por el logueo -->
<?php
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    header("Location: ../index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Acceso seguro al sistema de gestión para administradores, supervisores y funcionarios.">
    <meta name="application-name" content="Acceso Montevideo Ciudad">
    <meta name="color-scheme" content="light dark">
    <title>Inicio de sesión</title>
    <link rel="stylesheet" href="assets/css/cindex.css">
    <script src="assets/js/scriptsP2.js" defer></script>
    <script src="assets/js/modtema.js" defer></script>
</head>
<body class="body" style="overflow: hidden;">
    

<section class="containerlog">
    <form class="formlog" action="index.php?controller=login&action=index" method="post">
        <div>
            <h2>Iniciar sesión</h2>
           <img src="https://lh3.googleusercontent.com/d/1R1FFlXkABXx3c7yFCSiwDPB0A1SfwrtZ" alt="Avatar" class="avatar">
        </div>

        <label for="ci"><b>Documento</b></label>
        <input type="text" placeholder="12345678" name="ci" id="ci" required autocomplete="off">

        <label for="psw"><b>Contraseña</b></label>
        <input type="password" placeholder="Ingrese contraseña" name="psw" id="psw" required autocomplete="off">

        <button class="buttonsubmit" type="submit">Ingresar</button>
        <button type="reset" class="buttoncancel">Cancelar</button>

        <?php if (!empty($error)): ?>
            <p style="color:red; margin-top:10px;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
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

  