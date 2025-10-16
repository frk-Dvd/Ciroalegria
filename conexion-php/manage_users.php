<?php
// Configuración y conexión a la base de datos
header('Content-Type: application/json');

// Asumiendo que tienes un archivo de conexión a la base de datos
// ASEGÚRATE DE INCLUIR TU ARCHIVO DE CONEXIÓN REAL AQUÍ
require_once 'config.php'; // Cambia 'db_connection.php' por el nombre de tu archivo de conexión

$response = array('success' => false, 'message' => 'Solicitud no válida.');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    switch ($action) {
        // ... Otros casos como 'add_user', 'edit_user', etc. ...

        case 'update_student_profile':
            if (isset($_POST['id_usuario'], $_POST['nombre_completo'], $_POST['email'])) {
                
                $id_usuario = $_POST['id_usuario'];
                $nombre_completo = $_POST['nombre_completo'];
                $email = $_POST['email'];
                $password = $_POST['password'] ?? null; // Contraseña es opcional
                
                // Conexión a la base de datos (usando $conn de tu archivo de conexión)
                if (!$conn) {
                    $response['message'] = 'Error de conexión a la base de datos.';
                    break;
                }

                try {
                    // Preparar la consulta SQL
                    $sql_params = [$nombre_completo, $email];
                    $sql = "UPDATE Usuarios SET nombre_completo = ?, email = ?";
                    
                    if (!empty($password)) {
                        // Si se proporciona una nueva contraseña, la hasheamos y la incluimos
                        $password_hash = password_hash($password, PASSWORD_DEFAULT);
                        $sql .= ", password_hash = ?";
                        $sql_params[] = $password_hash;
                    }
                    
                    $sql .= " WHERE id_usuario = ?";
                    $sql_params[] = $id_usuario;

                    $stmt = $conn->prepare($sql);
                    
                    // Ejecutar la consulta
                    if ($stmt->execute($sql_params)) {
                        if ($stmt->affected_rows > 0) {
                            $response['success'] = true;
                            $response['message'] = 'Perfil actualizado exitosamente.';
                        } else {
                            // Esto puede suceder si los datos no cambiaron
                            $response['success'] = true; 
                            $response['message'] = 'Datos sin cambios.';
                        }
                    } else {
                        $response['message'] = 'Error al ejecutar la actualización: ' . $stmt->error;
                    }

                    $stmt->close();
                } catch (Exception $e) {
                    $response['message'] = 'Error en la base de datos: ' . $e->getMessage();
                }

            } else {
                $response['message'] = 'Faltan campos requeridos para actualizar el perfil.';
            }
            break;

        default:
            $response['message'] = 'Acción desconocida.';
            break;
    }
}

// Devuelve la respuesta como JSON
echo json_encode($response);
?>