<?php
// backend-php/edit_evaluacion.php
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
$calificacion = $data['calificacion'] ?? null;
$comentarios = $data['comentarios'] ?? '';

// Validar que los datos necesarios estén presentes
if (!$evaluacionId || !$calificacion) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos incompletos para actualizar la evaluación.']);
    exit;
}

// Preparar la consulta para actualizar la evaluación
$stmt = $conn->prepare("UPDATE evaluaciones SET calificacion = ?, comentarios = ? WHERE id_evaluacion = ?");
$stmt->bind_param("dsi", $calificacion, $comentarios, $evaluacionId); // 'd' para decimal, 's' para string, 'i' para integer

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        $response['success'] = true;
        $response['message'] = "Evaluación actualizada correctamente.";
    } else {
        $response['success'] = false;
        $response['message'] = "No se encontró la evaluación o no se realizaron cambios.";
    }
} else {
    $response['success'] = false;
    $response['message'] = "Error al actualizar la evaluación: " . $conn->error;
}

$stmt->close();
$conn->close();

echo json_encode($response);
?>