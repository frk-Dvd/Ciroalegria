<?php
// backend-php/get_student_evaluations.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Ajusta esto a tu dominio si no usas 127.0.0.1:5500
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Inicia el buffer de salida para evitar errores de encabezado
ob_start(); 

include 'config.php';

$response = array();

// Verificar que se proporcionó el ID del estudiante
if (!isset($_GET['studentId']) || empty($_GET['studentId'])) {
    $response['success'] = false;
    $response['message'] = 'ID de estudiante no proporcionado.';
    ob_clean();
    echo json_encode($response);
    exit;
}

$studentId = intval($_GET['studentId']);

// 1. OBTENER INFORMACIÓN DEL ESTUDIANTE (PERFIL)
// Esto incluye la especialidad, necesaria para el JSON de respuesta.
$sqlStudent = "
    SELECT 
        u.id_usuario,
        u.nombre_completo,
        u.email,
        e.nombre AS especialidad,
        u.fecha_registro
    FROM 
        Usuarios u
    LEFT JOIN 
        Especialidades e ON u.id_especialidad = e.id_especialidad
    WHERE 
        u.id_usuario = ? AND u.tipo_usuario = 'student'
";

$stmtStudent = $conn->prepare($sqlStudent);

if (!$stmtStudent) {
    $response['success'] = false;
    $response['message'] = 'Error al preparar consulta de estudiante: ' . $conn->error;
    ob_clean();
    echo json_encode($response);
    exit;
}

$stmtStudent->bind_param("i", $studentId);
$stmtStudent->execute();
$resultStudent = $stmtStudent->get_result();

if ($resultStudent->num_rows === 0) {
    $response['success'] = false;
    $response['message'] = 'Estudiante no encontrado o ID incorrecto.';
    ob_clean();
    echo json_encode($response);
    exit;
}

$student = $resultStudent->fetch_assoc();
$stmtStudent->close();


// 2. OBTENER EVALUACIONES Y CALCULAR PROMEDIO
$sqlEvaluaciones = "
    SELECT 
        ev.id_evaluacion,
        ev.calificacion,
        ev.comentarios,
        ev.fecha_evaluacion,
        u2.nombre_completo AS nombre_profesor,    /* Nombre del profesor */
        t.nombre AS nombre_tarea                 /* Nombre de la tarea/evaluación */
    FROM 
        Evaluaciones ev
    INNER JOIN 
        Usuarios u2 ON ev.id_profesor = u2.id_usuario  /* JOIN para obtener el nombre del profesor */
    LEFT JOIN 
        Tareas t ON ev.id_tarea = t.id_tarea           /* JOIN para obtener el nombre de la tarea */
    WHERE 
        ev.id_estudiante = ?
    ORDER BY 
        ev.fecha_evaluacion DESC
";

$stmtEval = $conn->prepare($sqlEvaluaciones);

if (!$stmtEval) {
    $response['success'] = false;
    $response['message'] = 'Error al preparar consulta de evaluaciones: ' . $conn->error;
    ob_clean();
    echo json_encode($response);
    exit;
}

$stmtEval->bind_param("i", $studentId);

if ($stmtEval->execute()) {
    $resultEval = $stmtEval->get_result();
    $evaluaciones = array();
    $suma_calificaciones = 0;
    $count = 0;
    
    while ($row = $resultEval->fetch_assoc()) {
        $evaluaciones[] = array(
            'id_evaluacion' => $row['id_evaluacion'],
            'calificacion' => floatval($row['calificacion']), // Convertir a float
            'comentarios' => $row['comentarios'],
            'fecha_evaluacion' => $row['fecha_evaluacion'],
            'nombre_profesor' => $row['nombre_profesor'],
            'nombre_tarea' => $row['nombre_tarea'] // <-- NUEVO CAMPO AGREGADO
        );
        $suma_calificaciones += $row['calificacion'];
        $count++;
    }
    
    $promedio = $count > 0 ? round($suma_calificaciones / $count, 2) : 0;
    
    $response['success'] = true;
    $response['student'] = $student;
    $response['evaluaciones'] = $evaluaciones;
    $response['promedio'] = $promedio;
    
    $stmtEval->close();
} else {
    $response['success'] = false;
    $response['message'] = 'Error al ejecutar consulta de evaluaciones: ' . $stmtEval->error;
}

$conn->close();

ob_clean();
echo json_encode($response);
?>