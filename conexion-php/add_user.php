<?php
// Mostrar todos los errores y advertencias de PHP
error_reporting(E_ALL);
ini_set('display_errors', 1);


// backend-php/add_user.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://127.0.0.1:5500');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
http_response_code(200);
exit();
}

include 'config.php';

$response = array();

$data = json_decode(file_get_contents('php://input'), true);

$nombre_completo = $data['nombre_completo'] ?? '';
$email = $data['email'] ?? '';
$password = $data['password'] ?? '';
$tipo_usuario = $data['tipo_usuario'] ?? '';
$id_especialidad = $data['id_especialidad'] ?? null;

// Validación básica de los datos recibidos
if (empty($nombre_completo) || empty($email) || empty($password) || empty($tipo_usuario)) {
$response['success'] = false;
$response['message'] = 'Por favor, completa todos los campos obligatorios.';
echo json_encode($response);
exit;
}

// Validación de tipo de usuario para especialidad
if (($tipo_usuario === 'student' || $tipo_usuario === 'teacher') && empty($id_especialidad)) {
$response['success'] = false;
$response['message'] = 'Por favor, selecciona una especialidad para el estudiante/profesor.';
echo json_encode($response);
exit;
}

// --- NUEVO CÓDIGO PARA VERIFICAR EMAIL DUPLICADO ---
// Preparamos la consulta para verificar si el email ya existe
$check_email_sql = "SELECT id_usuario FROM usuarios WHERE email = ?";
$check_email_stmt = $conn->prepare($check_email_sql);
$check_email_stmt->bind_param("s", $email);
$check_email_stmt->execute();
$check_email_stmt->store_result();

if ($check_email_stmt->num_rows > 0) {
// Si el email ya existe, devolvemos un error
$response['success'] = false;
$response['message'] = 'El correo electrónico ya está registrado. Por favor, usa otro.';
echo json_encode($response);
$check_email_stmt->close();
$conn->close();
exit;
}
$check_email_stmt->close();
// --- FIN DEL NUEVO CÓDIGO ---


// Hashear la contraseña antes de guardarla
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Preparar la consulta SQL para insertar un nuevo usuario
$sql = "INSERT INTO usuarios (nombre_completo, email, password_hash, tipo_usuario, id_especialidad) VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssss", $nombre_completo, $email, $password_hash, $tipo_usuario, $id_especialidad);

if ($stmt->execute()) {
$response['success'] = true;
$response['message'] = "Usuario creado correctamente.";
} else {
    // Si hay un error en la ejecución (aparte del duplicado, que ya lo manejamos)
$response['success'] = false;
$response['message'] = "Error al crear el usuario: " . $stmt->error;
}

$stmt->close();
$conn->close();

echo json_encode($response);
?>