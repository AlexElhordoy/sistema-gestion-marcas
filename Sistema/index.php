<?php
session_start();

require_once "conexion.php";

// Obtener controlador y acción desde la URL o usar valores por defecto
$controllerName = $_GET['controller'] ?? 'login';
$action = $_GET['action'] ?? 'index';

// Construir la ruta del archivo del controlador
$controllerFile = "controllers/" . ucfirst($controllerName) . "Controller.php";

if (file_exists($controllerFile)) {
    require_once $controllerFile;

    $className = ucfirst($controllerName) . "Controller";

    if (class_exists($className)) {
        // Algunos controladores (como LoginController) no reciben $conn en el constructor
        if ($controllerName === 'login') {
            $controller = new $className();
        } else {
            $controller = new $className($conn);
        }

        if (method_exists($controller, $action)) {
            $controller->$action();
        } else {
            echo "Acción '$action' no encontrada en $className.";
        }
    } else {
        echo "Clase '$className' no encontrada.";
    }
} else {
    echo "Controlador '$controllerFile' no encontrado.";
}

