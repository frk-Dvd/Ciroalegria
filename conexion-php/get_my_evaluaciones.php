<?php
// backend-php/get_my_evaluaciones.php
header('Content-Type: application/json');
// Ajusta 'http://127.0.0.1:5500' a tu URL de desarrollo si es necesario
header('Access-Control-Allow-Origin: http://127.0.0.1:5500'); 
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// **IMPORTANTE: INCLUIR VERIFICACIÓN DE SESIÓN/TOKEN AQUÍ**
// Por seguridad, se debe verificar que el usuario esté logueado y que su rol sea 'student'.

include 'config.php'; // Asegúrate de que este archivo contiene la conexión a la base de datos ($conn)

$response = [];

// Obtener el ID del estudiante de la URL (GET request)
// En un sistema seguro, este ID se obtendría del token/sesión, no de la URL.
$studentId = $_GET['studentId'] ?? null;

if (!$studentId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de estudiante no proporcionado.']);
    exit;
}

$sql = "
    SELECT 
        e.id_evaluacion, 
        e.calificacion, 
        e.comentarios, 
        e.fecha_evaluacion, 
        p.nombre_completo AS nombre_profesor,
        p.email AS email_profesor
    FROM 
        evaluaciones e
    JOIN 
        usuarios p ON e.id_profesor = p.id_usuario
    WHERE 
        e.id_estudiante = ?
    ORDER BY e.fecha_evaluacion DESC
";

$stmt = $conn->prepare($sql);
// 'i' indica que $studentId es un entero
$stmt->bind_param("i", $studentId); 

if ($stmt->execute()) {
    $result = $stmt->get_result();
    $evaluaciones = [];
    
    while ($row = $result->fetch_assoc()) {
        $evaluaciones[] = $row;
    }
    
    $response['success'] = true;
    $response['evaluaciones'] = $evaluaciones;
    
    echo json_encode($response);
    
} else {
    // Error al ejecutar la consulta
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Error al obtener las evaluaciones: ' . $conn->error
    ]);
}

$stmt->close();
$conn->close();
?>