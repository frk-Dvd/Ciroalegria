<?php
// get_student_courses.php

// Control de Salida (OBLIGATORIO)
ob_start(); 

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Desactivar errores en producción, pero puedes poner 1 para depurar (ver paso 1)
ini_set('display_errors', 0); 
error_reporting(E_ALL);

include 'config.php'; // Incluye la conexión a la base de datos

$studentId = isset($_GET['studentId']) ? intval($_GET['studentId']) : 0;

if ($studentId <= 0) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'ID de estudiante no proporcionado.']);
    exit;
}

try {
    // 1. Obtener la especialidad del estudiante
    $sqlSpecialty = "SELECT id_especialidad FROM usuarios WHERE id_usuario = ? AND tipo_usuario = 'student'";
    $stmtSpecialty = $conn->prepare($sqlSpecialty);
    $stmtSpecialty->bind_param("i", $studentId);
    $stmtSpecialty->execute();
    $resultSpecialty = $stmtSpecialty->get_result();

    if ($resultSpecialty->num_rows === 0) {
        throw new Exception("Estudiante no encontrado o no asignado a una especialidad.", 404);
    }

    $specialty = $resultSpecialty->fetch_assoc();
    $specialtyId = $specialty['id_especialidad'];
    $stmtSpecialty->close();

    // 2. Obtener los cursos (especialidades) a los que pertenece
    // Nota: Asumimos que "cursos" son las "especialidades" a las que está inscrito.
    $sql = "SELECT 
                id_especialidad, 
                nombre AS nombre_curso 
            FROM 
                especialidades 
            WHERE 
                id_especialidad = ?"; 

    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception("Error al preparar la consulta de cursos: " . $conn->error);
    }

    $stmt->bind_param("i", $specialtyId);
    $stmt->execute();
    $result = $stmt->get_result();

    $courses = [];
    while ($row = $result->fetch_assoc()) {
        $courses[] = $row;
    }

    $stmt->close();
    $conn->close();

    // 3. Devolver JSON de ÉXITO
    ob_clean();
    echo json_encode([
        'success' => true,
        'courses' => $courses,
        'count' => count($courses),
        'message' => (count($courses) > 0) ? 'Curso encontrado.' : 'No estás inscrito en ningún curso.'
    ]);
    
} catch (Exception $e) {
    // 4. Devolver JSON de ERROR
    if (isset($conn)) $conn->close();

    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Error del servidor: ' . $e->getMessage()
    ]);
    exit;
}
?>