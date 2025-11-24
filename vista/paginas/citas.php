<?php
session_start();
if (!isset($_SESSION['id_empleado'])) {
    header('Location: login.php');
    exit;
}

include '../../config/database.php';
$database = new Database();
$connection = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id_cita = isset($_GET['id']) ? $_GET['id'] : null;
$id_mascota = isset($_GET['mascota']) ? $_GET['mascota'] : null;
$cita = null;
$error = '';
$success = '';

// =============================================
// NUEVA CONFIGURACIÓN DE HORARIO
// =============================================
$horarios_atencion = [
    'Lunes' => ['apertura' => '09:00', 'cierre' => '19:00'],
    'Martes' => ['apertura' => '09:00', 'cierre' => '19:00'],
    'Miercoles' => ['apertura' => '09:00', 'cierre' => '19:00'],
    'Jueves' => ['apertura' => '09:00', 'cierre' => '19:00'],
    'Viernes' => ['apertura' => '09:00', 'cierre' => '19:00'],
    'Sabado' => ['apertura' => '09:00', 'cierre' => '14:00'],
    'Domingo' => ['apertura' => null, 'cierre' => null] // Cerrado
];

// Duración de cada servicio en minutos
$duraciones_servicios = [
    1 => 120, // Cirugía Mayor
    2 => 15,  // Desparasitación
    3 => 45,  // Limpieza Dental
    4 => 20,  // Vacunación
    5 => 60,  // Baño y Secado
    6 => 90,  // Corte de Pelo
    7 => 30,  // Consulta General
    8 => 60   // Urgencia
];

// Función para validar horario según día de la semana
function validarHorarioAtencion($fecha_cita, $horarios_atencion) {
    $dia_semana = date('l', strtotime($fecha_cita)); // Obtiene el día en inglés
    $hora_cita = date('H:i', strtotime($fecha_cita));
    
    // Mapear días en inglés a español
    $dias_map = [
        'Monday' => 'Lunes',
        'Tuesday' => 'Martes',
        'Wednesday' => 'Miercoles',
        'Thursday' => 'Jueves',
        'Friday' => 'Viernes',
        'Saturday' => 'Sabado',
        'Sunday' => 'Domingo'
    ];
    
    $dia_espanol = $dias_map[$dia_semana];
    $horario_dia = $horarios_atencion[$dia_espanol];
    
    // Verificar si está cerrado (domingo)
    if ($horario_dia['apertura'] === null) {
        return ['valido' => false, 'mensaje' => "La veterinaria está cerrada los domingos"];
    }
    
    // Verificar horario
    if ($hora_cita < $horario_dia['apertura'] || $hora_cita >= $horario_dia['cierre']) {
        return [
            'valido' => false, 
            'mensaje' => "El horario de atención $dia_espanol es de {$horario_dia['apertura']} a {$horario_dia['cierre']}"
        ];
    }
    
    return ['valido' => true, 'mensaje' => ''];
}

// MEJORA: Obtener empleados según su rol para asignación automática
$empleados_por_rol = [];
if ($_SESSION['cargo'] === 'Administrador' || $_SESSION['cargo'] === 'Recepcionista') {
    // Administrador y Recepcionista pueden ver todos los empleados activos
    $empleados_por_rol = $connection->query("
        SELECT e.*, c.nombre_cargo 
        FROM empleados e 
        JOIN cargos c ON e.id_cargo = c.id_cargo 
        WHERE e.activo = 1 
        ORDER BY c.nombre_cargo, e.nombre
    ")->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Otros usuarios solo ven empleados de su mismo rol
    $empleados_por_rol = $connection->prepare("
        SELECT e.*, c.nombre_cargo 
        FROM empleados e 
        JOIN cargos c ON e.id_cargo = c.id_cargo 
        WHERE e.activo = 1 AND e.id_cargo = ?
        ORDER BY e.nombre
    ");
    $empleados_por_rol->execute([$_SESSION['id_cargo']]);
    $empleados_por_rol = $empleados_por_rol->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'id_mascota' => $_POST['id_mascota'],
        'id_servicio' => $_POST['id_servicio'],
        // MEJORA: Recepcionista y Administrador pueden seleccionar empleado
        'id_veterinario' => (($_SESSION['cargo'] === 'Administrador' || $_SESSION['cargo'] === 'Recepcionista') && isset($_POST['id_veterinario'])) 
            ? $_POST['id_veterinario'] 
            : $_SESSION['id_empleado'],
        'fecha_cita' => $_POST['fecha_cita'],
        'sintomas' => trim($_POST['sintomas']),
        'estado' => $_POST['estado']
    ];

    // Validar horario de atención
    $validacion_horario = validarHorarioAtencion($data['fecha_cita'], $horarios_atencion);
    
    if (!$validacion_horario['valido']) {
        $error = $validacion_horario['mensaje'];
    } else {
        // Obtener duración del servicio seleccionado
        $duracion_cita = $duraciones_servicios[$data['id_servicio']] ?? 30; // Default 30 min si no se encuentra

        // Validar disponibilidad de horario PARA EL EMPLEADO ESPECÍFICO
        $fecha_cita_obj = new DateTime($data['fecha_cita']);
        $fin_cita = clone $fecha_cita_obj;
        $fin_cita->modify("+$duracion_cita minutes");
        
        $inicio_cita_str = $fecha_cita_obj->format('Y-m-d H:i:s');
        $fin_cita_str = $fin_cita->format('Y-m-d H:i:s');

        // MEJORA: Verificar disponibilidad específica del empleado
        $id_empleado_seleccionado = $data['id_veterinario'];
        $id_cita_excluir = ($_POST['action'] === 'update') ? $_POST['id_cita'] : 0;

        // Verificar si el empleado ya tiene una cita en ese horario
        $check_disponibilidad = $connection->prepare("
            SELECT c.id_cita, s.nombre_servicio, c.fecha_cita, 
                   e.nombre as empleado_nombre, e.apellido_paterno as empleado_apellido,
                   TIMEDIFF(DATE_ADD(c.fecha_cita, INTERVAL ? MINUTE), ?) as solapamiento
            FROM citas c 
            JOIN servicios s ON c.id_servicio = s.id_servicio 
            JOIN empleados e ON c.id_veterinario = e.id_empleado 
            WHERE c.id_veterinario = ?
            AND c.estado NOT IN ('Cancelada', 'Completada')
            AND (
                (c.fecha_cita < ? AND DATE_ADD(c.fecha_cita, INTERVAL ? MINUTE) > ?)
                OR (c.fecha_cita >= ? AND c.fecha_cita < ?)
            )
            AND c.id_cita != ?
        ");
        
        // Obtener duración de las citas existentes del empleado
        $duracion_existente_stmt = $connection->prepare("
            SELECT c.id_servicio 
            FROM citas c 
            WHERE c.id_veterinario = ? 
            AND c.estado NOT IN ('Cancelada', 'Completada')
            AND c.id_cita != ?
        ");
        $duracion_existente_stmt->execute([$id_empleado_seleccionado, $id_cita_excluir]);
        $citas_existentes = $duracion_existente_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $cita_conflicto = null;
        foreach ($citas_existentes as $cita_exist) {
            $duracion_exist = $duraciones_servicios[$cita_exist['id_servicio']] ?? 30;
            
            $check_disponibilidad->execute([
                $duracion_exist,
                $inicio_cita_str,
                $id_empleado_seleccionado,
                $fin_cita_str, $duracion_exist, $inicio_cita_str,
                $inicio_cita_str, $fin_cita_str,
                $id_cita_excluir
            ]);
            
            $cita_conflicto = $check_disponibilidad->fetch();
            if ($cita_conflicto) break;
        }

        if ($cita_conflicto) {
            $nombre_servicio_existente = $cita_conflicto['nombre_servicio'];
            $fecha_existente = date('d/m/Y H:i', strtotime($cita_conflicto['fecha_cita']));
            $empleado_existente = $cita_conflicto['empleado_nombre'] . ' ' . $cita_conflicto['empleado_apellido'];
            $error = "El empleado $empleado_existente ya tiene una cita de '$nombre_servicio_existente' programada para $fecha_existente que se solapa con esta cita.";
        } else {
            if ($_POST['action'] === 'create') {
                try {
                    $stmt = $connection->prepare("
                        INSERT INTO citas (id_mascota, id_servicio, id_veterinario, fecha_cita, sintomas, estado) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $data['id_mascota'],
                        $data['id_servicio'],
                        $data['id_veterinario'],
                        $data['fecha_cita'],
                        $data['sintomas'],
                        $data['estado']
                    ]);
                    
                    // MEJORA: Redirección automática con mensaje de éxito
                    $_SESSION['success'] = "Cita agendada exitosamente";
                    header('Location: citas.php?action=list');
                    exit;
                    
                } catch(PDOException $e) {
                    $error = "Error al agendar cita: " . $e->getMessage();
                }
            } elseif ($_POST['action'] === 'update') {
                try {
                    $stmt = $connection->prepare("
                        UPDATE citas 
                        SET id_mascota=?, id_servicio=?, id_veterinario=?, fecha_cita=?, sintomas=?, estado=?
                        WHERE id_cita=?
                    ");
                    $stmt->execute([
                        $data['id_mascota'],
                        $data['id_servicio'],
                        $data['id_veterinario'],
                        $data['fecha_cita'],
                        $data['sintomas'],
                        $data['estado'],
                        $_POST['id_cita']
                    ]);
                    
                    // MEJORA: Redirección automática con mensaje de éxito
                    $_SESSION['success'] = "Cita actualizada exitosamente";
                    header('Location: citas.php?action=list');
                    exit;
                    
                } catch(PDOException $e) {
                    $error = "Error al actualizar cita: " . $e->getMessage();
                }
            }
        }
    }
}

if ($id_cita && $action === 'edit') {
    $stmt = $connection->prepare("
        SELECT c.*, m.nombre_mascota, s.nombre_servicio, e.nombre as veterinario_nombre, 
               e.apellido_paterno as veterinario_apellido, cl.nombre as cliente_nombre
        FROM citas c 
        JOIN mascotas m ON c.id_mascota = m.id_mascota 
        JOIN servicios s ON c.id_servicio = s.id_servicio 
        LEFT JOIN empleados e ON c.id_veterinario = e.id_empleado 
        JOIN clientes cl ON m.id_cliente = cl.id_cliente 
        WHERE c.id_cita = ?
    ");
    $stmt->execute([$id_cita]);
    $cita = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($id_cita && $action === 'delete') {
    try {
        $stmt = $connection->prepare("UPDATE citas SET estado = 'Cancelada' WHERE id_cita = ?");
        $stmt->execute([$id_cita]);
        
        // MEJORA: Redirección automática con mensaje de éxito
        $_SESSION['success'] = "Cita cancelada exitosamente";
        header('Location: citas.php?action=list');
        exit;
        
    } catch(PDOException $e) {
        $error = "Error al cancelar cita: " . $e->getMessage();
    }
}

// Obtener datos para formularios
$mascotas = $connection->query("
    SELECT m.*, c.nombre as cliente_nombre 
    FROM mascotas m 
    JOIN clientes c ON m.id_cliente = c.id_cliente 
    WHERE m.activo = 1 
    ORDER BY m.nombre_mascota
")->fetchAll(PDO::FETCH_ASSOC);

$servicios = $connection->query("SELECT * FROM servicios WHERE activo = 1 ORDER BY nombre_servicio")->fetchAll(PDO::FETCH_ASSOC);

// MEJORA: Obtener empleados según el rol del usuario
if ($_SESSION['cargo'] === 'Administrador' || $_SESSION['cargo'] === 'Recepcionista') {
    $veterinarios = $connection->query("
        SELECT e.*, c.nombre_cargo 
        FROM empleados e 
        JOIN cargos c ON e.id_cargo = c.id_cargo 
        WHERE e.activo = 1 
        ORDER BY c.nombre_cargo, e.nombre
    ")->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Para otros empleados, solo pueden asignarse a sí mismos
    $veterinarios = $connection->prepare("
        SELECT e.*, c.nombre_cargo 
        FROM empleados e 
        JOIN cargos c ON e.id_cargo = c.id_cargo 
        WHERE e.id_empleado = ? AND e.activo = 1
    ");
    $veterinarios->execute([$_SESSION['id_empleado']]);
    $veterinarios = $veterinarios->fetchAll(PDO::FETCH_ASSOC);
}

// Obtener lista de citas
if ($id_mascota) {
    $stmt = $connection->prepare("
        SELECT c.*, m.nombre_mascota, s.nombre_servicio, 
               e.nombre as veterinario_nombre, e.apellido_paterno as veterinario_apellido,
               c2.nombre_cargo as veterinario_cargo,
               cl.nombre as cliente_nombre
        FROM citas c 
        JOIN mascotas m ON c.id_mascota = m.id_mascota 
        JOIN servicios s ON c.id_servicio = s.id_servicio 
        LEFT JOIN empleados e ON c.id_veterinario = e.id_empleado 
        LEFT JOIN cargos c2 ON e.id_cargo = c2.id_cargo 
        JOIN clientes cl ON m.id_cliente = cl.id_cliente 
        WHERE c.id_mascota = ? 
        ORDER BY c.fecha_cita DESC
    ");
    $stmt->execute([$id_mascota]);
} else {
    $stmt = $connection->query("
        SELECT c.*, m.nombre_mascota, s.nombre_servicio, 
               e.nombre as veterinario_nombre, e.apellido_paterno as veterinario_apellido,
               c2.nombre_cargo as veterinario_cargo,
               cl.nombre as cliente_nombre
        FROM citas c 
        JOIN mascotas m ON c.id_mascota = m.id_mascota 
        JOIN servicios s ON c.id_servicio = s.id_servicio 
        LEFT JOIN empleados e ON c.id_veterinario = e.id_empleado 
        LEFT JOIN cargos c2 ON e.id_cargo = c2.id_cargo 
        JOIN clientes cl ON m.id_cliente = cl.id_cliente 
        ORDER BY c.fecha_cita DESC
        LIMIT 50
    ");
}
$citas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// MEJORA: Mostrar mensajes de éxito desde la sesión
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Citas - Maskotita Vet</title>
    <link rel="stylesheet" href="../estilos/crud.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .success-with-password {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 5px;
            padding: 15px;
            margin: 15px 0;
        }
        .field-error {
            border-color: #dc3545 !important;
        }
        .field-success {
            border-color: #28a745 !important;
        }
        .empleado-info {
            background: #e7f3ff;
            padding: 10px 15px;
            border-radius: 5px;
            border-left: 4px solid #26667F;
            margin: 10px 0;
        }
        .empleado-asignado {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            background: #f8f9fa;
            border-radius: 5px;
            margin: 5px 0;
        }
        .empleado-cargo {
            font-size: 12px;
            color: #666;
            margin-left: auto;
        }
        .disponibilidad-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 10px;
            margin: 10px 0;
            font-size: 14px;
        }
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            .action-buttons {
                flex-direction: column;
                gap: 5px;
            }
            .action-buttons .btn {
                margin: 2px 0;
            }
        }
        .table-responsive {
            overflow-x: auto;
        }
        .horario-info {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #2196f3;
        }
        .horario-dias {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        .dia-horario {
            padding: 8px;
            background: white;
            border-radius: 5px;
            border-left: 3px solid #2196f3;
        }
        .dia-cerrado {
            background: #ffebee;
            border-left-color: #f44336;
            color: #c62828;
        }
        .badge-cargo {
            background: #6c757d;
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            margin-left: 5px;
        }
    </style>
</head>
<body>
    <div class="crud-container">
        <header class="crud-header">
            <h1><i class="fas fa-calendar-alt"></i> Gestión de Citas</h1>
            <div class="header-actions">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Inicio
                </a>
                <?php if ($id_mascota): ?>
                <a href="mascotas.php" class="btn btn-secondary">
                    <i class="fas fa-paw"></i> Volver a Mascotas
                </a>
                <?php endif; ?>
                <a href="citas.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nueva Cita
                </a>
            </div>
        </header>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success success-with-password">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'create' || $action === 'edit'): ?>
        <section class="form-section">
            <div class="section-header">
                <h2><?php echo $action === 'create' ? '<i class="fas fa-plus"></i> Nueva Cita' : '<i class="fas fa-edit"></i> Editar Cita'; ?></h2>
                <a href="citas.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver a Citas
                </a>
            </div>
            
            <!-- Información del empleado asignado -->
            <div class="empleado-info">
                <h4 style="margin: 0 0 10px 0; color: #26667F;">
                    <i class="fas fa-user-md"></i> Información del Empleado
                </h4>
                <?php if ($_SESSION['cargo'] === 'Administrador' || $_SESSION['cargo'] === 'Recepcionista'): ?>
                    <p>Puedes asignar esta cita a cualquier empleado disponible. El sistema verificará la disponibilidad del empleado seleccionado.</p>
                <?php else: ?>
                    <div class="empleado-asignado">
                        <i class="fas fa-user-circle"></i>
                        <div>
                            <strong><?php echo $_SESSION['nombre'] . ' ' . $_SESSION['apellido_paterno']; ?></strong>
                            <div class="empleado-cargo"><?php echo $_SESSION['cargo']; ?></div>
                        </div>
                    </div>
                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;">
                        Esta cita será asignada automáticamente a tu nombre.
                    </p>
                <?php endif; ?>
            </div>

            <!-- Información de disponibilidad por empleado -->
            <div class="disponibilidad-info">
                <h4 style="margin: 0 0 5px 0; color: #856404;">
                    <i class="fas fa-info-circle"></i> Información de Disponibilidad
                </h4>
                <p style="margin: 0; font-size: 14px;">
                    El sistema verificará automáticamente que el empleado seleccionado esté disponible en el horario elegido.
                    No se permitirán citas solapadas para el mismo empleado.
                </p>
            </div>

            <!-- Información del horario actualizada -->
            <div class="horario-info">
                <h4 style="margin: 0 0 10px 0; color: #1976d2;">
                    <i class="fas fa-info-circle"></i> Horario de Atención
                </h4>
                <div class="horario-dias">
                    <?php foreach ($horarios_atencion as $dia => $horario): ?>
                        <div class="dia-horario <?php echo ($horario['apertura'] === null) ? 'dia-cerrado' : ''; ?>">
                            <strong><?php echo $dia; ?>:</strong><br>
                            <?php if ($horario['apertura'] === null): ?>
                                <span style="color: #c62828;">Cerrado</span>
                            <?php else: ?>
                                <?php echo $horario['apertura']; ?> - <?php echo $horario['cierre']; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p style="margin: 10px 0 0 0; font-size: 12px; color: #666;">
                    Cada servicio tiene una duración específica. El sistema verificará automáticamente la disponibilidad del empleado seleccionado.
                </p>
            </div>

            <form method="POST" class="crud-form" id="formCita">
                <input type="hidden" name="action" value="<?php echo $action === 'edit' ? 'update' : 'create'; ?>">
                <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="id_cita" value="<?php echo $cita['id_cita']; ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="id_mascota">Mascota *</label>
                        <select id="id_mascota" name="id_mascota" required>
                            <option value="">Selecciona una mascota</option>
                            <?php foreach ($mascotas as $mas): ?>
                                <option value="<?php echo $mas['id_mascota']; ?>"
                                    <?php echo (($cita && $cita['id_mascota'] == $mas['id_mascota']) || $id_mascota == $mas['id_mascota']) ? 'selected' : ''; ?>>
                                    <?php echo $mas['nombre_mascota'] . ' - ' . $mas['cliente_nombre']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="id_servicio">Servicio *</label>
                        <select id="id_servicio" name="id_servicio" required>
                            <option value="">Selecciona un servicio</option>
                            <?php foreach ($servicios as $serv): 
                                $duracion = $duraciones_servicios[$serv['id_servicio']] ?? 30;
                                $horas = floor($duracion / 60);
                                $minutos = $duracion % 60;
                                $duracion_texto = $horas > 0 ? "{$horas}h {$minutos}min" : "{$minutos}min";
                            ?>
                                <option value="<?php echo $serv['id_servicio']; ?>"
                                    <?php echo ($cita && $cita['id_servicio'] == $serv['id_servicio']) ? 'selected' : ''; ?>
                                    data-duracion="<?php echo $duracion; ?>">
                                    <?php echo $serv['nombre_servicio'] . ' - ' . $duracion_texto . ' ($' . number_format($serv['costo'], 2) . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- MEJORA: Selector de empleado para Administrador y Recepcionista -->
                    <?php if ($_SESSION['cargo'] === 'Administrador' || $_SESSION['cargo'] === 'Recepcionista'): ?>
                    <div class="form-group">
                        <label for="id_veterinario">Empleado Responsable *</label>
                        <select id="id_veterinario" name="id_veterinario" required>
                            <option value="">Selecciona un empleado</option>
                            <?php foreach ($veterinarios as $vet): ?>
                                <option value="<?php echo $vet['id_empleado']; ?>"
                                    <?php echo ($cita && $cita['id_veterinario'] == $vet['id_empleado']) ? 'selected' : ''; ?>>
                                    <?php echo $vet['nombre'] . ' ' . $vet['apellido_paterno']; ?>
                                    <span class="badge-cargo"><?php echo $vet['nombre_cargo']; ?></span>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                        <input type="hidden" name="id_veterinario" value="<?php echo $_SESSION['id_empleado']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="fecha_cita">Fecha y Hora *</label>
                        <input type="datetime-local" id="fecha_cita" name="fecha_cita" required
                               value="<?php echo $cita ? date('Y-m-d\TH:i', strtotime($cita['fecha_cita'])) : ''; ?>"
                               min="<?php echo date('Y-m-d\T00:00'); ?>"
                               step="300">
                        <small style="color: #666; font-size: 12px;">Consulte el horario de atención arriba</small>
                        <div id="duracion-info" style="margin-top: 5px; font-size: 12px; color: #2196f3;"></div>
                        <div id="horario-info" style="margin-top: 5px; font-size: 12px; color: #666;"></div>
                        <div id="disponibilidad-empleado" style="margin-top: 5px; font-size: 12px;"></div>
                    </div>

                    <div class="form-group">
                        <label for="estado">Estado *</label>
                        <select id="estado" name="estado" required>
                            <option value="Programada" <?php echo ($cita && $cita['estado'] == 'Programada') ? 'selected' : ''; ?>>Programada</option>
                            <option value="Confirmada" <?php echo ($cita && $cita['estado'] == 'Confirmada') ? 'selected' : ''; ?>>Confirmada</option>
                            <option value="En Proceso" <?php echo ($cita && $cita['estado'] == 'En Proceso') ? 'selected' : ''; ?>>En Proceso</option>
                            <option value="Completada" <?php echo ($cita && $cita['estado'] == 'Completada') ? 'selected' : ''; ?>>Completada</option>
                            <option value="Cancelada" <?php echo ($cita && $cita['estado'] == 'Cancelada') ? 'selected' : ''; ?>>Cancelada</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="sintomas">Síntomas o Motivo de la Consulta</label>
                        <textarea id="sintomas" name="sintomas" rows="3"><?php echo $cita ? $cita['sintomas'] : ''; ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> 
                        <?php echo $action === 'create' ? 'Agendar Cita' : 'Actualizar Cita'; ?>
                    </button>
                    <a href="citas.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </a>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
        <section class="list-section">
            <div class="section-header">
                <h2>Lista de Citas</h2>
                <div class="search-box">
                    <input type="text" id="search" placeholder="Buscar citas...">
                    <i class="fas fa-search"></i>
                </div>
            </div>

            <div class="table-responsive">
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Mascota</th>
                            <th>Servicio</th>
                            <th>Empleado</th>
                            <th>Cargo</th>
                            <th>Estado</th>
                            <th>Cliente</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($citas)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 20px;">
                                    No hay citas programadas.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($citas as $cit): 
                                $duracion = $duraciones_servicios[$cit['id_servicio']] ?? 30;
                                $horas = floor($duracion / 60);
                                $minutos = $duracion % 60;
                                $duracion_texto = $horas > 0 ? "{$horas}h {$minutos}min" : "{$minutos}min";
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo date('d/m/Y', strtotime($cit['fecha_cita'])); ?></strong><br>
                                    <small><?php echo date('H:i', strtotime($cit['fecha_cita'])); ?></small><br>
                                    <small style="color: #666;">Duración: <?php echo $duracion_texto; ?></small>
                                </td>
                                <td><?php echo $cit['nombre_mascota']; ?></td>
                                <td><?php echo $cit['nombre_servicio']; ?></td>
                                <td>
                                    <?php if ($cit['veterinario_nombre']): ?>
                                        <strong><?php echo $cit['veterinario_nombre'] . ' ' . $cit['veterinario_apellido']; ?></strong>
                                    <?php else: ?>
                                        <span class="text-muted">No asignado</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($cit['veterinario_cargo']): ?>
                                        <span class="badge badge-<?php echo strtolower($cit['veterinario_cargo']); ?>">
                                            <?php echo $cit['veterinario_cargo']; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo strtolower($cit['estado']); ?>">
                                        <?php echo $cit['estado']; ?>
                                    </span>
                                </td>
                                <td><?php echo $cit['cliente_nombre']; ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="citas.php?action=edit&id=<?php echo $cit['id_cita']; ?>" class="btn btn-sm btn-warning" title="Editar cita">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="citas.php?action=delete&id=<?php echo $cit['id_cita']; ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('¿Estás seguro de cancelar la cita de <?php echo addslashes($cit['nombre_mascota']); ?>?')" 
                                           title="Cancelar cita">
                                            <i class="fas fa-calendar-times"></i>
                                        </a>
                                        <?php if ($cit['estado'] === 'Completada'): ?>
                                        <a href="pagos.php?cita=<?php echo $cit['id_cita']; ?>" class="btn btn-sm btn-success" title="Registrar pago">
                                            <i class="fas fa-money-bill-wave"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>
    </div>

    <script>
        // Datos de horarios para validación en JavaScript
        const horariosAtencion = <?php echo json_encode($horarios_atencion); ?>;
        
        // Búsqueda en tiempo real
        const searchField = document.getElementById('search');
        if (searchField) {
            searchField.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const rows = document.querySelectorAll('.crud-table tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            });
        }

        // Mostrar duración del servicio seleccionado
        document.getElementById('id_servicio').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const duracion = selectedOption.getAttribute('data-duracion');
            const duracionInfo = document.getElementById('duracion-info');
            
            if (duracion) {
                const horas = Math.floor(duracion / 60);
                const minutos = duracion % 60;
                let textoDuracion = '';
                
                if (horas > 0) {
                    textoDuracion = `${horas} hora${horas > 1 ? 's' : ''} ${minutos > 0 ? `y ${minutos} minutos` : ''}`;
                } else {
                    textoDuracion = `${minutos} minutos`;
                }
                
                duracionInfo.innerHTML = `<i class="fas fa-clock"></i> Duración estimada: ${textoDuracion}`;
            } else {
                duracionInfo.innerHTML = '';
            }
        });

        // Validación de horario en el cliente
        document.getElementById('fecha_cita').addEventListener('change', function() {
            const fechaSeleccionada = new Date(this.value);
            const diaSemana = fechaSeleccionada.toLocaleDateString('es-ES', { weekday: 'long' });
            const hora = fechaSeleccionada.getHours();
            const minutos = fechaSeleccionada.getMinutes();
            const horaFormateada = `${hora.toString().padStart(2, '0')}:${minutos.toString().padStart(2, '0')}`;
            
            const horarioInfo = document.getElementById('horario-info');
            
            // Mapear días en español
            const diasMap = {
                'lunes': 'Lunes',
                'martes': 'Martes',
                'miércoles': 'Miercoles',
                'jueves': 'Jueves',
                'viernes': 'Viernes',
                'sábado': 'Sabado',
                'domingo': 'Domingo'
            };
            
            const diaEspanol = diasMap[diaSemana.toLowerCase()];
            const horarioDia = horariosAtencion[diaEspanol];
            
            if (!horarioDia || !horarioDia.apertura) {
                horarioInfo.innerHTML = `<i class="fas fa-times-circle" style="color: #dc3545;"></i> La veterinaria está cerrada los ${diaEspanol}`;
                this.setCustomValidity('Horario no válido');
                return;
            }
            
            if (horaFormateada < horarioDia.apertura || horaFormateada >= horarioDia.cierre) {
                horarioInfo.innerHTML = `<i class="fas fa-times-circle" style="color: #dc3545;"></i> Horario no válido. ${diaEspanol}: ${horarioDia['apertura']} - ${horarioDia['cierre']}`;
                this.setCustomValidity('Horario no válido');
            } else {
                horarioInfo.innerHTML = `<i class="fas fa-check-circle" style="color: #28a745;"></i> Horario válido. ${diaEspanol}: ${horarioDia['apertura']} - ${horarioDia['cierre']}`;
                this.setCustomValidity('');
            }
        });

        // Disparar el evento change al cargar la página si hay un servicio seleccionado
        document.addEventListener('DOMContentLoaded', function() {
            const servicioSelect = document.getElementById('id_servicio');
            if (servicioSelect.value) {
                servicioSelect.dispatchEvent(new Event('change'));
            }
            
            // Scroll automático a mensajes
            const alertMessages = document.querySelectorAll('.alert');
            if (alertMessages.length > 0) {
                alertMessages[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    </script>
</body>
</html>