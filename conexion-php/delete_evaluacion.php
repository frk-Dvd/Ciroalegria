<?php
// backend-php/delete_evaluacion.php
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

$data = json_decode(file_get_contents('php://input'), true);

$evaluacionId = $data['evaluacionId'] ?? null;

// Validar que el ID esté presente
if (!$evaluacionId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de evaluación no proporcionado.']);
    exit;
}

// Preparar la consulta para eliminar la evaluación
$stmt = $conn->prepare("DELETE FROM evaluaciones WHERE id_evaluacion = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al preparar la consulta: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $evaluacionId);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        $response['success'] = true;
        $response['message'] = "Evaluación eliminada correctamente.";
    } else {
        $response['success'] = false;
        $response['message'] = "No se encontró una evaluación con el ID proporcionado.";
    }
} else {
    http_response_code(500);
    $response['success'] = false;
    $response['message'] = "Error al eliminar la evaluación: " . $stmt->error;
}

$stmt->close();
$conn->close();

echo json_encode($response);
?>