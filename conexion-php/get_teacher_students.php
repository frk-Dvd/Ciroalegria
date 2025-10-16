<?php
// get_teacher_students.php
ob_start(); 
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
ini_set('display_errors', 0); // Mantenemos en 0 en producción
error_reporting(E_ALL);

// Si config.php falla, ya devolverá un JSON de error y hará exit().
include 'config.php'; 

// Si el script llega aquí y $conn falló en config.php, el script ya debería haber salido. 
// Pero para mayor seguridad, envolvemos la lógica en un try/catch.
try {
    $teacherId = isset($_GET['teacherId']) ? intval($_GET['teacherId']) : 0;

    if ($teacherId <= 0) {
        throw new Exception('ID de profesor no proporcionado.');
    }

    // 1. Obtener la especialidad del profesor
    $sqlTeacher = "SELECT id_especialidad FROM usuarios WHERE id_usuario = ? AND tipo_usuario = 'teacher'";
    $stmtTeacher = $conn->prepare($sqlTeacher);

    if (!$stmtTeacher) {
        throw new Exception('Error al preparar consulta del profesor: ' . $conn->error);
    }

    $stmtTeacher->bind_param("i", $teacherId);
    $stmtTeacher->execute();
    $resultTeacher = $stmtTeacher->get_result();

    if ($resultTeacher->num_rows === 0) {
        throw new Exception('Profesor no encontrado o no tiene especialidad asignada.');
    }

    $teacher = $resultTeacher->fetch_assoc();
    $teacherSpecialtyId = $teacher['id_especialidad'];
    $stmtTeacher->close();

    // 2. Obtener estudiantes de la misma especialidad
    $sql = "SELECT 
                u.id_usuario, 
                u.nombre_completo, 
                u.email, 
                e.nombre as especialidad
            FROM 
                usuarios u
            INNER JOIN 
                especialidades e ON u.id_especialidad = e.id_especialidad
            WHERE 
                u.id_especialidad = ? 
                AND u.tipo_usuario = 'student'
            ORDER BY 
                u.nombre_completo ASC";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception('Error al preparar la consulta de estudiantes: ' . $conn->error);
    }

    $stmt->bind_param("i", $teacherSpecialtyId);
    $stmt->execute();
    $result = $stmt->get_result();

    $students = [];
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }

    $stmt->close();
    $conn->close();

    ob_clean();
    echo json_encode([
        'success' => true,
        'students' => $students,
        'count' => count($students)
    ]);

} catch (Exception $e) {
    if (isset($conn) && $conn) $conn->close();
    ob_clean();
    echo json_encode([
        'success' => false, 
        'message' => 'Error del servidor: ' . $e->getMessage()
    ]);
    exit;
}
?>