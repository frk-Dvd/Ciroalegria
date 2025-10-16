<?php
// get_teacher_evaluations.php

// 1. Configuración de Salida y Conexión
ob_start(); 
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// IMPORTANTE: Asegúrate de que el archivo 'config.php' esté accesible.
include 'config.php'; 

// Manejo del error de conexión
if ($conn->connect_error) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos.']);
    exit;
}

$teacherId = isset($_GET['teacherId']) ? intval($_GET['teacherId']) : 0;

if ($teacherId <= 0) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'ID de profesor no proporcionado.']);
    $conn->close();
    exit;
}

try {
    // 2. Consulta a la Base de Datos
    // Se une (JOIN) la tabla de evaluaciones (e) con la de usuarios (u) para obtener el nombre del estudiante.
    $sql = "SELECT 
                e.id_evaluacion, 
                u.nombre_completo AS student_name, 
                e.calificacion, 
                e.comentarios, 
                e.fecha_evaluacion
            FROM 
                evaluaciones e
            INNER JOIN 
                usuarios u ON e.id_estudiante = u.id_usuario
            WHERE 
                e.id_profesor = ?
            ORDER BY 
                e.fecha_evaluacion DESC";

    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception('Error al preparar la consulta: ' . $conn->error);
    }

    $stmt->bind_param("i", $teacherId);
    $stmt->execute();
    $result = $stmt->get_result();

    $evaluations = [];
    while ($row = $result->fetch_assoc()) {
        $evaluations[] = $row;
    }

    $stmt->close();
    $conn->close();

    // 3. Devolver Resultado JSON
    ob_clean();
    echo json_encode([
        'success' => true,
        'evaluations' => $evaluations
    ]);

} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
    $conn->close();
}
?>