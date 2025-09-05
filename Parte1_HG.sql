-- Crear tabla DOCENTES
CREATE TABLE docentes (
    id INT IDENTITY(1,1) PRIMARY KEY,
    nombre_completo NVARCHAR(200) NOT NULL,
    correo NVARCHAR(150) UNIQUE NOT NULL,
    fecha_ingreso DATE NOT NULL
);

-- Crear tabla ASIGNATURAS
CREATE TABLE asignaturas (
    id INT IDENTITY(1,1) PRIMARY KEY,
    nombre NVARCHAR(150) NOT NULL,
    codigo NVARCHAR(20) UNIQUE NOT NULL
);

-- Crear tabla HORARIOS
CREATE TABLE horarios (
    id INT IDENTITY(1,1) PRIMARY KEY,
    id_docente INT NOT NULL,
    id_asignatura INT NOT NULL,
    dia_semana NVARCHAR(20) NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    
    -- Claves foráneas
    CONSTRAINT FK_horarios_docentes 
        FOREIGN KEY (id_docente) REFERENCES docentes(id),
    
    CONSTRAINT FK_horarios_asignaturas 
        FOREIGN KEY (id_asignatura) REFERENCES asignaturas(id),
    
    -- Validación para días de la semana
    CONSTRAINT CHK_dia_semana 
        CHECK (dia_semana IN ('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo')),
    
    -- Validación para que hora_fin sea mayor que hora_inicio
    CONSTRAINT CHK_horas 
        CHECK (hora_fin > hora_inicio)
);

-- Índices adicionales para mejorar rendimiento
CREATE INDEX IX_horarios_docente ON horarios(id_docente);
CREATE INDEX IX_horarios_asignatura ON horarios(id_asignatura);
CREATE INDEX IX_horarios_dia ON horarios(dia_semana);


 -- PROCEDIMIENTO ALMACENADO
GO
CREATE PROCEDURE sp_asignar_horario
    @correo_docente NVARCHAR(150),
    @codigo_asignatura NVARCHAR(20),
    @dia_semana NVARCHAR(20),
    @hora_inicio TIME,
    @hora_fin TIME
AS
BEGIN
    -- MANEJO DE ERRORES
    SET NOCOUNT ON;
    
    DECLARE @id_docente INT;
    DECLARE @id_asignatura INT;
    DECLARE @mensaje NVARCHAR(500);
    
    BEGIN TRY
        -- Validar que hora_fin sea mayor que hora_inicio
        IF @hora_fin <= @hora_inicio
        BEGIN
            SET @mensaje = 'Error: La hora de fin debe ser mayor que la hora de inicio';
            RAISERROR(@mensaje, 16, 1);
            RETURN;
        END
        
        -- Validar día de la semana
        IF @dia_semana NOT IN ('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo')
        BEGIN
            SET @mensaje = 'Error: Día de semana inválido. Use: Lunes, Martes, Miércoles, Jueves, Viernes, Sábado, Domingo';
            RAISERROR(@mensaje, 16, 1);
            RETURN;
        END
        
        -- 1. Validar que el docente exista mediante ID
        SELECT @id_docente = id 
        FROM docentes 
        WHERE correo = @correo_docente;
        
        IF @id_docente IS NULL
        BEGIN
            SET @mensaje = 'Error: No existe un docente con el correo: ' + @correo_docente;
            RAISERROR(@mensaje, 16, 1);
            RETURN;
        END
        
        -- 2. Validar que la asignatura existe mediante su ID
        SELECT @id_asignatura = id 
        FROM asignaturas 
        WHERE codigo = @codigo_asignatura;
        
        IF @id_asignatura IS NULL
        BEGIN
            SET @mensaje = 'Error: No existe una asignatura con el código: ' + @codigo_asignatura;
            RAISERROR(@mensaje, 16, 1);
            RETURN;
        END
        
        -- 3. Validar que no haya conflicto de horarios para el mismo docente
        -- Verificar solapamiento de horarios en el mismo día
        IF EXISTS (
            SELECT 1 
            FROM horarios 
            WHERE id_docente = @id_docente 
              AND dia_semana = @dia_semana
              AND (
                  -- Caso 1: Nueva hora inicio está dentro de horario existente
                  (@hora_inicio >= hora_inicio AND @hora_inicio < hora_fin)
                  OR
                  -- Caso 2: Nueva hora fin está dentro de horario existente  
                  (@hora_fin > hora_inicio AND @hora_fin <= hora_fin)
                  OR
                  -- Caso 3: Nuevo horario engloba completamente uno existente
                  (@hora_inicio <= hora_inicio AND @hora_fin >= hora_fin)
              )
        )
        BEGIN
            SET @mensaje = 'Error: El docente ya tiene asignado un horario que se superpone en ' + @dia_semana + 
                          ' entre ' + CONVERT(VARCHAR(8), @hora_inicio, 108) + 
                          ' y ' + CONVERT(VARCHAR(8), @hora_fin, 108);
            RAISERROR(@mensaje, 16, 1);
            RETURN;
        END
        
        -- 4. Si todas las validaciones pasan, insertar el horario
        INSERT INTO horarios (id_docente, id_asignatura, dia_semana, hora_inicio, hora_fin)
        VALUES (@id_docente, @id_asignatura, @dia_semana, @hora_inicio, @hora_fin);
        
        -- 5. Mensaje de éxito
        SELECT 'Horario asignado exitosamente' AS Resultado,
               @correo_docente AS Docente,
               @codigo_asignatura AS Asignatura,
               @dia_semana AS Dia,
               CONVERT(VARCHAR(8), @hora_inicio, 108) AS HoraInicio,
               CONVERT(VARCHAR(8), @hora_fin, 108) AS HoraFin;
               
    END TRY
    BEGIN CATCH
        -- Manejo de errores
        SELECT 'Error en la asignación de horario' AS Resultado,
               ERROR_MESSAGE() AS Mensaje,
               ERROR_NUMBER() AS NumeroError;
    END CATCH
END

GO

-- Ejemplo de uso del procedimiento:

-- Datos de prueba
INSERT INTO docentes (nombre_completo, correo, fecha_ingreso) 
VALUES ('Juan Pérez', 'juan.perez@universidad.edu', '2023-01-15');
GO
INSERT INTO asignaturas (nombre, codigo) 
VALUES ('Matemáticas II', 'MAT202');
GO
--Prueba de procedimiento almacenado
EXEC sp_asignar_horario 
    @correo_docente = 'juan.perez@universidad.edu',
    @codigo_asignatura = 'MAT202',
    @dia_semana = 'Martes',
    @hora_inicio = '08:00:00',
    @hora_fin = '10:00:00';
GO
--Creacion de Vista

-- Crear vista para mostrar horarios de docentes con información completa
CREATE VIEW vw_horarios_docentes
AS
SELECT 
    h.id AS horario_id,
    d.nombre_completo AS nombre_docente,
    d.correo AS correo_docente,
    d.fecha_ingreso,
    a.nombre AS nombre_asignatura,
    a.codigo AS codigo_asignatura,
    h.dia_semana,
    h.hora_inicio,
    h.hora_fin,
    -- Campo calculado para mostrar el rango de horas en formato legible
    CONCAT(
        FORMAT(h.hora_inicio, 'hh\:mm tt'), 
        ' - ', 
        FORMAT(h.hora_fin, 'hh\:mm tt')
    ) AS rango_horario,
    -- Campo calculado para duración en minutos
    DATEDIFF(MINUTE, h.hora_inicio, h.hora_fin) AS duracion_minutos
FROM horarios h
INNER JOIN docentes d ON h.id_docente = d.id
INNER JOIN asignaturas a ON h.id_asignatura = a.id;

GO

-- Consultas a Vista

-- Consulta 1: Ver todos los horarios
SELECT * FROM vw_horarios_docentes ORDER BY nombre_docente, dia_semana, hora_inicio;

-- Consulta 2: Horarios de un docente específico
 SELECT * FROM vw_horarios_docentes 
 WHERE correo_docente = 'juan.perez@universidad.edu'
 ORDER BY dia_semana, hora_inicio;

-- Consulta 3: Horarios de un día específico
 SELECT * FROM vw_horarios_docentes 
 WHERE dia_semana = 'Lunes'
 ORDER BY hora_inicio;

-- Consulta 4: Buscar por asignatura
 SELECT * FROM vw_horarios_docentes 
 WHERE codigo_asignatura = 'MAT101';

-- Consulta 5: Resumen de carga horaria por docente
 SELECT 
     nombre_docente,
     correo_docente,
     COUNT(*) AS total_clases,
     SUM(duracion_minutos) AS total_minutos_semana,
    SUM(duracion_minutos) / 60.0 AS total_horas_semana
 FROM vw_horarios_docentes 
 GROUP BY nombre_docente, correo_docente
 ORDER BY total_horas_semana DESC;