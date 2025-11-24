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
$id_servicio = isset($_GET['id']) ? $_GET['id'] : null;
$servicio = null;
$error = '';
$success = '';

// MEJORA: Obtener empleados según su rol para asignación de servicios
$empleados_por_rol = [];
if ($_SESSION['cargo'] === 'Administrador') {
    // Administrador puede ver todos los empleados activos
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
        'nombre_servicio' => trim($_POST['nombre_servicio']),
        'tipo_servicio' => $_POST['tipo_servicio'],
        'descripcion' => trim($_POST['descripcion']),
        'duracion_estimada' => $_POST['duracion_estimada'] ?: null,
        'costo' => $_POST['costo'],
        'precio_variable' => isset($_POST['precio_variable']) ? 1 : 0,
        // MEJORA: Asignar empleado responsable del servicio
        'id_empleado_responsable' => ($_SESSION['cargo'] === 'Administrador' && isset($_POST['id_empleado_responsable'])) 
            ? $_POST['id_empleado_responsable'] 
            : $_SESSION['id_empleado']
    ];

    // Si es precio variable, guardar 0 en costo
    if ($data['precio_variable']) {
        $data['costo'] = 0;
    }

    if ($_POST['action'] === 'create') {
        try {
            $stmt = $connection->prepare("
                INSERT INTO servicios (nombre_servicio, tipo_servicio, descripcion, duracion_estimada, costo, precio_variable, id_empleado_responsable) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['nombre_servicio'],
                $data['tipo_servicio'],
                $data['descripcion'],
                $data['duracion_estimada'],
                $data['costo'],
                $data['precio_variable'],
                $data['id_empleado_responsable']
            ]);
            
            // MEJORA: Redirección automática con mensaje de éxito
            $_SESSION['success'] = "Servicio creado exitosamente";
            header('Location: servicios.php?action=list');
            exit;
            
        } catch(PDOException $e) {
            $error = "Error al crear servicio: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'update') {
        try {
            $stmt = $connection->prepare("
                UPDATE servicios 
                SET nombre_servicio=?, tipo_servicio=?, descripcion=?, duracion_estimada=?, costo=?, precio_variable=?, id_empleado_responsable=?
                WHERE id_servicio=?
            ");
            $stmt->execute([
                $data['nombre_servicio'],
                $data['tipo_servicio'],
                $data['descripcion'],
                $data['duracion_estimada'],
                $data['costo'],
                $data['precio_variable'],
                $data['id_empleado_responsable'],
                $_POST['id_servicio']
            ]);
            
            // MEJORA: Redirección automática con mensaje de éxito
            $_SESSION['success'] = "Servicio actualizado exitosamente";
            header('Location: servicios.php?action=list');
            exit;
            
        } catch(PDOException $e) {
            $error = "Error al actualizar servicio: " . $e->getMessage();
        }
    }
}

if ($id_servicio && $action === 'edit') {
    $stmt = $connection->prepare("
        SELECT s.*, e.nombre as empleado_nombre, e.apellido_paterno as empleado_apellido, c.nombre_cargo
        FROM servicios s 
        LEFT JOIN empleados e ON s.id_empleado_responsable = e.id_empleado 
        LEFT JOIN cargos c ON e.id_cargo = c.id_cargo 
        WHERE s.id_servicio = ?
    ");
    $stmt->execute([$id_servicio]);
    $servicio = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($id_servicio && $action === 'delete') {
    try {
        $stmt = $connection->prepare("UPDATE servicios SET activo = 0 WHERE id_servicio = ?");
        $stmt->execute([$id_servicio]);
        
        // MEJORA: Redirección automática con mensaje de éxito
        $_SESSION['success'] = "Servicio eliminado exitosamente";
        header('Location: servicios.php?action=list');
        exit;
        
    } catch(PDOException $e) {
        $error = "Error al eliminar servicio: " . $e->getMessage();
    }
}

// MEJORA: Obtener servicios con información del empleado responsable
$stmt = $connection->query("
    SELECT s.*, e.nombre as empleado_nombre, e.apellido_paterno as empleado_apellido, c.nombre_cargo
    FROM servicios s 
    LEFT JOIN empleados e ON s.id_empleado_responsable = e.id_empleado 
    LEFT JOIN cargos c ON e.id_cargo = c.id_cargo 
    WHERE s.activo = 1 
    ORDER BY s.tipo_servicio, s.nombre_servicio
");
$servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Gestión de Servicios - Maskotita Vet</title>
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
        .precio-variable-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 10px;
            margin: 10px 0;
            font-size: 14px;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
        }
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
        }
        .checkbox-group label {
            margin: 0;
            font-weight: 500;
            cursor: pointer;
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
        .badge-variable {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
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
            <h1><i class="fas fa-concierge-bell"></i> Gestión de Servicios</h1>
            <div class="header-actions">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Inicio
                </a>
                <?php if ($_SESSION['cargo'] === 'Administrador'): ?>
                <a href="servicios.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nuevo Servicio
                </a>
                <?php endif; ?>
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

        <?php if (($action === 'create' || $action === 'edit') && $_SESSION['cargo'] === 'Administrador'): ?>
        <section class="form-section">
            <h2><?php echo $action === 'create' ? 'Nuevo Servicio' : 'Editar Servicio'; ?></h2>
            
            <!-- MEJORA: Información del empleado responsable -->
            <div class="empleado-info">
                <h4 style="margin: 0 0 10px 0; color: #26667F;">
                    <i class="fas fa-user-tie"></i> Empleado Responsable
                </h4>
                <?php if ($_SESSION['cargo'] === 'Administrador'): ?>
                    <p>Selecciona el empleado responsable de realizar este servicio.</p>
                <?php else: ?>
                    <div class="empleado-asignado">
                        <i class="fas fa-user-circle"></i>
                        <div>
                            <strong><?php echo $_SESSION['nombre'] . ' ' . $_SESSION['apellido_paterno']; ?></strong>
                            <div class="empleado-cargo"><?php echo $_SESSION['cargo']; ?></div>
                        </div>
                    </div>
                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #666;">
                        Este servicio será asignado automáticamente a tu nombre.
                    </p>
                <?php endif; ?>
            </div>

            <form method="POST" class="crud-form" id="formServicio">
                <input type="hidden" name="action" value="<?php echo $action === 'edit' ? 'update' : 'create'; ?>">
                <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="id_servicio" value="<?php echo $servicio['id_servicio']; ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombre_servicio">Nombre del Servicio *</label>
                        <input type="text" id="nombre_servicio" name="nombre_servicio" required
                               value="<?php echo $servicio ? htmlspecialchars($servicio['nombre_servicio']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="tipo_servicio">Tipo de Servicio *</label>
                        <select id="tipo_servicio" name="tipo_servicio" required>
                            <option value="">Selecciona un tipo</option>
                            <option value="Médico" <?php echo ($servicio && $servicio['tipo_servicio'] == 'Médico') ? 'selected' : ''; ?>>Médico</option>
                            <option value="Estético" <?php echo ($servicio && $servicio['tipo_servicio'] == 'Estético') ? 'selected' : ''; ?>>Estético</option>
                            <option value="Consulta" <?php echo ($servicio && $servicio['tipo_servicio'] == 'Consulta') ? 'selected' : ''; ?>>Consulta</option>
                            <option value="Urgencia" <?php echo ($servicio && $servicio['tipo_servicio'] == 'Urgencia') ? 'selected' : ''; ?>>Urgencia</option>
                            <option value="Cirugía" <?php echo ($servicio && $servicio['tipo_servicio'] == 'Cirugía') ? 'selected' : ''; ?>>Cirugía</option>
                            <option value="Hospitalización" <?php echo ($servicio && $servicio['tipo_servicio'] == 'Hospitalización') ? 'selected' : ''; ?>>Hospitalización</option>
                        </select>
                    </div>

                    <!-- MEJORA: Selector de empleado responsable solo para administradores -->
                    <?php if ($_SESSION['cargo'] === 'Administrador'): ?>
                    <div class="form-group">
                        <label for="id_empleado_responsable">Empleado Responsable *</label>
                        <select id="id_empleado_responsable" name="id_empleado_responsable" required>
                            <option value="">Selecciona un empleado</option>
                            <?php foreach ($empleados_por_rol as $emp): ?>
                                <option value="<?php echo $emp['id_empleado']; ?>"
                                    <?php echo ($servicio && $servicio['id_empleado_responsable'] == $emp['id_empleado']) ? 'selected' : ''; ?>>
                                    <?php echo $emp['nombre'] . ' ' . $emp['apellido_paterno']; ?>
                                    <span class="badge-cargo"><?php echo $emp['nombre_cargo']; ?></span>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                        <input type="hidden" name="id_empleado_responsable" value="<?php echo $_SESSION['id_empleado']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="duracion_estimada">Duración Estimada (minutos)</label>
                        <input type="number" id="duracion_estimada" name="duracion_estimada"
                               value="<?php echo $servicio ? $servicio['duracion_estimada'] : ''; ?>"
                               placeholder="Ej: 30, 60" min="1">
                    </div>

                    <div class="form-group">
                        <label for="costo">Costo *</label>
                        <input type="number" id="costo" name="costo" step="0.01" 
                               value="<?php echo $servicio ? $servicio['costo'] : ''; ?>"
                               placeholder="0.00" min="0"
                               <?php echo ($servicio && $servicio['precio_variable'] == 1) ? 'disabled' : 'required'; ?>>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="precio_variable" name="precio_variable" value="1"
                                   <?php echo ($servicio && $servicio['precio_variable'] == 1) ? 'checked' : ''; ?>>
                            <label for="precio_variable">Precio variable (depende del caso)</label>
                        </div>
                        
                        <div id="precio_variable_info" class="precio-variable-info" 
                             style="display: <?php echo ($servicio && $servicio['precio_variable'] == 1) ? 'block' : 'none'; ?>;">
                            <i class="fas fa-info-circle"></i> 
                            Este servicio no tiene un precio fijo. El costo se determinará según la complejidad del caso.
                        </div>
                    </div>

                    <div class="form-group full-width">
                        <label for="descripcion">Descripción</label>
                        <textarea id="descripcion" name="descripcion" rows="4" placeholder="Describe los detalles del servicio..."><?php echo $servicio ? htmlspecialchars($servicio['descripcion']) : ''; ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> 
                        <?php echo $action === 'create' ? 'Crear Servicio' : 'Actualizar Servicio'; ?>
                    </button>
                    <a href="servicios.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
        <section class="list-section">
            <div class="section-header">
                <h2>Lista de Servicios (<?php echo count($servicios); ?>)</h2>
                <div class="search-box">
                    <input type="text" id="search" placeholder="Buscar servicios...">
                    <i class="fas fa-search"></i>
                </div>
            </div>

            <div class="table-responsive">
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Tipo</th>
                            <th>Duración</th>
                            <th>Costo</th>
                            <th>Empleado Responsable</th>
                            <th>Cargo</th>
                            <th>Descripción</th>
                            <?php if ($_SESSION['cargo'] === 'Administrador'): ?>
                            <th>Acciones</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($servicios)): ?>
                            <tr>
                                <td colspan="<?php echo ($_SESSION['cargo'] === 'Administrador') ? '8' : '7'; ?>" style="text-align: center; padding: 20px;">
                                    No hay servicios registrados.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($servicios as $serv): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($serv['nombre_servicio']); ?></strong></td>
                                <td>
                                    <span class="badge badge-<?php echo strtolower($serv['tipo_servicio']); ?>">
                                        <?php echo $serv['tipo_servicio']; ?>
                                    </span>
                                </td>
                                <td><?php echo $serv['duracion_estimada'] ? $serv['duracion_estimada'] . ' min' : 'N/A'; ?></td>
                                <td>
                                    <?php if ($serv['precio_variable'] == 1): ?>
                                        <span class="badge badge-variable">
                                            <i class="fas fa-exchange-alt"></i> Variable
                                        </span>
                                    <?php else: ?>
                                        $<?php echo number_format($serv['costo'], 2); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($serv['empleado_nombre']): ?>
                                        <strong><?php echo $serv['empleado_nombre'] . ' ' . $serv['empleado_apellido']; ?></strong>
                                    <?php else: ?>
                                        <span class="text-muted">No asignado</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($serv['nombre_cargo']): ?>
                                        <span class="badge badge-<?php echo strtolower($serv['nombre_cargo']); ?>">
                                            <?php echo $serv['nombre_cargo']; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $serv['descripcion'] ? substr(htmlspecialchars($serv['descripcion']), 0, 50) . '...' : 'N/A'; ?></td>
                                <?php if ($_SESSION['cargo'] === 'Administrador'): ?>
                                <td>
                                    <div class="action-buttons">
                                        <a href="servicios.php?action=edit&id=<?php echo $serv['id_servicio']; ?>" class="btn btn-sm btn-warning" title="Editar servicio">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="servicios.php?action=delete&id=<?php echo $serv['id_servicio']; ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('¿Estás seguro de eliminar el servicio <?php echo addslashes($serv['nombre_servicio']); ?>?')" 
                                           title="Eliminar servicio">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                                <?php endif; ?>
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

        // Manejo del precio variable
        document.addEventListener('DOMContentLoaded', function() {
            const precioVariableCheckbox = document.getElementById('precio_variable');
            const costoInput = document.getElementById('costo');
            const precioVariableInfo = document.getElementById('precio_variable_info');
            
            if (precioVariableCheckbox && costoInput) {
                precioVariableCheckbox.addEventListener('change', function() {
                    if (this.checked) {
                        costoInput.disabled = true;
                        costoInput.removeAttribute('required');
                        costoInput.value = '0';
                        precioVariableInfo.style.display = 'block';
                    } else {
                        costoInput.disabled = false;
                        costoInput.setAttribute('required', 'required');
                        costoInput.value = '';
                        precioVariableInfo.style.display = 'none';
                    }
                });
            }

            // Validación del formulario
            const form = document.getElementById('formServicio');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const nombre = document.getElementById('nombre_servicio');
                    const tipo = document.getElementById('tipo_servicio');
                    const precioVariable = document.getElementById('precio_variable');
                    const costo = document.getElementById('costo');
                    
                    let valid = true;
                    
                    if (!nombre.value.trim()) {
                        nombre.classList.add('field-error');
                        valid = false;
                    } else {
                        nombre.classList.remove('field-error');
                    }
                    
                    if (!tipo.value) {
                        tipo.classList.add('field-error');
                        valid = false;
                    } else {
                        tipo.classList.remove('field-error');
                    }
                    
                    if (!precioVariable.checked && !costo.value) {
                        costo.classList.add('field-error');
                        valid = false;
                    } else {
                        costo.classList.remove('field-error');
                    }
                    
                    if (!valid) {
                        e.preventDefault();
                        alert('Por favor, completa los campos obligatorios marcados en rojo.');
                    }
                });
            }

            // Remover error cuando el usuario empiece a escribir
            const inputs = document.querySelectorAll('input[required], select[required]');
            inputs.forEach(input => {
                input.addEventListener('input', function() {
                    if (this.value.trim()) {
                        this.classList.remove('field-error');
                    }
                });
                
                input.addEventListener('change', function() {
                    if (this.value.trim()) {
                        this.classList.remove('field-error');
                    }
                });
            });

            // Scroll automático a mensajes
            const alertMessages = document.querySelectorAll('.alert');
            if (alertMessages.length > 0) {
                alertMessages[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    </script>
</body>
</html>