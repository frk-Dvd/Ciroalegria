<?php
// backend-php/edit_user.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://127.0.0.1:5500');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'config.php';

$response = [];

// Obtener datos del JSON enviado desde el frontend
$data = json_decode(file_get_contents('php://input'), true);

$userId = $data['id'] ?? null;
$fullName = $data['fullName'] ?? null;
$email = $data['email'] ?? null;
$userType = $data['userType'] ?? null;
$specialtyId = $data['specialtyId'] ?? null;
$password = $data['password'] ?? null; // Contraseña opcional

// ✅ VALIDACIÓN: Campos obligatorios
if (!$userId || !$fullName || !$email || !$userType) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => 'Datos incompletos. Se requiere: ID, nombre, email y tipo de usuario.'
    ]);
    exit;
}

// ✅ VALIDACIÓN: Si es estudiante o profesor, la especialidad es obligatoria
if (($userType === 'student' || $userType === 'teacher') && !$specialtyId) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => 'La especialidad es obligatoria para estudiantes y profesores.'
    ]);
    exit;
}

// ✅ PREPARAR LA CONSULTA SQL
// Si hay contraseña nueva, actualizarla también
if (!empty($password)) {
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("
        UPDATE usuarios 
        SET nombre_completo = ?, 
            email = ?, 
            tipo_usuario = ?, 
            id_especialidad = ?,
            password = ?
        WHERE id_usuario = ?
    ");
    
    if (!$stmt) {
        http_response_code(500);
        echo json_encode([
            'success' => false, 
            'message' => 'Error al preparar la consulta: ' . $conn->error
        ]);
        exit;
    }
    
    $stmt->bind_param("sssisi", $fullName, $email, $userType, $specialtyId, $hashedPassword, $userId);
    
} else {
    // Sin contraseña nueva
    $stmt = $conn->prepare("
        UPDATE usuarios 
        SET nombre_completo = ?, 
            email = ?, 
            tipo_usuario = ?, 
            id_especialidad = ?
        WHERE id_usuario = ?
    ");
    
    if (!$stmt) {
        http_response_code(500);
        echo json_encode([
            'success' => false, 
            'message' => 'Error al preparar la consulta: ' . $conn->error
        ]);
        exit;
    }
    
    $stmt->bind_param("sssii", $fullName, $email, $userType, $specialtyId, $userId);
}

// ✅ EJECUTAR LA CONSULTA
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        $response['success'] = true;
        $response['message'] = "Usuario actualizado correctamente.";
    } else {
        // No hubo cambios (los datos eran iguales)
        $response['success'] = true;
        $response['message'] = "No se realizaron cambios (los datos son idénticos).";
    }
} else {
    http_response_code(500);
    $response['success'] = false;
    $response['message'] = "Error al actualizar el usuario: " . $stmt->error;
}

$stmt->close();
$conn->close();

echo json_encode($response);
?>