<?php
// Ejemplo para get_evaluaciones.php
ob_start(); // Inicia el buffer

header('Content-Type: application/json');
// ... (otros headers)

include 'config.php';

// Obtener el teacherId del URL (ej: get_evaluaciones.php?teacherId=X)
$teacherId = isset($_GET['teacherId']) ? intval($_GET['teacherId']) : 0;

if ($teacherId <= 0) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'ID de profesor no válido.']);
    exit;
}

// Lógica de consulta SQL
$sql = "SELECT e.*, u.nombre_completo AS nombre_estudiante 
        FROM evaluaciones e
        JOIN usuarios u ON e.id_estudiante = u.id_usuario
        WHERE e.id_profesor = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$result = $stmt->get_result();
$evaluaciones = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
$conn->close();

ob_clean(); // ¡Limpiamos el buffer para asegurar que solo salga el JSON!
echo json_encode([
    'success' => true,
    'evaluaciones' => $evaluaciones
]);