<?php
// backend-php/edit_user.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'config.php';

$response = array();

$input = json_decode(file_get_contents("php://input"), true);

$userId = isset($input['id']) ? $conn->real_escape_string($input['id']) : null;
$fullName = isset($input['fullName']) ? $conn->real_escape_string($input['fullName']) : null;
$email = isset($input['email']) ? $conn->real_escape_string($input['email']) : null;
$userType = isset($input['userType']) ? $conn->real_escape_string($input['userType']) : null;
$specialtyId = isset($input['specialtyId']) ? $conn->real_escape_string($input['specialtyId']) : null;

// Validación básica
if (!$userId || !$fullName || !$email || !$userType) {
    $response['success'] = false;
    $response['message'] = "Faltan datos obligatorios para la edición.";
    echo json_encode($response);
    $conn->close();
    exit();
}

// Prepara la consulta SQL para actualizar el usuario
// Se actualizan todos los campos, incluyendo la especialidad si es relevante.
$sql = "UPDATE usuarios SET nombre_completo = ?, email = ?, tipo_usuario = ?";
$params = "sss";
$values = array(&$fullName, &$email, &$userType);

// Si el tipo de usuario es estudiante o profesor, actualiza la especialidad.
if ($userType === 'student' || $userType === 'teacher') {
    $sql .= ", id_especialidad = ?";
    $params .= "i";
    $values[] = &$specialtyId;
} else {
    // Si el usuario es admin, la especialidad se debe borrar.
    $sql .= ", id_especialidad = NULL";
}

$sql .= " WHERE id_usuario = ?";
$params .= "i";
$values[] = &$userId;


// Prepara la declaración
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    $response['success'] = false;
    $response['message'] = "Error al preparar la consulta: " . $conn->error;
    echo json_encode($response);
    $conn->close();
    exit();
}

// Enlaza los parámetros
$stmt->bind_param($params, ...$values);

// Ejecuta la consulta
if ($stmt->execute()) {
    $response['success'] = true;
    $response['message'] = "Usuario actualizado correctamente.";
} else {
    $response['success'] = false;
    $response['message'] = "Error al actualizar el usuario: " . $stmt->error;
}

$stmt->close();
$conn->close();

echo json_encode($response);
?>