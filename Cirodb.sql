-- Creación de la Base de Datos
CREATE DATABASE cetpro_db;

USE cetpro_db;

-- --------------------------------------------------------
-- 1. TABLA ESPECIALIDADES (EXISTENTE)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS Especialidades (
    id_especialidad INT(11) NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_especialidad),
    UNIQUE KEY nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Volcado de datos para la tabla `Especialidades`
INSERT IGNORE INTO Especialidades (id_especialidad, nombre) VALUES
(1, 'Confeccion Textil'),
(2, 'Panaderia y Pasteleria'),
(3, 'Computacion e Informatica');

-- --------------------------------------------------------
-- 2. TABLA USUARIOS (EXISTENTE)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS Usuarios (
    id_usuario INT(11) NOT NULL AUTO_INCREMENT,
    nombre_completo VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    tipo_usuario ENUM('student','teacher','admin') NOT NULL,
    id_especialidad INT(11) DEFAULT NULL,
    fecha_registro TIMESTAMP NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id_usuario),
    UNIQUE KEY email (email),
    KEY id_especialidad (id_especialidad),
    CONSTRAINT fk_usuarios_especialidades FOREIGN KEY (id_especialidad) REFERENCES Especialidades (id_especialidad) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Volcado de datos de ejemplo para la tabla `Usuarios`
-- NOTA: Se usa INSERT IGNORE para evitar errores si ya existen
INSERT IGNORE INTO Usuarios (id_usuario, nombre_completo, email, password_hash, tipo_usuario, id_especialidad) VALUES
(1, 'Admin General', 'admin@cetpro.edu.pe', '$2y$10$Tj.E2bC2f5H2N7F2L4B4oU6B5k.2Z6W.S2D0J6x6/3F8Y9z7Z.7v8', 'admin', NULL),
(2, 'Profesor David Escobedo', 'profesor@cetpro.edu.pe', '$2y$10$R.P.L.0d6/D.V9N9z3Q4S.V3f5J7e9b0A1h5G8Y7x.A4E.C8B.F9', 'teacher', 3),
(3, 'Estudiante Frank', 'estudiante@cetpro.edu.pe', '$2y$10$W.X.Z.0l1m.C2f5D7H9K4L2P3Q5R7S.V9W1x.Y2z3A5B7C.D8E.F9', 'student', 3),
(4, 'Profesor Maria Lopez', 'maria.lopez@cetpro.edu.pe', '$2y$10$p.M4V8C1E7z0H3I6j8o4G0F0P7r5S.B9y6X2Q8u3Z1b6W.B9X5u8', 'teacher', 1),
(5, 'Profesor Ana Perez', 'ana.perez@cetpro.edu.pe', '$2y$10$s.J8K2d4f.A9h2E4t7x9C1z0v2B3n4m5L6R7Q8s9T0v1w2x.y3z4', 'teacher', 2),
(6, 'Estudiante Carlos Gomez', 'carlos.gomez@cetpro.edu.pe', '$2y$10$u.G6j8o4p5.T2v8X9Y1z3c5b7k8l0n2p4r6s8t9v0w1x.y2z3a4b', 'student', 1),
(7, 'Estudiante Sofia Diaz', 'sofia.diaz@cetpro.edu.pe', '$2y$10$x.Y9z7a2b.C4d6e8f0g2h4i6j8k0l2m4n6p8q9r0s1t2u3v4w5x6y7', 'student', 2);

-- --------------------------------------------------------
-- 3. TABLA CURSOS (NUEVA: EL CONTENIDO)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS Cursos (
    id_curso INT(11) NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL,
    descripcion TEXT,
    id_profesor INT(11) NOT NULL, -- FK: El profesor que imparte el curso
    id_especialidad INT(11) NOT NULL, -- FK: La especialidad a la que pertenece
    fecha_creacion TIMESTAMP NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id_curso),
    CONSTRAINT fk_cursos_profesor FOREIGN KEY (id_profesor) REFERENCES Usuarios (id_usuario) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cursos_especialidad FOREIGN KEY (id_especialidad) REFERENCES Especialidades (id_especialidad) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Volcado de datos de ejemplo para la tabla `Cursos`
INSERT IGNORE INTO Cursos (id_curso, nombre, descripcion, id_profesor, id_especialidad) VALUES
(1, 'Introducción a la Programación Web', 'Curso básico de HTML, CSS y JavaScript.', 2, 3), -- Impartido por David Escobedo (ID 2)
(2, 'Técnicas de Patronaje Digital', 'Diseño de patrones para confección textil.', 4, 1), -- Impartido por Maria Lopez (ID 4)
(3, 'Bases de la Panadería Francesa', 'Elaboración de pan baguette, croissant y brioche.', 5, 2); -- Impartido por Ana Perez (ID 5)

-- --------------------------------------------------------
-- 4. TABLA INSCRIPCIONES (NUEVA: RELACIÓN ALUMNO-CURSO)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS Inscripciones (
    id_inscripcion INT(11) NOT NULL AUTO_INCREMENT,
    id_alumno INT(11) NOT NULL, -- FK: El alumno inscrito
    id_curso INT(11) NOT NULL,  -- FK: El curso al que se inscribe
    fecha_inscripcion TIMESTAMP NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id_inscripcion),
    UNIQUE KEY uk_alumno_curso (id_alumno, id_curso), -- Evita duplicados
    CONSTRAINT fk_inscripciones_alumno FOREIGN KEY (id_alumno) REFERENCES Usuarios (id_usuario) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_inscripciones_curso FOREIGN KEY (id_curso) REFERENCES Cursos (id_curso) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Volcado de datos de ejemplo para la tabla `Inscripciones`
INSERT IGNORE INTO Inscripciones (id_alumno, id_curso) VALUES
(3, 1), -- Estudiante Frank en Programación Web
(6, 2), -- Estudiante Carlos Gomez en Patronaje Digital
(7, 3); -- Estudiante Sofia Diaz en Panadería Francesa

-- --------------------------------------------------------
-- 5. TABLA TAREAS (NUEVA: ACTIVIDADES POR CURSO)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS Tareas (
    id_tarea INT(11) NOT NULL AUTO_INCREMENT,
    id_curso INT(11) NOT NULL,
    titulo VARCHAR(255) NOT NULL,
    descripcion TEXT,
    fecha_limite DATE,
    PRIMARY KEY (id_tarea),
    CONSTRAINT fk_tareas_curso FOREIGN KEY (id_curso) REFERENCES Cursos (id_curso) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Volcado de datos de ejemplo para la tabla `Tareas`
INSERT IGNORE INTO Tareas (id_tarea, id_curso, titulo, descripcion, fecha_limite) VALUES
(1, 1, 'Proyecto Final de HTML/CSS', 'Desarrollo de una landing page responsive.', '2025-11-30'),
(2, 2, 'Entrega de Patrón Básico', 'Diseño e impresión del patrón base de falda.', '2025-11-15'),
(3, 3, 'Evaluación Práctica de Masa Madre', 'Presentación de pan hecho con masa madre.', '2025-12-05');


-- --------------------------------------------------------
-- 6. TABLA EVALUACIONES (MODIFICADA: AHORA LIGADA A TAREA)
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS Evaluaciones (
    id_evaluacion INT(11) NOT NULL AUTO_INCREMENT,
    id_tarea INT(11) NOT NULL,          -- FK: La tarea que está siendo evaluada (CLAVE)
    id_estudiante INT(11) NOT NULL,     -- FK: El estudiante que realizó la tarea
    id_profesor INT(11) NOT NULL,       -- FK: El profesor que asignó la calificación
    calificacion DECIMAL(4,2) NOT NULL,
    comentarios TEXT DEFAULT NULL,
    fecha_evaluacion TIMESTAMP NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id_evaluacion),
    UNIQUE KEY uk_estudiante_tarea (id_estudiante, id_tarea),
    CONSTRAINT fk_evaluaciones_tarea FOREIGN KEY (id_tarea) REFERENCES Tareas (id_tarea) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_evaluaciones_estudiante FOREIGN KEY (id_estudiante) REFERENCES Usuarios (id_usuario) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_evaluaciones_profesor FOREIGN KEY (id_profesor) REFERENCES Usuarios (id_usuario) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Volcado de datos de ejemplo para la tabla `Evaluaciones` (ejemplos adaptados)
INSERT INTO Evaluaciones (id_tarea, id_estudiante, id_profesor, calificacion, comentarios) VALUES
(1, 3, 2, 18.50, 'Excelente trabajo en el proyecto final de HTML/CSS.'), -- Frank, Tarea 1, Prof 2
(2, 6, 4, 15.00, 'Demostró buen entendimiento de las técnicas de costura en el patrón base.'), -- Carlos, Tarea 2, Prof 4
(3, 7, 5, 19.50, 'Muy buen desempeño en la evaluación de pastelería, gran uso de masa madre.'); -- Sofia, Tarea 3, Prof 5