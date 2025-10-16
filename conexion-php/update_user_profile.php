<?php
// update_user_profile.php

// Control de Salida
ob_start(); 

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

ini_set('display_errors', 0);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

include 'config.php'; // Incluye la conexión a la base de datos

$data = json_decode(file_get_contents('php://input'), true);

$id_usuario = isset($data['id_usuario']) ? intval($data['id_usuario']) : 0;
$nombre_completo = isset($data['nombre_completo']) ? trim($data['nombre_completo']) : '';
$email = isset($data['email']) ? trim($data['email']) : '';
$password = isset($data['password']) ? $data['password'] : '';

if ($id_usuario <= 0 || empty($nombre_completo) || empty($email)) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Faltan datos requeridos.']);
    exit;
}

// 1. Verificar si el email ya existe para otro usuario
$sqlCheckEmail = "SELECT id_usuario FROM usuarios WHERE email = ? AND id_usuario != ?";
$stmtCheckEmail = $conn->prepare($sqlCheckEmail);
$stmtCheckEmail->bind_param("si", $email, $id_usuario);
$stmtCheckEmail->execute();
$resultCheckEmail = $stmtCheckEmail->get_result();

if ($resultCheckEmail->num_rows > 0) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'El email ya está registrado para otra cuenta.']);
    $stmtCheckEmail->close();
    $conn->close();
    exit;
}
$stmtCheckEmail->close();

// 2. Preparar la consulta de actualización
$sql = "UPDATE usuarios SET nombre_completo = ?, email = ?";
$params = [$nombre_completo, $email];
$types = "ss";

// Si se proporcionó una nueva contraseña, la incluimos y la hasheamos
if (!empty($password)) {
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $sql .= ", password = ?";
    $params[] = $hashed_password;
    $types .= "s";
}

$sql .= " WHERE id_usuario = ?";
$params[] = $id_usuario;
$types .= "i";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Error al preparar la consulta: ' . $conn->error]);
    $conn->close();
    exit;
}

// Bind de los parámetros (usando la función call_user_func_array para manejar arrays)
array_unshift($params, $types);
call_user_func_array([$stmt, 'bind_param'], $params);

if ($stmt->execute()) {
    $success = true;
    $message = "Perfil actualizado exitosamente.";
} else {
    $success = false;
    $message = "Error al actualizar el perfil: " . $stmt->error;
}

$stmt->close();
$conn->close();

ob_clean();
echo json_encode(['success' => $success, 'message' => $message]);
?>