<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel del Profesor - CETPRO Ciro Alegría</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>

    <div class="panel-container">
        <header class="panel-header">
            <h1 id="welcomeMessage">Bienvenido, Profesor(a)</h1>
            <nav class="panel-nav">
                <button class="btn btn-panel" onclick="showTeacherStudents()">
                    <i class="fas fa-users"></i> Ver Clases
                </button>
                <button class="btn btn-panel" onclick="showTeacherEvaluations()">
                    <i class="fas fa-clipboard-list"></i> Ver Evaluaciones
                </button>
                <button class="btn btn-panel" onclick="openModal('addEvaluationModal')">
                    <i class="fas fa-plus-circle"></i> Agregar Evaluación
                </button>
                <button id="logoutBtn" class="btn btn-panel btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </button>
            </nav>
        </header>

        <main class="panel-main">
            <section id="contenedor-clases" class="content-section" style="display: none;">
                <h2><i class="fas fa-users"></i> Mis Clases</h2>
                </section>

            <section id="contenedor-evaluaciones" class="content-section" style="display: none;">
                <h2><i class="fas fa-clipboard-list"></i> Mis Evaluaciones</h2>
                <div class="table-container">
                    <table class="data-table">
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
            </section>
        </main>
    </div>

    <div id="addEvaluationModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addEvaluationModal')">&times;</span>
            <h2><i class="fas fa-plus-circle"></i> Agregar Evaluación</h2>
            <div class="success-message" id="addEvaluationSuccess"></div>
            <div class="error-message" id="addEvaluationError"></div>
            <form id="addEvaluationForm">
                <div class="form-group">
                    <label for="studentSelect">Estudiante:</label>
                    <select id="studentSelect" required></select>
                </div>
                <div class="form-group">
                    <label for="calificacionInput">Calificación (0-20):</label>
                    <input type="number" id="calificacionInput" min="0" max="20" step="0.5" required>
                </div>
                <div class="form-group">
                    <label for="comentariosTextarea">Comentarios:</label>
                    <textarea id="comentariosTextarea" rows="4"></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-full">
                    <i class="fas fa-save"></i> Guardar Evaluación
                </button>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>