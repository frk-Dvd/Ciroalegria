<?php
// Mostrar todos los errores y advertencias de PHP
error_reporting(E_ALL);
ini_set('display_errors', 1);

// backend-php/get_classes_by_teacher.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://127.0.0.1:5500'); // Ajusta esto a la URL de tu frontend
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'config.php'; // Incluimos el archivo de configuración de la base de datos

$response = array();

// Verificamos que se haya proporcionado el ID del profesor
if (!isset($_GET['id_profesor']) || empty($_GET['id_profesor'])) {
    $response['success'] = false;
    $response['message'] = 'ID de profesor no proporcionado.';
    echo json_encode($response);
    exit;
}

$id_profesor = $_GET['id_profesor'];

// Preparamos la consulta SQL para obtener las clases asignadas a este profesor
// En tu base de datos (Cirodb.sql), no veo una tabla "Clases" o "Asignaciones".
// Asumiremos que las clases están ligadas a la especialidad del profesor por ahora,
// o que se mostrarán los datos de los estudiantes/evaluaciones relacionados.
// Para este ejemplo, voy a asumir que queremos mostrar la especialidad del profesor
// y los estudiantes que pertenecen a esa especialidad como sus "clases".
// Si tienes una tabla de "Clases" diferente, ajusta esta consulta.

$sql = "
    SELECT
        u.id_usuario AS id_profesor,
        u.nombre_completo AS nombre_profesor,
        e.id_especialidad,
        e.nombre AS nombre_especialidad,
        (SELECT COUNT(s.id_usuario) FROM Usuarios s WHERE s.id_especialidad = u.id_especialidad AND s.tipo_usuario = 'student') AS total_estudiantes_especialidad
    FROM
        Usuarios u
    JOIN
        Especialidades e ON u.id_especialidad = e.id_especialidad
    WHERE
        u.id_usuario = ? AND u.tipo_usuario = 'teacher';
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    $response['success'] = false;
    $response['message'] = 'Error al preparar la consulta: ' . $conn->error;
    echo json_encode($response);
    $conn->close();
    exit;
}

$stmt->bind_param("i", $id_profesor); // 'i' porque id_profesor es un entero

if ($stmt->execute()) {
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $classes_data = $result->fetch_assoc(); // Solo esperamos una fila para el profesor y su especialidad
        $response['success'] = true;
        $response['message'] = 'Clases del profesor obtenidas correctamente.';
        $response['data'] = $classes_data; // Devolvemos los datos de la especialidad y total de estudiantes
    } else {
        $response['success'] = false;
        $response['message'] = 'No se encontraron clases para el profesor especificado o el ID no corresponde a un profesor.';
    }
} else {
    $response['success'] = false;
    $response['message'] = 'Error al ejecutar la consulta: ' . $stmt->error;
}

$stmt->close();
$conn->close();

echo json_encode($response);
?>