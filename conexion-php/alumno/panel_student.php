<?php
// backend-php/panel_student.php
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

$studentId = $_GET['studentId'] ?? '';

if (empty($studentId)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de estudiante no proporcionado.']);
    exit;
}

// 1. Obtener la información del estudiante y su especialidad
$stmt = $conn->prepare("SELECT u.id_usuario, u.nombre_completo, u.email, e.nombre AS nombre_especialidad FROM usuarios u LEFT JOIN especialidades e ON u.id_especialidad = e.id_especialidad WHERE u.id_usuario = ? AND u.tipo_usuario = 'student'");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$result = $stmt->get_result();
$student_info = $result->fetch_assoc();
$stmt->close();

if (!$student_info) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Estudiante no encontrado.']);
    exit;
}

// 2. Obtener las evaluaciones de este estudiante
$stmt = $conn->prepare("SELECT e.calificacion, e.comentarios, e.fecha_evaluacion, u.nombre_completo AS nombre_profesor FROM evaluaciones e JOIN usuarios u ON e.id_profesor = u.id_usuario WHERE e.id_estudiante = ? ORDER BY e.fecha_evaluacion DESC");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$result = $stmt->get_result();

$evaluaciones = [];
while ($row = $result->fetch_assoc()) {
    $evaluaciones[] = $row;
}
$stmt->close();
$conn->close();

$response['success'] = true;
$response['studentInfo'] = $student_info;
$response['evaluaciones'] = $evaluaciones;

echo json_encode($response);
?>