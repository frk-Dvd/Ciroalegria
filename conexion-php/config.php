<?php
// config.php

// Define las constantes de conexión (Asegúrate de que estos valores sean correctos)
define('DB_HOST', 'localhost');
define('DB_USER', 'root'); // <--- ¡VERIFICA ESTOS DATOS!
define('DB_PASSWORD', ''); // <--- ¡VERIFICA ESTOS DATOS!
define('DB_NAME', 'cetpro_db'); // <--- ¡VERIFICA ESTOS DATOS!

// Crear conexión
$conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);

// Verificar conexión (Manejo de errores JSON)
if ($conn->connect_error) {
    // Si hay un error, limpia cualquier buffer y devuelve JSON de error
    if (ob_get_level() > 0) {
        ob_clean(); 
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error al conectar con la base de datos: ' . $conn->connect_error]);
    exit();
}

// Opcional: Establecer el juego de caracteres
$conn->set_charset("utf8mb4");

// La variable $conn es ahora accesible para otros scripts.
?>