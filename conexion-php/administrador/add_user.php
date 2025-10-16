<?php
// administrador/add_user.php - CORREGIDO
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://127.0.0.1:5500');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// CORREGIR: La ruta debe incluir '../' si está en la carpeta administrador/
include '../config.php';

$response = array();
$data = json_decode(file_get_contents('php://input'), true);

// Validar que se recibieron datos
if (!$data) {
    $response['success'] = false;
    $response['message'] = 'No se recibieron datos válidos.';
    echo json_encode($response);
    exit;
}

$nombre_completo = $data['nombre_completo'] ?? '';
$email           = $data['email'] ?? '';
$password        = $data['password'] ?? '';
$tipo_usuario    = $data['tipo_usuario'] ?? '';
$id_especialidad = $data['id_especialidad'] ?? null;

// Validación básica
if (empty($nombre_completo) || empty($email) || empty($password) || empty($tipo_usuario)) {
    $response['success'] = false;
    $response['message'] = 'Por favor, completa todos los campos obligatorios.';
    echo json_encode($response);
    exit;
}

// Validación de email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $response['success'] = false;
    $response['message'] = 'El formato del email no es válido.';
    echo json_encode($response);
    exit;
}

// Validación de contraseña
if (strlen($password) < 6) {
    $response['success'] = false;
    $response['message'] = 'La contraseña debe tener al menos 6 caracteres.';
    echo json_encode($response);
    exit;
}

// Validar especialidad para estudiantes y profesores
if (($tipo_usuario === 'student' || $tipo_usuario === 'teacher') && empty($id_especialidad)) {
    $response['success'] = false;
    $response['message'] = 'Debe seleccionar una especialidad para estudiantes y profesores.';
    echo json_encode($response);
    exit;
}

// Verificar email duplicado
$check_email_sql = "SELECT id_usuario FROM usuarios WHERE email = ?";
$check_email_stmt = $conn->prepare($check_email_sql);

if (!$check_email_stmt) {
    $response['success'] = false;
    $response['message'] = 'Error en la preparación de la consulta: ' . $conn->error;
    echo json_encode($response);
    exit;
}

$check_email_stmt->bind_param("s", $email);
$check_email_stmt->execute();
$check_email_stmt->store_result();

if ($check_email_stmt->num_rows > 0) {
    $response['success'] = false;
    $response['message'] = 'El correo electrónico ya está registrado.';
    echo json_encode($response);
    $check_email_stmt->close();
    $conn->close();
    exit;
}
$check_email_stmt->close();

// Hashear contraseña
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Preparar la consulta de inserción
if ($tipo_usuario === 'admin') {
    $sql = "INSERT INTO usuarios (nombre_completo, email, password_hash, tipo_usuario) 
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $response['success'] = false;
        $response['message'] = 'Error en la preparación de la consulta: ' . $conn->error;
        echo json_encode($response);
        exit;
    }
    $stmt->bind_param("ssss", $nombre_completo, $email, $password_hash, $tipo_usuario);
} else {
    $sql = "INSERT INTO usuarios (nombre_completo, email, password_hash, tipo_usuario, id_especialidad) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $response['success'] = false;
        $response['message'] = 'Error en la preparación de la consulta: ' . $conn->error;
        echo json_encode($response);
        exit;
    }
    $stmt->bind_param("ssssi", $nombre_completo, $email, $password_hash, $tipo_usuario, $id_especialidad);
}

if ($stmt->execute()) {
    $response['success'] = true;
    $response['message'] = 'Usuario agregado exitosamente.';
    $response['user_id'] = $conn->insert_id;
} else {
    $response['success'] = false;
    $response['message'] = 'Error al agregar usuario: ' . $stmt->error;
}

$stmt->close();
$conn->close();
echo json_encode($response);
?>