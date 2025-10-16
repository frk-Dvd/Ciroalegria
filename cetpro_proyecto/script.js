// ============================================
// CONFIGURACIÓN INICIAL
// ============================================
const API_BASE_URL = 'http://localhost/Frank-David-Escobedo/Ciroalegria/conexion-php';
let currentUser = JSON.parse(localStorage.getItem('currentUser')) || null;

// ============================================
// FUNCIONES DE MODALES
// ============================================
function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.style.display = 'block';
        clearModalMessages(id);
    }
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.style.display = 'none';
        clearModalMessages(id);
        const form = modal.querySelector('form');
        if (form) form.reset();
    }
}

function clearModalMessages(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    
    const successMsg = modal.querySelector('.success-message');
    const errorMsg = modal.querySelector('.error-message');
    if (successMsg) successMsg.style.display = 'none';
    if (errorMsg) errorMsg.style.display = 'none';
}

// Cerrar modales al hacer click fuera
window.onclick = function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target === modal) {
            modal.style.display = "none";
            clearModalMessages(modal.id);
        }
    });
};

// ============================================
// FUNCIÓN PARA MOSTRAR MENSAJES
// ============================================
function showMessage(elementId, message, type = 'info') {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    element.textContent = message;
    element.className = 'message';
    
    if (type === 'error') {
        element.classList.add('error-message');
    } else if (type === 'success') {
        element.classList.add('success-message');
    }
    
    element.style.display = 'block';

    setTimeout(() => {
        element.style.display = 'none';
        element.className = 'message';
    }, 5000);
}

// ============================================
// REGISTRO DE USUARIOS
// ============================================
document.getElementById('registerForm').addEventListener('submit', handleRegister);

async function handleRegister(e) {
    e.preventDefault();

    const name = document.getElementById('registerName').value.trim();
    const email = document.getElementById('registerEmail').value.trim().toLowerCase();
    const password = document.getElementById('registerPassword').value;
    const userType = document.getElementById('registerUserType').value;
    
    let specialty = '';
    const specialtyElement = document.getElementById('registerSpecialty');

    if (userType === 'student' || userType === 'teacher') {
        if (!specialtyElement || specialtyElement.value === '') {
            showMessage('registerError', 'Por favor, selecciona una especialidad.', 'error');
            return;
        }
        specialty = specialtyElement.options[specialtyElement.selectedIndex].text;
    } else if (userType === 'admin') {
        specialty = 'admin_specialty_placeholder';
    }

    if (!name || !email || !password || !userType) {
        showMessage('registerError', 'Por favor, completa todos los campos.', 'error');
        return;
    }

    if (!validateRegistration(name, email, password, userType, specialty)) return;

    try {
        const response = await fetch(`${API_BASE_URL}/register.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, email, password, userType, specialty }),
        });

        const data = await response.json();

        if (response.ok) {
            showMessage('registerSuccess', data.message, 'success');
            setTimeout(() => {
                closeModal('registerModal');
                openModal('loginModal');
            }, 2000);
        } else {
            showMessage('registerError', data.message || 'Error en el registro.', 'error');
        }
    } catch (error) {
        console.error('Error de red al registrar:', error);
        showMessage('registerError', 'Error de conexión con el servidor.', 'error');
    }
}

function validateRegistration(name, email, password, userType, specialty) {
    if (name.length < 2) {
        showMessage('registerError', "Nombre muy corto.", 'error');
        return false;
    }
    if (!isValidEmail(email)) {
        showMessage('registerError', "Email inválido.", 'error');
        return false;
    }
    if (password.length < 6) {
        showMessage('registerError', "Contraseña muy corta.", 'error');
        return false;
    }
    if (!userType) {
        showMessage('registerError', "Selecciona tipo de usuario.", 'error');
        return false;
    }
    if ((userType === 'student' || userType === 'teacher') && !specialty) {
        showMessage('registerError', "Selecciona una especialidad.", 'error');
        return false;
    }
    return true;
}

// ============================================
// INICIO DE SESIÓN
// ============================================
document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const email = document.getElementById('loginEmail').value.trim().toLowerCase();
    const password = document.getElementById('loginPassword').value;

    if (!email || !password) {
        showMessage('loginError', 'Por favor, ingresa tu email y contraseña.', 'error');
        return;
    }

    await handleLogin(email, password);
});

async function handleLogin(email, password) {
    try {
        const response = await fetch(`${API_BASE_URL}/login.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password }),
        });

        const data = await response.json();

        if (response.ok) {
            showMessage('loginSuccess', data.message, 'success');
            
            // Guardar usuario en localStorage
            localStorage.setItem('currentUser', JSON.stringify(data.user));
            currentUser = data.user;

            showUserInterface(currentUser);
            setTimeout(() => closeModal('loginModal'), 1000);
        } else {
            showMessage('loginError', data.message || 'Error al iniciar sesión.', 'error');
        }
    } catch (error) {
        console.error('Error de red al iniciar sesión:', error);
        showMessage('loginError', 'Error de conexión con el servidor.', 'error');
    }
}

// ============================================
// PANEL DE PROFESOR (FUNCIÓN PRINCIPAL)
// ============================================
/**
 * Muestra el panel principal del profesor y establece su nombre.
 * @param {object} user - El objeto del usuario logueado.
 */
function showTeacherPanel(user) {
    // Ocultar todos los demás paneles
    document.getElementById('adminPanel').style.display = 'none';
    document.getElementById('studentPanel').style.display = 'none';
    
    // Mostrar el panel del profesor
    const teacherPanel = document.getElementById("teacherPanel");
    const teacherName = document.getElementById("teacherName");
    
    if (teacherPanel) {
        teacherPanel.style.display = "block";
        // Desplazarse al panel para mejor UX
        teacherPanel.scrollIntoView({ behavior: "smooth" });
    }

    if (teacherName) {
        teacherName.textContent = user.nombre_completo;
    }
    
    // Cargar la lista de estudiantes por defecto al entrar al panel.
    showTeacherStudents();
}


function showUserInterface(user) {
    // Ocultar todos los paneles
    const adminPanel = document.getElementById("adminPanel");
    const teacherPanel = document.getElementById("teacherPanel");
    const studentPanel = document.getElementById("studentPanel");
    
    if (adminPanel) adminPanel.style.display = "none";
    if (teacherPanel) teacherPanel.style.display = "none";
    if (studentPanel) studentPanel.style.display = "none";

    // Ocultar botones de autenticación
    const authButtons = document.querySelector('.auth-buttons');
    if (authButtons) authButtons.style.display = 'none';

    // Mostrar panel según tipo de usuario
    switch (user.tipo_usuario) {
        case "admin":
        case "administrador":
            showAdminPanel(user);
            break;

        case "profesor":
        case "teacher":
            showTeacherPanel(user);
            break;

        case "alumno":
        case "student":
            showStudentPanel(user);
            break;

        default:
            console.error("Rol de usuario no reconocido:", user.tipo_usuario);
            alert("Tu perfil no tiene un rol válido. Contacta al administrador.");
            break;
    }
}


// ============================================
// PANEL DE ADMINISTRADOR
// ============================================
function showAdminPanel(user) {
    const adminPanel = document.getElementById("adminPanel");
    const adminName = document.getElementById("adminName");
    
    if (adminPanel) {
        adminPanel.style.display = "block";
        adminPanel.scrollIntoView({ behavior: "smooth" });
    }

    if (adminName) {
        adminName.textContent = user.nombre_completo;
    }
    
    console.log("Administrador logueado:", user.nombre_completo);
    
    // Cargar lista de usuarios
    fetchAndDisplayUsers();
}

async function fetchAndDisplayUsers() {
    const usersTableBody = document.getElementById('usersTableBody');
    if (!usersTableBody) return;

    usersTableBody.innerHTML = '<tr><td colspan="6" class="loading-message">Cargando usuarios...</td></tr>';

    try {
        const response = await fetch(`${API_BASE_URL}/get_users.php`);
        const data = await response.json();

        if (response.ok && data.success) {
            document.getElementById('totalUsers').textContent = data.counts.totalUsers;
            document.getElementById('totalStudents').textContent = data.counts.totalStudents;
            document.getElementById('totalTeachers').textContent = data.counts.totalTeachers;

            usersTableBody.innerHTML = '';
            data.users.forEach(user => {
                const row = `
                    <tr data-user-id="${user.id_usuario}" data-specialty-id="${user.id_especialidad}" data-user-type="${user.tipo_usuario}">
                        <td>${user.nombre_completo}</td>
                        <td>${user.email}</td>
                        <td>${getUserTypeLabel(user.tipo_usuario)}</td>
                        <td>${user.nombre_especialidad || 'N/A'}</td>
                        <td>${user.fecha_registro}</td>
                        <td>
                            <button class="btn btn-sm btn-edit" onclick="openEditModal(${user.id_usuario})"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-sm btn-delete" onclick="deleteUser(${user.id_usuario})"><i class="fas fa-trash-alt"></i></button>
                        </td>
                    </tr>
                `;
                usersTableBody.innerHTML += row;
            });
        } else {
            usersTableBody.innerHTML = `<tr><td colspan="6" class="error-message">Error: ${data.message}</td></tr>`;
        }
    } catch (error) {
        console.error('Error al obtener usuarios:', error);
        usersTableBody.innerHTML = '<tr><td colspan="6" class="error-message">Error de conexión con el servidor.</td></tr>';
    }
}

async function deleteUser(userId) {
    if (!confirm('¿Estás seguro de que quieres eliminar este usuario?')) return;
    
    try {
        const response = await fetch(`${API_BASE_URL}/delete_user.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: userId }),
        });
        const data = await response.json();

        if (data.success) {
            alert(data.message);
            fetchAndDisplayUsers();
        } else {
            alert(data.message);
        }
    } catch (error) {
        console.error('Error al eliminar usuario:', error);
        alert('Error de conexión con el servidor.');
    }
}

async function openEditModal(userId) {
    const row = document.querySelector(`tr[data-user-id="${userId}"]`);
    if (!row) {
        alert('Usuario no encontrado.');
        return;
    }

    const userName = row.querySelector('td:nth-child(1)').textContent;
    const userEmail = row.querySelector('td:nth-child(2)').textContent;
    const userType = row.dataset.userType;
    const specialtyId = row.dataset.specialtyId;

    console.log('Datos del usuario a editar:', {
        userId,
        userName,
        userEmail,
        userType,
        specialtyId
    });

    // ✅ PRIMERO: Cargar las especialidades
    await fetchSpecialties();
    
    // ✅ LUEGO: Llenar los campos del formulario
    document.getElementById('editUserId').value = userId;
    document.getElementById('editName').value = userName;
    document.getElementById('editEmail').value = userEmail;
    document.getElementById('editUserType').value = userType;
    
    // ✅ Mostrar/ocultar el grupo de especialidad según el tipo de usuario
    const editSpecialtyGroup = document.getElementById('editSpecialtyGroup');
    const editSpecialtySelect = document.getElementById('editSpecialty');
    
    if (userType === 'student' || userType === 'teacher') {
        editSpecialtyGroup.style.display = 'block';
        // Asegurarse de que el select tenga el atributo required
        editSpecialtySelect.setAttribute('required', 'required');
        // Establecer el valor de la especialidad
        editSpecialtySelect.value = specialtyId || '';
    } else {
        editSpecialtyGroup.style.display = 'none';
        // Quitar el required si es admin
        editSpecialtySelect.removeAttribute('required');
        editSpecialtySelect.value = '';
    }
    
    openModal('editUserModal');
}

// ============================================
// PANEL DE PROFESOR (COMPLETO)
// ============================================

/**
 * Muestra el panel de estudiantes asignados al profesor.
 * Conecta con: get_teacher_students.php
 */
async function showTeacherStudents() {
    const teacherId = currentUser.id_usuario;
    document.getElementById('evaluationsListContainer').style.display = 'none';
    const studentsListContainer = document.querySelector('.students-list-container');
    studentsListContainer.style.display = 'block';
    const studentsTableBody = document.getElementById('studentsTableBody');
    studentsTableBody.innerHTML = '<tr><td colspan="4">Cargando alumnos...</td></tr>';

    try {
        const response = await fetch(`${API_BASE_URL}/get_teacher_students.php?teacherId=${teacherId}`);
        const data = await response.json();

        studentsTableBody.innerHTML = '';
        if (data.success && data.students.length > 0) {
            data.students.forEach(student => {
                const row = studentsTableBody.insertRow();
                row.innerHTML = `
                    <td>${student.nombre_completo}</td>
                    <td>${student.email}</td>
                    <td>${student.especialidad}</td>
                    <td>
                        <button class="btn btn-info btn-sm" onclick="alert('Funcionalidad de ver perfil de estudiante pendiente de implementación.')">
                            <i class="fas fa-eye"></i> Ver Perfil
                        </button>
                    </td>
                `;
            });
        } else {
            studentsTableBody.innerHTML = `<tr><td colspan="4">${data.message || 'No se encontraron alumnos asignados.'}</td></tr>`;
        }
    } catch (error) {
        console.error('Error al obtener alumnos:', error);
        studentsTableBody.innerHTML = '<tr><td colspan="4">Error de conexión al servidor.</td></tr>';
    }
}

/**
 * Muestra el historial de evaluaciones creadas por el profesor.
 * Conecta con: get_teacher_evaluations.php
 */
async function fetchAndDisplayEvaluationsForTeacher() {
    const teacherId = currentUser.id_usuario;
    document.querySelector('.students-list-container').style.display = 'none';
    const evaluationsListContainer = document.getElementById('evaluationsListContainer');
    evaluationsListContainer.style.display = 'block';
    const evaluationsTableBody = document.getElementById('evaluationsTableBody');
    evaluationsTableBody.innerHTML = '<tr><td colspan="5">Cargando historial de evaluaciones...</td></tr>';

    try {
        const response = await fetch(`${API_BASE_URL}/get_teacher_evaluations.php?teacherId=${teacherId}`);
        const data = await response.json();

        evaluationsTableBody.innerHTML = '';
        if (data.success && data.evaluations.length > 0) {
            data.evaluations.forEach(evaluation => {
                // Prepara los comentarios para ser pasados de forma segura al HTML/JS
                const safeComments = (evaluation.comentarios || '').replace(/'/g, "\\'").replace(/\n/g, '\\n');
                const row = evaluationsTableBody.insertRow();
                row.innerHTML = `
                    <td>${evaluation.student_name}</td>
                    <td><span class="${evaluation.calificacion >= 14 ? 'text-success' : 'text-danger'}">${evaluation.calificacion} / 20</span></td>
                    <td>${(evaluation.comentarios || '-').length > 50 ? (evaluation.comentarios || '-').substring(0, 50) + '...' : evaluation.comentarios || '-'}</td>
                    <td>${new Date(evaluation.fecha_evaluacion).toLocaleDateString('es-ES')}</td>
                    <td>
                        <button class="btn btn-warning btn-sm" onclick="openEditEvaluationModal(${evaluation.id_evaluacion}, '${evaluation.calificacion}', '${safeComments}')">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="deleteEvaluation(${evaluation.id_evaluacion})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                `;
            });
        } else {
            evaluationsTableBody.innerHTML = `<tr><td colspan="5">${data.message || 'No se encontraron evaluaciones registradas.'}</td></tr>`;
        }
    } catch (error) {
        console.error('Error al obtener evaluaciones:', error);
        evaluationsTableBody.innerHTML = '<tr><td colspan="5">Error de conexión al servidor.</td></tr>';
    }
}
// El botón del dashboard llama a refreshTeacherEvaluations(), lo mapeamos a la función de obtención.
const refreshTeacherEvaluations = fetchAndDisplayEvaluationsForTeacher;

/**
 * Abre el modal de agregar evaluación, carga y rellena el select de estudiantes.
 * Conecta con: get_teacher_students.php
 */

async function openAddEvaluationModal() {
    // 1. Obtener el ID del profesor logueado
    const teacherId = currentUser.id_usuario; 
    
    // 2. Referencia al elemento select en el modal (ASEGURARSE QUE EL ID ES CORRECTO)
    const studentSelect = document.getElementById('addEvaluationStudentId');
    
    // Abrir el modal y limpiar mensajes
    openModal('addEvaluationModal');
    
    // Mostrar mensaje de carga
    studentSelect.innerHTML = '<option value="">Cargando estudiantes...</option>';
    document.getElementById('addEvaluationForm').reset();
    clearModalMessages('addEvaluationModal');

    try {
        // 3. Llamada a la API para obtener estudiantes asignados
        const response = await fetch(`${API_BASE_URL}/get_teacher_students.php?teacherId=${teacherId}`);
        const data = await response.json();

        // 4. Procesar la respuesta
        studentSelect.innerHTML = '<option value="">-- Seleccione Estudiante --</option>'; // Limpiar y poner opción por defecto
        
        if (data.success && data.students.length > 0) {
            data.students.forEach(student => {
                const option = document.createElement('option');
                option.value = student.id_usuario;
                option.textContent = student.nombre_completo;
                studentSelect.appendChild(option);
            });
        } else {
            // Mostrar error si no hay estudiantes o la llamada falló
            studentSelect.innerHTML = '<option value="">No hay estudiantes disponibles</option>';
            showMessage('addEvaluationError', data.message || 'No se encontraron estudiantes para asignar evaluaciones.', 'error', 'addEvaluationModal');
        }
    } catch (error) {
        console.error('Error al cargar estudiantes para evaluación:', error);
        studentSelect.innerHTML = '<option value="">Error de carga</option>';
        showMessage('addEvaluationError', 'Error de conexión al servidor al cargar estudiantes.', 'error', 'addEvaluationModal');
    }
}

/**
 * Prepara y abre el modal de edición de evaluación.
 */
function openEditEvaluationModal(id, score, comments) {
    // Reemplazamos los saltos de línea para que se muestren correctamente en el textarea
    const cleanedComments = comments.replace(/\\n/g, '\n');
    
    openModal('editEvaluationModal');
    document.getElementById('editEvaluationId').value = id;
    document.getElementById('editEvaluationScore').value = score;
    document.getElementById('editEvaluationComments').value = cleanedComments;
    clearModalMessages('editEvaluationModal');
}

/**
 * Elimina una evaluación.
 * Conecta con: delete_evaluacion.php
 */
async function deleteEvaluation(id) {
    if (!confirm('¿Está seguro de que desea eliminar esta evaluación? Esta acción es irreversible.')) {
        return;
    }

    try {
        const response = await fetch(`${API_BASE_URL}/delete_evaluacion.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ evaluacionId: id })
        });
        const data = await response.json();

        if (data.success) {
            alert('Evaluación eliminada correctamente.');
            fetchAndDisplayEvaluationsForTeacher(); // Refrescar la tabla
        } else {
            alert(`Error al eliminar evaluación: ${data.message}`);
        }
    } catch (error) {
        console.error('Error al eliminar evaluación:', error);
        alert('Error de conexión con el servidor al eliminar.');
    }
}

// ============================================
// MANEJADORES DE FORMULARIOS
// ============================================

/**
 * Manejador para el formulario de Agregar Evaluación.
 * Conecta con: add_evaluacion.php
 */
document.getElementById('addEvaluationForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const studentId = document.getElementById('addEvaluationStudentId').value;
    const calificacion = document.getElementById('addEvaluationScore').value;
    const comentarios = document.getElementById('addEvaluationComments').value;
    const teacherId = currentUser.id_usuario;

    if (!studentId || !calificacion) {
        showMessage('addEvaluationError', 'Por favor, complete todos los campos requeridos.', 'error', 'addEvaluationModal');
        return;
    }

    const payload = {
        studentId: parseInt(studentId),
        teacherId: teacherId,
        calificacion: parseFloat(calificacion),
        comentarios: comentarios
    };

    try {
        const response = await fetch(`${API_BASE_URL}/add_evaluacion.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await response.json();

        if (data.success) {
            showMessage('addEvaluationSuccess', data.message, 'success', 'addEvaluationModal');
            setTimeout(() => {
                closeModal('addEvaluationModal');
                // Refrescar si el panel de evaluaciones está visible
                if (document.getElementById('evaluationsListContainer').style.display !== 'none') {
                    fetchAndDisplayEvaluationsForTeacher();
                }
            }, 1500);
        } else {
            showMessage('addEvaluationError', data.message, 'error', 'addEvaluationModal');
        }
    } catch (error) {
        console.error('Error al agregar evaluación:', error);
        showMessage('addEvaluationError', 'Error de conexión con el servidor.', 'error', 'addEvaluationModal');
    }
});

/**
 * Manejador para el formulario de Editar Evaluación.
 * Conecta con: update_evaluacion.php
 */
document.getElementById('editEvaluationForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const evaluacionId = document.getElementById('editEvaluationId').value;
    const calificacion = document.getElementById('editEvaluationScore').value;
    const comentarios = document.getElementById('editEvaluationComments').value;

    if (!evaluacionId || calificacion === null) {
        showMessage('editEvaluationError', 'Faltan datos de la evaluación.', 'error', 'editEvaluationModal');
        return;
    }

    const payload = {
        evaluacionId: parseInt(evaluacionId),
        calificacion: parseFloat(calificacion),
        comentarios: comentarios
    };

    try {
        const response = await fetch(`${API_BASE_URL}/update_evaluacion.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await response.json();

        if (data.success) {
            showMessage('editEvaluationSuccess', data.message, 'success', 'editEvaluationModal');
            setTimeout(() => {
                closeModal('editEvaluationModal');
                fetchAndDisplayEvaluationsForTeacher();
            }, 1500);
        } else {
            showMessage('editEvaluationError', data.message, 'error', 'editEvaluationModal');
        }
    } catch (error) {
        console.error('Error al editar la evaluación:', error);
        showMessage('editEvaluationError', 'Error de conexión con el servidor.', 'error', 'editEvaluationModal');
    }
});

// Función que reutiliza la API de alumnos para llenar el SELECT
async function populateStudentSelectForEvaluation() {
    const studentSelect = document.getElementById('studentSelect');
    if (!studentSelect) return;

    studentSelect.innerHTML = '<option value="">Cargando alumnos...</option>';

    try {
        // Reusa el PHP get_teacher_students.php que ya funciona
        const response = await fetch(`${API_BASE_URL}/get_teacher_students.php?teacherId=${currentUser.id_usuario}`);
        const data = await response.json();

        if (data.success && data.students) {
            studentSelect.innerHTML = '<option value="">Selecciona un alumno</option>';
            data.students.forEach(student => {
                studentSelect.innerHTML += `<option value="${student.id_usuario}">${student.nombre_completo}</option>`;
            });
        } else {
            studentSelect.innerHTML = '<option value="">Error al cargar alumnos</option>';
        }
    } catch (error) {
        studentSelect.innerHTML = '<option value="">Error de conexión</option>';
    }
}

// ============================================
// FUNCIONES DE CONTROL DE PANELES (AÑADE ESTA FUNCIÓN)
// ============================================

/**
 * Oculta todas las secciones de contenido del estudiante y muestra solo la deseada.
 * Esta función es clave para la navegación interna del panel.
 * @param {string} sectionId - El ID de la sección a mostrar (Ej: 'studentCoursesContainer').
 */
function showStudentSection(sectionId) {
    const sections = [
        'studentCoursesContainer', 
        'studentEvaluationsContainer', 
        'studentScheduleContainer'
    ];
    
    sections.forEach(id => {
        const section = document.getElementById(id);
        if (section) {
            // Muestra la sección solicitada, oculta el resto
            section.style.display = (id === sectionId) ? 'block' : 'none';
        }
    });
}

// ============================================
// FUNCIONES ESPECÍFICAS DEL ESTUDIANTE (REEMPLAZA ESTE BLOQUE)
// ============================================

/**
 * Muestra el panel principal del estudiante, su nombre, y carga la vista inicial.
 * @param {Object} user - Objeto del usuario logueado (currentUser).
 */
/**
 * Muestra el panel del estudiante y carga sus datos iniciales.
 * @param {Object} user - Objeto del usuario logueado.
 */
function showStudentPanel(user) {
    const studentPanel = document.getElementById("studentPanel");
    if (!studentPanel) {
        console.error("Error: El contenedor #studentPanel no existe.");
        return;
    }
    
    // 1. Mostrar el panel del alumno
    studentPanel.style.display = "block";
    
    // 2. Personalizar el mensaje de bienvenida
    const welcomeMessage = document.getElementById('welcomeMessage');
    if (welcomeMessage) {
        welcomeMessage.textContent = user.nombre_completo;
    }
    
    // 3. Inicializar la vista de contenido (Mis Cursos)
    if (typeof showStudentSectionContent === 'function') {
        showStudentSectionContent('studentCoursesContainer'); 
    }
    
    // 4. Cargar los datos de esa sección
    if (user.id_usuario && typeof fetchAndDisplayStudentCourses === 'function') {
        // Usamos user.id_usuario directamente.
        fetchAndDisplayStudentCourses(user.id_usuario);
    } else if (!user.id_usuario) {
        console.error("ID de usuario de estudiante no disponible.");
    }
}

// script.js (Pegar al final del archivo)

// ============================================
// FUNCIONES DE MANEJO DE VISTAS Y DATOS DEL ESTUDIANTE
// ============================================

/**
 * Controla la visibilidad de las secciones del panel del estudiante.
 * Oculta todos los contenedores de contenido y muestra el solicitado.
 * @param {string} containerId - El ID del contenedor a mostrar (ej: 'studentEvaluationsContainer').
 */
function showStudentSectionContent(containerId) {
    // 1. Ocultar todos los contenedores de contenido
    const containers = document.querySelectorAll('#studentPanelContent .section-container');
    containers.forEach(container => {
        container.style.display = 'none';
    });

    // 2. Mostrar el contenedor solicitado
    const targetContainer = document.getElementById(containerId);
    if (targetContainer) {
        targetContainer.style.display = 'block';
    }
}

// ----------------------------------------------------
// FUNCIONES LLAMADAS POR LOS BOTONES DEL DASHBOARD
// ----------------------------------------------------

// 1. Mostrar/Cargar Cursos (Llamada desde el botón "Ver Cursos")
function fetchAndDisplayStudentCourses(studentId) {
    showStudentSectionContent('studentCoursesContainer');
    
    const coursesList = document.getElementById('studentCoursesList');
    coursesList.innerHTML = '<li class="list-group-item text-center">Cargando cursos...</li>';
    
    // PENDIENTE: Implementar el fetch real a get_student_courses.php
    // fetch(`${API_BASE_URL}/get_student_courses.php?student_id=${studentId}`) ...
}

// 2. Mostrar/Cargar Horarios (Llamada desde el botón "Ver Horarios")
function fetchAndDisplayStudentSchedule(studentId) {
    showStudentSectionContent('studentScheduleContainer');
    
    const scheduleBody = document.getElementById('studentScheduleTableBody');
    scheduleBody.innerHTML = '<tr><td colspan="4" class-center">Cargando horario...</td></tr>';
    
    // PENDIENTE: Implementar el fetch real a get_student_schedule.php
    // fetch(`${API_BASE_URL}/get_student_schedule.php?student_id=${studentId}`) ...
}

// 3. Mostrar/Cargar Calificaciones (Llamada desde el botón "Ver Notas")
function fetchAndDisplayStudentEvaluations(studentId) {
    showStudentSectionContent('studentEvaluationsContainer');
    
    const tableBody = document.getElementById('studentEvaluationsTableBody');
    tableBody.innerHTML = '<tr><td colspan="5" class-center">Cargando calificaciones...</td></tr>';
    
    // PENDIENTE: Implementar el fetch real a get_student_grades.php
    /*
    fetch(`${API_BASE_URL}/get_student_grades.php?student_id=${studentId}`)
        .then(res => res.json())
        .then(data => {
            // ... lógica para rellenar la tabla 'studentEvaluationsTableBody' ...
        })
        .catch(error => { ... });
    */
}

// 4. Abrir Modal de Edición de Perfil (Llamada desde el botón "Editar Perfil")
function openEditStudentProfileModal() {
    // La variable 'currentUser' DEBE ser global y estar disponible
    const user = currentUser; 
    
    // 1. Precargar datos del usuario en el modal
    if (user && user.id_usuario) {
        document.getElementById('editStudentId').value = user.id_usuario;
        document.getElementById('editStudentNombreCompleto').value = user.nombre_completo;
        document.getElementById('editStudentEmail').value = user.email;
        // La contraseña se deja vacía por seguridad
    }
    
    // 2. Abrir el modal
    // Asegúrate de que la función openModal esté definida en tu script.js
    if (typeof openModal === 'function') {
        openModal('editStudentProfileModal');
    }
}

// 5. Lógica para manejar el formulario de edición de perfil del alumno
const editStudentProfileForm = document.getElementById('editStudentProfileForm');

if (editStudentProfileForm) {
    editStudentProfileForm.addEventListener('submit', async function(event) {
        event.preventDefault();
        
        const id_usuario = document.getElementById('editStudentId').value;
        const nombre_completo = document.getElementById('editStudentNombreCompleto').value;
        const email = document.getElementById('editStudentEmail').value;
        const password = document.getElementById('editStudentPassword').value;

        // Construir los datos a enviar
        const formData = new FormData();
        formData.append('action', 'update_student_profile');
        formData.append('id_usuario', id_usuario);
        formData.append('nombre_completo', nombre_completo);
        formData.append('email', email);
        if (password) {
            formData.append('password', password); // Solo si se ingresó nueva contraseña
        }

        try {
            // PENDIENTE: Asegúrate de tener el endpoint 'manage_users.php' con la lógica de actualización de perfil de alumno
            const response = await fetch(`${API_BASE_URL}/manage_users.php`, {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                // Actualizar datos del usuario logueado en localStorage
                currentUser.nombre_completo = nombre_completo;
                currentUser.email = email;
                localStorage.setItem('currentUser', JSON.stringify(currentUser));

                showMessage('editStudentProfileSuccess', 'Perfil actualizado exitosamente.', 'success');
                // Recargar el mensaje de bienvenida y el modal de perfil
                document.getElementById('welcomeMessage').textContent = nombre_completo; 
                setTimeout(() => {
                    closeModal('editStudentProfileModal');
                }, 2000);

            } else {
                showMessage('editStudentProfileError', data.message, 'error');
            }
        } catch (error) {
            console.error('Error al actualizar el perfil del alumno:', error);
            showMessage('editStudentProfileError', 'Error de conexión con el servidor.', 'error');
        }
    });
}

// ============================================
// FUNCIONES AUXILIARES
// ============================================
function logout() {
    currentUser = null;
    localStorage.removeItem('currentUser');

    const indicator = document.querySelector('.user-indicator');
    if (indicator) indicator.remove();

    const authButtons = document.querySelector('.auth-buttons');
    if (authButtons) authButtons.style.display = 'flex';
    
    const userPanel = document.getElementById('userDashboard');
    const adminPanel = document.getElementById('adminPanel');
    const teacherPanel = document.getElementById('teacherPanel');
    const studentPanel = document.getElementById('studentPanel');
    
    if (userPanel) userPanel.style.display = 'none';
    if (adminPanel) adminPanel.style.display = 'none';
    if (teacherPanel) teacherPanel.style.display = 'none';
    if (studentPanel) studentPanel.style.display = 'none';
    
    document.getElementById('inicio').scrollIntoView({ behavior: 'smooth' });
    alert('Sesión cerrada correctamente.');
}

function scrollToSection(id) {
    const section = document.getElementById(id);
    if (section) section.scrollIntoView({ behavior: 'smooth' });
}

function toggleMobileMenu() {
    const navMenu = document.getElementById('navMenu');
    if (navMenu) navMenu.classList.toggle('active');
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function getUserTypeLabel(type) {
    const labels = {
        student: 'Estudiante',
        alumno: 'Estudiante',
        teacher: 'Profesor',
        profesor: 'Profesor',
        admin: 'Administrador',
        administrador: 'Administrador'
    };
    return labels[type] || type;
}

function searchUsers() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const tableBody = document.getElementById('usersTableBody');
    if (!tableBody) return;
    
    const rows = tableBody.getElementsByTagName('tr');

    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const nameCell = row.cells[0];
        const emailCell = row.cells[1];

        if (!nameCell || !emailCell) continue;

        const nameText = nameCell.textContent.toLowerCase();
        const emailText = emailCell.textContent.toLowerCase();

        if (nameText.includes(searchTerm) || emailText.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    }
}

async function fetchSpecialties() {
    try {
        const response = await fetch(`${API_BASE_URL}/get_specialties.php`);
        const data = await response.json();

        if (data.success) {
            const selectsToPopulate = ['specialty', 'registerSpecialty', 'editSpecialty'];
            
            selectsToPopulate.forEach(selectId => {
                const selectElement = document.getElementById(selectId);
                if (selectElement) {
                    selectElement.innerHTML = '<option value="">-- Selecciona una especialidad --</option>';
                    data.specialties.forEach(specialty => {
                        const option = document.createElement('option');
                        option.value = specialty.id_especialidad;
                        option.textContent = specialty.nombre;
                        selectElement.appendChild(option);
                    });
                }
            });
        }
    } catch (error) {
        console.error('Error al obtener especialidades:', error);
    }
}

async function handleAddUser() {
    const fullName = document.getElementById('fullName').value;
    const newEmail = document.getElementById('newEmail').value;
    const newPassword = document.getElementById('newPassword').value;
    const userType = document.getElementById('userType').value;
    const specialty = document.getElementById('specialty').value;

    if (!fullName || !newEmail || !newPassword || !userType) {
        showMessage('addUserError', 'Por favor, completa todos los campos obligatorios.', 'error');
        return;
    }

    const userData = {
        nombre_completo: fullName,
        email: newEmail,
        password: newPassword,
        tipo_usuario: userType,
    };
    
    if (userType === 'student' || userType === 'teacher') {
        userData.id_especialidad = specialty;
    }

    try {
        const response = await fetch(`${API_BASE_URL}/add_user.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(userData)
        });

        const data = await response.json();

        if (data.success) {
            showMessage('addUserSuccess', data.message, 'success');
            document.getElementById('addUserForm').reset();
            setTimeout(() => {
                closeModal('addUserModal');
                fetchAndDisplayUsers();
            }, 2000);
        } else {
            showMessage('addUserError', data.message, 'error');
        }
    } catch (error) {
        showMessage('addUserError', 'Error al conectar con el servidor.', 'error');
        console.error('Error en handleAddUser:', error);
    }
}

// ============================================
// EVENT LISTENERS
// ============================================

// Formulario de agregar usuario
document.getElementById('addUserForm').addEventListener('submit', function(event) {
    event.preventDefault();
    handleAddUser();
});

// Formulario de editar usuario
document.getElementById('editUserForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const userId = document.getElementById('editUserId').value;
    const fullName = document.getElementById('editName').value.trim();
    const email = document.getElementById('editEmail').value.trim();
    const userType = document.getElementById('editUserType').value;
    const specialtyId = document.getElementById('editSpecialty').value;

    // ✅ VALIDACIÓN: Verificar que los campos obligatorios estén completos
    if (!userId || !fullName || !email || !userType) {
        showMessage('editUserError', 'Por favor, completa todos los campos obligatorios.', 'error');
        return;
    }

    // ✅ VALIDACIÓN: Si es estudiante o profesor, la especialidad es obligatoria
    if ((userType === 'student' || userType === 'teacher') && !specialtyId) {
        showMessage('editUserError', 'La especialidad es obligatoria para estudiantes y profesores.', 'error');
        return;
    }

    console.log('Datos a enviar:', {
        id: userId,
        fullName,
        email,
        userType,
        specialtyId
    });

    try {
        const response = await fetch(`${API_BASE_URL}/edit_user.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: userId,
                fullName,
                email,
                userType,
                specialtyId: specialtyId || null
            }),
        });

        const data = await response.json();
        console.log('Respuesta del servidor:', data);

        if (data.success) {
            showMessage('editUserSuccess', data.message, 'success');
            setTimeout(() => {
                closeModal('editUserModal');
                fetchAndDisplayUsers();
            }, 1500);
        } else {
            showMessage('editUserError', data.message, 'error');
        }
    } catch (error) {
        console.error('Error al editar usuario:', error);
        showMessage('editUserError', 'Error de conexión con el servidor.', 'error');
    }
});

// ✅ Cambio de tipo de usuario en formulario de EDITAR
const editUserTypeSelect = document.getElementById('editUserType');
const editSpecialtyGroupListener = document.getElementById('editSpecialtyGroup');

if (editUserTypeSelect && editSpecialtyGroupListener) {
    editUserTypeSelect.addEventListener('change', function() {
        const editSpecialtySelect = document.getElementById('editSpecialty');
        
        if (this.value === 'student' || this.value === 'teacher') {
            editSpecialtyGroupListener.style.display = 'block';
            editSpecialtySelect.setAttribute('required', 'required');
        } else {
            editSpecialtyGroupListener.style.display = 'none';
            editSpecialtySelect.removeAttribute('required');
            editSpecialtySelect.value = '';
        }
    });
}




// ============================================
// INICIALIZACIÓN
// ============================================
document.addEventListener('DOMContentLoaded', () => {
    // Cargar especialidades al iniciar
    fetchSpecialties();

    // Si hay usuario logueado, mostrar su panel
    if (currentUser) {
        console.log("Usuario encontrado en localStorage:", currentUser);
        showUserInterface(currentUser);
    }
});