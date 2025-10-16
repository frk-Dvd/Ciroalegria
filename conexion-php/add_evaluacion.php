<?php
// ¡NUEVA LÍNEA! Inicia el buffer de salida para capturar y limpiar errores como <br>
ob_start(); 

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// PARA DEPURACIÓN (DEBUG): Si obtuviste un Error 500, descomenta las siguientes líneas TEMPORALMENTE
// para ver el error completo. Una vez resuelto el problema, vuelve a poner el '0'.
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

include 'config.php'; // Archivo de conexión

// Leer el input JSON
$input = json_decode(file_get_contents('php://input'), true);

// Validar que se recibió JSON válido
if (json_last_error() !== JSON_ERROR_NONE) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'JSON inválido recibido']);
    exit;
}

// Extraer datos
$studentId = isset($input['studentId']) ? intval($input['studentId']) : 0;
$teacherId = isset($input['teacherId']) ? intval($input['teacherId']) : 0;
$calificacion = isset($input['calificacion']) ? floatval($input['calificacion']) : null;
$comentarios = isset($input['comentarios']) ? trim($input['comentarios']) : '';

// Validación de datos obligatorios
if ($studentId <= 0 || $teacherId <= 0 || $calificacion === null) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Datos de evaluación incompletos: estudiante, profesor y calificación son requeridos.']);
    exit;
}

// Validación de la calificación (0-20)
if ($calificacion < 0 || $calificacion > 20) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'La calificación debe estar entre 0 y 20.']);
    exit;
}

// ------------------------------------------------------------------------------------------------
// 🌟 SOLUCIÓN AL ERROR: id_tarea NO TIENE VALOR POR DEFECTO 🌟
// El campo id_tarea es OBLIGATORIO en tu base de datos, por lo que debemos incluirlo.
// ASUME que una fila con id_tarea = 1 existe en tu tabla 'Tareas'.
// CUANDO IMPLEMENTES TAREAS, esta variable debe venir del frontend.
$id_tarea = 1; 
// ------------------------------------------------------------------------------------------------


// 1. Verificar si el estudiante existe y tiene el tipo de usuario correcto
$checkStudent = $conn->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = ? AND tipo_usuario = 'student'");
if (!$checkStudent) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Error al preparar consulta de estudiante: ' . $conn->error]);
    exit;
}
$checkStudent->bind_param("i", $studentId);
$checkStudent->execute();
$resultStudent = $checkStudent->get_result();

if ($resultStudent->num_rows === 0) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'El estudiante no está registrado correctamente o no tiene el tipo de usuario correcto.']);
    exit;
}
$checkStudent->close();

// 2. Verificar si el profesor existe
$checkTeacher = $conn->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = ? AND tipo_usuario = 'teacher'");
if (!$checkTeacher) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Error al preparar consulta de profesor: ' . $conn->error]);
    exit;
}
$checkTeacher->bind_param("i", $teacherId);
$checkTeacher->execute();
$resultTeacher = $checkTeacher->get_result();

if ($resultTeacher->num_rows === 0) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'El profesor no está registrado correctamente o no tiene el tipo de usuario correcto.']);
    exit;
}
$checkTeacher->close();


// 3. Insertar evaluación (¡Consulta Corregida!)
$sql = "INSERT INTO evaluaciones (id_estudiante, id_profesor, calificacion, comentarios, fecha_evaluacion, id_tarea) 
        VALUES (?, ?, ?, ?, NOW(), ?)";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Error al preparar la consulta de inserción: ' . $conn->error]);
    exit;
}

// Vinculación de parámetros CORREGIDA: "iidsi" -> (int, int, double, string, int)
$stmt->bind_param("iidsi", $studentId, $teacherId, $calificacion, $comentarios, $id_tarea);

if ($stmt->execute()) {
    ob_clean(); // ¡Limpiamos el buffer para que solo salga el JSON!
    echo json_encode([
        'success' => true,
        'message' => 'Evaluación agregada correctamente.',
        'evaluacionId' => $conn->insert_id // Devuelve el ID de la nueva fila
    ]);
} else {
    // Si la ejecución falla (ej. por violar la UNIQUE KEY uk_estudiante_tarea)
    $errorMessage = 'Error al agregar la evaluación: ' . $stmt->error;
    
    // Si el error es por duplicidad (clave única)
    if ($conn->errno == 1062) {
        $errorMessage = 'Error: Este estudiante ya tiene una evaluación asignada a la tarea (ID: ' . $id_tarea . ').';
    }
    
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => $errorMessage
    ]);
}

$stmt->close();
$conn->close();

?>