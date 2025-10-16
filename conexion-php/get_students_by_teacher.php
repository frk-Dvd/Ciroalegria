<?php
// backend-php/get_students_by_teacher.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://127.0.0.1:5500');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'config.php';

$response = array();

// Verificar que se proporcionó el ID del profesor
if (!isset($_GET['teacherId']) || empty($_GET['teacherId'])) {
    $response['success'] = false;
    $response['message'] = 'ID de profesor no proporcionado.';
    echo json_encode($response);
    exit;
}

$teacherId = intval($_GET['teacherId']);

// Primero obtenemos la especialidad del profesor
$sqlTeacher = "SELECT id_especialidad FROM Usuarios WHERE id_usuario = ? AND tipo_usuario = 'teacher'";
$stmtTeacher = $conn->prepare($sqlTeacher);

if (!$stmtTeacher) {
    $response['success'] = false;
    $response['message'] = 'Error al preparar la consulta: ' . $conn->error;
    echo json_encode($response);
    exit;
}

$stmtTeacher->bind_param("i", $teacherId);
$stmtTeacher->execute();
$resultTeacher = $stmtTeacher->get_result();

if ($resultTeacher->num_rows === 0) {
    $response['success'] = false;
    $response['message'] = 'Profesor no encontrado o no tiene especialidad asignada.';
    echo json_encode($response);
    $stmtTeacher->close();
    $conn->close();
    exit;
}

$teacher = $resultTeacher->fetch_assoc();
$specialtyId = $teacher['id_especialidad'];
$stmtTeacher->close();

// Ahora obtenemos todos los estudiantes de esa especialidad
$sqlStudents = "
    SELECT 
        u.id_usuario,
        u.nombre_completo,
        u.email,
        e.nombre AS especialidad,
        u.fecha_registro,
        COALESCE(AVG(ev.calificacion), 0) AS promedio_calificaciones,
        COUNT(ev.id_evaluacion) AS total_evaluaciones
    FROM 
        Usuarios u
    LEFT JOIN 
        Especialidades e ON u.id_especialidad = e.id_especialidad
    LEFT JOIN 
        Evaluaciones ev ON u.id_usuario = ev.id_estudiante
    WHERE 
        u.tipo_usuario = 'student' AND u.id_especialidad = ?
    GROUP BY 
        u.id_usuario, u.nombre_completo, u.email, e.nombre, u.fecha_registro
    ORDER BY 
        u.nombre_completo ASC
";

$stmtStudents = $conn->prepare($sqlStudents);

if (!$stmtStudents) {
    $response['success'] = false;
    $response['message'] = 'Error al preparar consulta de estudiantes: ' . $conn->error;
    echo json_encode($response);
    exit;
}

$stmtStudents->bind_param("i", $specialtyId);

if ($stmtStudents->execute()) {
    $resultStudents = $stmtStudents->get_result();
    $students = array();
    
    while ($row = $resultStudents->fetch_assoc()) {
        $students[] = array(
            'id_usuario' => $row['id_usuario'],
            'nombre_completo' => $row['nombre_completo'],
            'email' => $row['email'],
            'especialidad' => $row['especialidad'],
            'fecha_registro' => $row['fecha_registro'],
            'promedio' => round($row['promedio_calificaciones'], 2),
            'total_evaluaciones' => $row['total_evaluaciones']
        );
    }
    
    $response['success'] = true;
    $response['students'] = $students;
    $response['total'] = count($students);
} else {
    $response['success'] = false;
    $response['message'] = 'Error al obtener estudiantes: ' . $stmtStudents->error;
}

$stmtStudents->close();
$conn->close();

echo json_encode($response);
?>