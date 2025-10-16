<?php
// backend-php/get_students_for_teacher.php

// Mostrar todos los errores y advertencias de PHP (útil para depuración)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configurar los encabezados para permitir peticiones desde el frontend
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://127.0.0.1:5500'); // Reemplaza con la URL de tu frontend
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Manejar las peticiones preflight de CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'config.php';

$response = array();

// Aseguramos que el ID del profesor se reciba correctamente
$teacherId = $_GET['teacherId'] ?? null;

if (!$teacherId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de profesor no proporcionado.']);
    exit;
}

// 1. Primero, obtener el ID de especialidad del profesor
$stmt = $conn->prepare("SELECT id_especialidad FROM usuarios WHERE id_usuario = ? AND tipo_usuario = 'teacher'");
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $teacher = $result->fetch_assoc();
    $specialtyId = $teacher['id_especialidad'];

    // 2. Si se encuentra el profesor, buscamos a los estudiantes de su especialidad
    $sql = "
        SELECT 
            u.id_usuario, 
            u.nombre_completo, 
            u.email, 
            e.nombre AS nombre_especialidad
        FROM 
            usuarios u
        LEFT JOIN 
            especialidades e ON u.id_especialidad = e.id_especialidad
        WHERE
            u.tipo_usuario = 'student' AND u.id_especialidad = ?
        ORDER BY u.nombre_completo ASC
    ";

    $stmt_students = $conn->prepare($sql);
    $stmt_students->bind_param("i", $specialtyId);
    $stmt_students->execute();
    $result_students = $stmt_students->get_result();

    $students = [];
    while ($row = $result_students->fetch_assoc()) {
        $students[] = $row;
    }
    
    // Devolvemos el array de estudiantes, incluso si está vacío
    $response['success'] = true;
    $response['students'] = $students;
    $response['message'] = "Estudiantes encontrados correctamente.";
    
    $stmt_students->close();

} else {
    // Si no se encuentra al profesor, devolvemos un array de estudiantes vacío
    $response['success'] = false;
    $response['students'] = [];
    $response['message'] = "No se encontró al profesor con el ID proporcionado o no es un profesor.";
}

$stmt->close();
$conn->close();

echo json_encode($response);