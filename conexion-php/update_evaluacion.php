<?php
// backend-php/update_evaluacion.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://127.0.0.1:5500');
header('Access-Control-Allow-Methods: POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'config.php';

$response = array();

// Obtener datos del cuerpo de la petición
$data = json_decode(file_get_contents('php://input'), true);

$evaluacionId = $data['evaluacionId'] ?? null;
$calificacion = $data['calificacion'] ?? null;
$comentarios = $data['comentarios'] ?? '';

// Validar datos requeridos
if (!$evaluacionId || $calificacion === null) {
    http_response_code(400);
    $response['success'] = false;
    $response['message'] = 'Datos incompletos. Se requiere ID de evaluación y calificación.';
    echo json_encode($response);
    exit;
}

// Validar rango de calificación (0-20)
if ($calificacion < 0 || $calificacion > 20) {
    http_response_code(400);
    $response['success'] = false;
    $response['message'] = 'La calificación debe estar entre 0 y 20.';
    echo json_encode($response);
    exit;
}

// Actualizar la evaluación
$sql = "UPDATE evaluaciones SET calificacion = ?, comentarios = ? WHERE id_evaluacion = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    $response['success'] = false;
    $response['message'] = 'Error al preparar la consulta: ' . $conn->error;
    echo json_encode($response);
    exit;
}

$stmt->bind_param("dsi", $calificacion, $comentarios, $evaluacionId);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        $response['success'] = true;
        $response['message'] = 'Evaluación actualizada correctamente.';
    } else {
        $response['success'] = false;
        $response['message'] = 'No se encontró la evaluación o no hubo cambios.';
    }
} else {
    http_response_code(500);
    $response['success'] = false;
    $response['message'] = 'Error al actualizar la evaluación: ' . $stmt->error;
}

$stmt->close();
$conn->close();

echo json_encode($response);
?>