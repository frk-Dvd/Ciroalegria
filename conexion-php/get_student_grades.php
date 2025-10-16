<?php
// Configuración para devolver JSON
header('Content-Type: application/json');

// ASEGÚRATE DE INCLUIR TU ARCHIVO DE CONEXIÓN REAL AQUÍ
require_once 'config.php'; // Cambia 'db_connection.php' por el nombre de tu archivo

$response = array('success' => false, 'grades' => [], 'message' => 'ID de estudiante no proporcionado.');

if (isset($_GET['student_id'])) {
    $student_id = $_GET['student_id'];

    if (!$conn) {
        $response['message'] = 'Error de conexión a la base de datos.';
        echo json_encode($response);
        exit;
    }

    try {
        // Consulta SQL para obtener todas las evaluaciones de un estudiante
        // Hacemos JOIN con Tareas para obtener el nombre de la tarea y con Usuarios para el nombre del profesor.
        // NOTA: Asumo que la columna 'modulo' o 'curso' la obtendrás de la tabla Tareas o de una tabla Modulos/Cursos relacionada con Tareas. 
        // Si tienes una tabla Modulos, necesitarías un JOIN adicional. Aquí se asume que el nombre del módulo/curso está en la tabla Tareas o que es un dato que sabes relacionar.
        
        // EJEMPLO DE CONSULTA COMPLETA
        $sql = "
            SELECT 
                E.calificacion,
                E.comentarios,
                E.fecha_evaluacion,
                T.titulo AS nombre_tarea,
                T.modulo AS nombre_curso,  -- Asumiendo que Tareas tiene una columna 'modulo' o 'curso'
                P.nombre_completo AS nombre_profesor
            FROM 
                Evaluaciones E
            JOIN 
                Tareas T ON E.id_tarea = T.id_tarea
            JOIN 
                Usuarios P ON E.id_profesor = P.id_usuario
            WHERE 
                E.id_estudiante = ?
            ORDER BY 
                E.fecha_evaluacion DESC
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $grades = [];
        while ($row = $result->fetch_assoc()) {
            $grades[] = $row;
        }

        $stmt->close();
        
        $response['success'] = true;
        $response['grades'] = $grades;
        $response['message'] = 'Calificaciones obtenidas exitosamente.';

    } catch (Exception $e) {
        $response['message'] = 'Error al ejecutar la consulta: ' . $e->getMessage();
    }
}

echo json_encode($response);
?>