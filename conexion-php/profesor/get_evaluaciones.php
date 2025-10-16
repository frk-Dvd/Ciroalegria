<?php
// backend-php/get_evaluaciones.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://127.0.0.1:5500');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'config.php';

$response = [];

$teacherId = $_GET['teacherId'] ?? null;

if (!$teacherId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de profesor no proporcionado.']);
    exit;
}

// Prepara la consulta SQL para obtener las evaluaciones del profesor
// Se une con la tabla 'usuarios' para obtener el nombre del estudiante
$sql = "
    SELECT 
        e.id_evaluacion, 
        e.calificacion, 
        e.comentarios, 
        e.fecha_evaluacion, 
        u.nombre_completo AS nombre_estudiante
    FROM 
        evaluaciones e
    JOIN 
        usuarios u ON e.id_estudiante = u.id_usuario
    WHERE 
        e.id_profesor = ?
    ORDER BY e.fecha_evaluacion DESC
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al preparar la consulta: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $teacherId);

if ($stmt->execute()) {
    $result = $stmt->get_result();
    $evaluaciones = [];
    while ($row = $result->fetch_assoc()) {
        $evaluaciones[] = $row;
    }
    $response['success'] = true;
    $response['message'] = 'Evaluaciones obtenidas correctamente.';
    $response['data'] = $evaluaciones;
} else {
    http_response_code(500);
    $response['success'] = false;
    $response['message'] = 'Error al ejecutar la consulta: ' . $stmt->error;
}

$stmt->close();
$conn->close();

echo json_encode($response);
?>