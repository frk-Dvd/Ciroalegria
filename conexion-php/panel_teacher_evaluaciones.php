<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CETPRO - Evaluaciones del Profesor</title>
    <link rel="stylesheet" href="styles.css"> <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
        }
        .table-responsive {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #007bff;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>

<div class="container">
    <h2><i class="fas fa-chart-line"></i> Evaluaciones de los Estudiantes</h2>
    
    <div class="table-responsive">
        <table id="evaluationsTable">
            <thead>
                <tr>
                    <th>Estudiante</th>
                    <th>Calificación</th>
                    <th>Comentarios</th>
                    <th>Fecha</th>
                </tr>
            </thead>
            <tbody id="evaluationsTableBody">
                </tbody>
        </table>
    </div>
</div>

<script>
    const API_BASE_URL = 'http://localhost/Frank-David-Escobedo/Ciroalegria/conexion-php'; // Ajusta la ruta a tu API de backend

    async function fetchAndDisplayEvaluationsForTeacher(teacherId) {
        if (!teacherId) {
            console.error("ID de profesor no proporcionado para buscar evaluaciones.");
            return;
        }

        try {
            const response = await fetch(`${API_BASE_URL}/get_evaluaciones.php?teacherId=${teacherId}`);
            const data = await response.json();

            const tableBody = document.getElementById('evaluationsTableBody');
            tableBody.innerHTML = ''; // Limpiar la tabla antes de agregar nuevos datos

            if (data.success && data.evaluaciones) {
                if (data.evaluaciones.length > 0) {
                    data.evaluaciones.forEach(evaluacion => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${evaluacion.nombre_estudiante}</td>
                            <td>${evaluacion.calificacion}</td>
                            <td>${evaluacion.comentarios}</td>
                            <td>${new Date(evaluacion.fecha_evaluacion).toLocaleDateString()}</td>
                        `;
                        tableBody.appendChild(row);
                    });
                } else {
                    tableBody.innerHTML = '<tr><td colspan="4">No se encontraron evaluaciones para este profesor.</td></tr>';
                }
            } else {
                console.error("Error al obtener evaluaciones:", data.message);
                tableBody.innerHTML = '<tr><td colspan="4">Error al cargar las evaluaciones. Inténtelo de nuevo más tarde.</td></tr>';
            }
        } catch (error) {
            console.error('Error al obtener evaluaciones:', error);
            document.getElementById('evaluationsTableBody').innerHTML = '<tr><td colspan="4">Error de conexión con el servidor.</td></tr>';
        }
    }

    // Aquí, debes reemplazar '1' con el ID del profesor actual, obtenido de tu sesión de inicio de sesión.
    // Este es solo un ejemplo para que puedas probar el archivo.
    const currentTeacherId = 8; 
    fetchAndDisplayEvaluationsForTeacher(currentTeacherId);
</script>

</body>
</html>