<?php
// get_student_schedule.php

// 1. Control de Salida (OBLIGATORIO)
ob_start(); 

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Muestra errores SÓLO para depuración (desactivar en producción)
ini_set('display_errors', 0); // Vuelve a 0 una vez que se corrija el error
error_reporting(E_ALL);

include 'config.php'; // Incluye la conexión a la base de datos

$studentId = isset($_GET['studentId']) ? intval($_GET['studentId']) : 0;

if ($studentId <= 0) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'ID de estudiante no proporcionado.']);
    exit;
}

// 2. Obtener el horario basado en la especialidad del estudiante
try {
    // A. Obtener la especialidad del estudiante (asumimos que 'id_especialidad' es la clave)
    $sqlSpecialty = "SELECT id_especialidad FROM usuarios WHERE id_usuario = ?";
    $stmtSpecialty = $conn->prepare($sqlSpecialty);
    $stmtSpecialty->bind_param("i", $studentId);
    $stmtSpecialty->execute();
    $resultSpecialty = $stmtSpecialty->get_result();

    if ($resultSpecialty->num_rows === 0) {
        throw new Exception("Estudiante no encontrado.", 404);
    }

    $specialty = $resultSpecialty->fetch_assoc();
    $specialtyId = $specialty['id_especialidad'];
    $stmtSpecialty->close();

    // B. Obtener el horario para esa especialidad
    $sql = "SELECT 
                e.nombre AS curso,
                h.dia,
                h.hora_inicio,
                h.hora_fin
            FROM 
                horarios h
            INNER JOIN 
                especialidades e ON h.id_especialidad = e.id_especialidad
            WHERE 
                h.id_especialidad = ?
            ORDER BY 
                FIELD(h.dia, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'), 
                h.hora_inicio ASC";

    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception("Error al preparar la consulta de horario: " . $conn->error);
    }

    $stmt->bind_param("i", $specialtyId);
    $stmt->execute();
    $result = $stmt->get_result();

    $schedule = [];
    while ($row = $result->fetch_assoc()) {
        $schedule[] = $row;
    }

    $stmt->close();
    $conn->close();

    // 3. Devolver JSON de ÉXITO
    ob_clean();
    echo json_encode([
        'success' => true,
        'schedule' => $schedule,
        'count' => count($schedule),
        'message' => (count($schedule) > 0) ? 'Horario cargado exitosamente.' : 'No se encontró horario para tu especialidad.'
    ]);
    
} catch (Exception $e) {
    // 4. Devolver JSON de ERROR
    // Aseguramos que la base de datos se cierre en caso de error
    if (isset($conn)) $conn->close();

    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Error del servidor: ' . $e->getMessage()
    ]);
    exit;
}
?>