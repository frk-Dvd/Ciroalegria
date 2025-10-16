<?php
// backend-php/get_specialties.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include '../config.php'; // Corregido: La ruta ahora es correcta

$response = array();
$specialties = array();

// Consulta para obtener todas las especialidades de la tabla
$sql = "SELECT id_especialidad, nombre FROM especialidades ORDER BY nombre ASC";
$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $specialties[] = $row;
    }
    $response['success'] = true;
    $response['specialties'] = $specialties;
} else {
    $response['success'] = false;
    $response['message'] = "Error al obtener las especialidades: " . $conn->error;
}

$conn->close();
echo json_encode($response);
?>