<?php
session_start();
if (!isset($_SESSION['id_empleado']) || $_SESSION['cargo'] !== 'Administrador') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../../config/database.php';

try {
    $database = new Database();
    $connection = $database->getConnection();
    
    if (!$connection) {
        throw new Exception("No se pudo conectar a la base de datos");
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id_empleado = isset($_GET['id']) ? $_GET['id'] : null;
$empleado = null;
$error = '';
$success = '';
$password_generada = '';

// Función mejorada para generar contraseña segura
function generarContrasenaSegura($longitud = 12) {
    $mayusculas = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $minusculas = 'abcdefghijklmnopqrstuvwxyz';
    $numeros = '0123456789';
    $simbolos = '!@#$%^&*()_+-=[]{}|;:,.<>?';
    
    $todos = $mayusculas . $minusculas . $numeros . $simbolos;
    $contrasena = '';
    
    // Asegurar al menos un carácter de cada tipo
    $contrasena .= $mayusculas[rand(0, strlen($mayusculas) - 1)];
    $contrasena .= $minusculas[rand(0, strlen($minusculas) - 1)];
    $contrasena .= $numeros[rand(0, strlen($numeros) - 1)];
    $contrasena .= $simbolos[rand(0, strlen($simbolos) - 1)];
    
    // Completar el resto
    for ($i = 4; $i < $longitud; $i++) {
        $contrasena .= $todos[rand(0, strlen($todos) - 1)];
    }
    
    return str_shuffle($contrasena);
}

// Función para validar datos del empleado
function validarDatosEmpleado($data) {
    $errores = [];
    
    // Validar ID de usuario (formato: 3 letras + 3 números)
    if (!preg_match('/^[A-Z]{3}\d{3}$/', $data['id_usuario'])) {
        $errores[] = "El ID de usuario debe tener 3 letras mayúsculas seguidas de 3 números (ej: ADM001)";
    }
    
    // Validar email
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El formato del email no es válido";
    }
    
    // Validar teléfono (opcional pero si existe debe tener 10 dígitos)
    if (!empty($data['telefono']) && !preg_match('/^\d{10}$/', $data['telefono'])) {
        $errores[] = "El teléfono debe tener exactamente 10 dígitos";
    }
    
    // Validar salario
    if ($data['salario'] <= 0) {
        $errores[] = "El salario debe ser mayor a 0";
    }
    
    // Validar fecha de contratación
    if ($data['fecha_contratacion'] > date('Y-m-d')) {
        $errores[] = "La fecha de contratación no puede ser futura";
    }
    
    // Validar campos obligatorios
    if (empty($data['nombre'])) {
        $errores[] = "El nombre es obligatorio";
    }
    
    if (empty($data['apellido_paterno'])) {
        $errores[] = "El apellido paterno es obligatorio";
    }
    
    if (empty($data['id_cargo'])) {
        $errores[] = "El cargo es obligatorio";
    }
    
    return $errores;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'create') {
        $data = [
            'id_usuario' => trim($_POST['id_usuario']),
            'id_cargo' => $_POST['id_cargo'],
            'nombre' => trim($_POST['nombre']),
            'apellido_paterno' => trim($_POST['apellido_paterno']),
            'apellido_materno' => trim($_POST['apellido_materno']),
            'email' => trim($_POST['email']),
            'telefono' => trim($_POST['telefono']),
            'fecha_contratacion' => $_POST['fecha_contratacion'],
            'salario' => $_POST['salario']
        ];

        // Validar datos antes de procesar
        $erroresValidacion = validarDatosEmpleado($data);
        
        if (empty($erroresValidacion)) {
            try {
                $password_default = generarContrasenaSegura();
                $password_hash = password_hash($password_default, PASSWORD_DEFAULT);
                
                // Verificar si el ID de usuario ya existe
                $stmtCheck = $connection->prepare("SELECT id_empleado FROM empleados WHERE id_usuario = ?");
                $stmtCheck->execute([$data['id_usuario']]);
                if ($stmtCheck->fetch()) {
                    $error = "Error: El ID de usuario '{$data['id_usuario']}' ya existe.";
                } else {
                    $stmt = $connection->prepare("
                        INSERT INTO empleados (id_usuario, id_cargo, nombre, apellido_paterno, apellido_materno, email, telefono, password_hash, fecha_contratacion, salario) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $result = $stmt->execute([
                        $data['id_usuario'],
                        $data['id_cargo'],
                        $data['nombre'],
                        $data['apellido_paterno'],
                        $data['apellido_materno'],
                        $data['email'],
                        $data['telefono'],
                        $password_hash,
                        $data['fecha_contratacion'],
                        $data['salario']
                    ]);
                    
                    if ($result) {
                        $success = "Empleado creado exitosamente.";
                        $password_generada = $password_default;
                        $action = 'list'; // Cambiar a lista después de crear exitosamente
                    }
                }
            } catch(PDOException $e) {
                if ($e->getCode() == 23000) {
                    if (strpos($e->getMessage(), 'email') !== false) {
                        $error = "Error: El email '{$data['email']}' ya está registrado.";
                    } else {
                        $error = "Error: Los datos ya existen en el sistema.";
                    }
                } else {
                    $error = "Error al crear empleado: " . $e->getMessage();
                }
            }
        } else {
            $error = implode('<br>', $erroresValidacion);
        }
        
    } elseif ($_POST['action'] === 'update') {
        $data = [
            'id_cargo' => $_POST['id_cargo'],
            'nombre' => trim($_POST['nombre']),
            'apellido_paterno' => trim($_POST['apellido_paterno']),
            'apellido_materno' => trim($_POST['apellido_materno']),
            'email' => trim($_POST['email']),
            'telefono' => trim($_POST['telefono']),
            'fecha_contratacion' => $_POST['fecha_contratacion'],
            'salario' => $_POST['salario'],
            'id_empleado' => $_POST['id_empleado']
        ];

        // Validar datos antes de procesar (para update)
        $erroresValidacion = validarDatosEmpleado(array_merge($data, ['id_usuario' => 'TEMP001'])); // ID temporal para validación
        
        if (empty($erroresValidacion)) {
            try {
                $stmt = $connection->prepare("
                    UPDATE empleados 
                    SET id_cargo = ?, nombre = ?, apellido_paterno = ?, apellido_materno = ?, 
                        email = ?, telefono = ?, fecha_contratacion = ?, salario = ?
                    WHERE id_empleado = ?
                ");
                
                $result = $stmt->execute([
                    $data['id_cargo'],
                    $data['nombre'],
                    $data['apellido_paterno'],
                    $data['apellido_materno'],
                    $data['email'],
                    $data['telefono'],
                    $data['fecha_contratacion'],
                    $data['salario'],
                    $data['id_empleado']
                ]);
                
                if ($result && $stmt->rowCount() > 0) {
                    $success = "Empleado actualizado exitosamente";
                    $action = 'list'; // Cambiar a lista después de actualizar exitosamente
                } else {
                    $error = "No se realizaron cambios en el empleado";
                }
            } catch(PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "Error: El email '{$data['email']}' ya está registrado por otro empleado.";
                } else {
                    $error = "Error al actualizar empleado: " . $e->getMessage();
                }
            }
        } else {
            $error = implode('<br>', $erroresValidacion);
        }
        
    } elseif ($_POST['action'] === 'cambiar_password') {
        $id_empleado = $_POST['id_empleado'];
        $nueva_password = trim($_POST['nueva_password']);
        $confirmar_password = trim($_POST['confirmar_password']);
        
        if (empty($nueva_password) || empty($confirmar_password)) {
            $error = "Ambos campos de contraseña son obligatorios";
        } elseif ($nueva_password !== $confirmar_password) {
            $error = "Las contraseñas no coinciden";
        } elseif (strlen($nueva_password) < 6) {
            $error = "La contraseña debe tener al menos 6 caracteres";
        } else {
            try {
                $password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);
                
                $stmt = $connection->prepare("
                    UPDATE empleados 
                    SET password_hash = ?
                    WHERE id_empleado = ?
                ");
                
                $result = $stmt->execute([$password_hash, $id_empleado]);
                
                if ($result && $stmt->rowCount() > 0) {
                    $success = "Contraseña actualizada exitosamente";
                    $action = 'list'; // Cambiar a lista después de cambiar contraseña
                } else {
                    $error = "No se pudo actualizar la contraseña";
                }
            } catch(PDOException $e) {
                $error = "Error al cambiar contraseña: " . $e->getMessage();
            }
        }
    }
}

if ($id_empleado && $action === 'edit') {
    $stmt = $connection->prepare("SELECT * FROM empleados WHERE id_empleado = ?");
    $stmt->execute([$id_empleado]);
    $empleado = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$empleado) {
        $error = "Empleado no encontrado";
        $action = 'list';
    }
}

if ($id_empleado && $action === 'cambiar_password') {
    $stmt = $connection->prepare("SELECT * FROM empleados WHERE id_empleado = ?");
    $stmt->execute([$id_empleado]);
    $empleado = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($id_empleado && $action === 'delete') {
    try {
        $stmt = $connection->prepare("UPDATE empleados SET activo = 0 WHERE id_empleado = ?");
        $stmt->execute([$id_empleado]);
        $success = "Empleado eliminado exitosamente";
        $action = 'list'; // Cambiar a lista después de eliminar
    } catch(PDOException $e) {
        $error = "Error al eliminar empleado: " . $e->getMessage();
    }
}

// Obtener lista de empleados
$stmt = $connection->query("
    SELECT e.*, c.nombre_cargo 
    FROM empleados e 
    JOIN cargos c ON e.id_cargo = c.id_cargo 
    WHERE e.activo = 1 
    ORDER BY e.fecha_creacion DESC
");
$empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cargos = $connection->query("SELECT * FROM cargos WHERE activo = 1")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Empleados - Maskotita Vet</title>
    <link rel="stylesheet" href="../estilos/crud.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .password-info {
            background: #e8f5e8;
            border: 1px solid #4caf50;
            border-radius: 5px;
            padding: 10px;
            margin: 10px 0;
            font-size: 14px;
        }
        .password-display {
            font-weight: bold;
            color: #d32f2f;
            font-size: 16px;
            background: #fff3cd;
            padding: 10px;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            margin: 10px 0;
        }
        .tab-container {
            margin-bottom: 20px;
        }
        .tabs {
            display: flex;
            border-bottom: 2px solid #26667F;
        }
        .tab {
            padding: 10px 20px;
            background: #f5f5f5;
            border: none;
            cursor: pointer;
            margin-right: 5px;
            border-radius: 5px 5px 0 0;
        }
        .tab.active {
            background: #26667F;
            color: white;
        }
        .tab-content {
            display: none;
            padding: 20px;
            border: 1px solid #ddd;
            border-top: none;
        }
        .tab-content.active {
            display: block;
        }
        .readonly-field {
            background-color: #f5f5f5;
            cursor: not-allowed;
        }
        .form-group small.help-text {
            display: block;
            color: #666;
            font-size: 12px;
            margin-top: 5px;
        }
        .password-security {
            margin-top: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 4px solid #28a745;
        }
        .security-rules {
            font-size: 12px;
            color: #666;
        }
        .security-rules ul {
            margin: 5px 0;
            padding-left: 20px;
        }
        .table-responsive {
            overflow-x: auto;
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
            .tabs {
                flex-direction: column;
            }
            .tab {
                margin-right: 0;
                margin-bottom: 5px;
                border-radius: 5px;
            }
        }
        .field-error {
            border-color: #dc3545 !important;
        }
        .field-success {
            border-color: #28a745 !important;
        }
        .success-with-password {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 5px;
            padding: 15px;
            margin: 15px 0;
        }
    </style>
</head>
<body>
    <div class="crud-container">
        <header class="crud-header">
            <h1><i class="fas fa-user-tie"></i> Gestión de Empleados</h1>
            <div class="header-actions">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Inicio
                </a>
                <a href="empleados.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nuevo Empleado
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
                <i class="fas fa-check-circle"></i> 
                <?php echo $success; ?>
                <?php if ($password_generada): ?>
                    <div class="password-display">
                        <strong>Contraseña generada:</strong> <?php echo htmlspecialchars($password_generada); ?>
                        <br><small><i class="fas fa-exclamation-triangle"></i> Guarde esta contraseña, no se mostrará nuevamente.</small>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'create'): ?>
        <section class="form-section">
            <h2>Nuevo Empleado</h2>
            
            <div class="password-info">
                <i class="fas fa-info-circle"></i> 
                La contraseña se generará automáticamente y se mostrará después de crear el empleado.
            </div>
            
            <form method="POST" class="crud-form" id="form-create">
                <input type="hidden" name="action" value="create">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="id_usuario">Usuario *</label>
                        <input type="text" id="id_usuario" name="id_usuario" required
                               value="<?php echo isset($data['id_usuario']) ? htmlspecialchars($data['id_usuario']) : ''; ?>"
                               placeholder="Ej: VET001, REC001"
                               pattern="[A-Z]{3}\d{3}" 
                               title="Formato: 3 letras mayúsculas + 3 números (ej: ADM001)">
                        <small class="help-text">Formato: 3 letras mayúsculas + 3 números (ej: ADM001, VET002)</small>
                    </div>

                    <div class="form-group">
                        <label for="id_cargo">Cargo *</label>
                        <select id="id_cargo" name="id_cargo" required>
                            <option value="">Selecciona un cargo</option>
                            <?php foreach ($cargos as $cargo): ?>
                                <option value="<?php echo $cargo['id_cargo']; ?>"
                                    <?php echo (isset($data['id_cargo']) && $data['id_cargo'] == $cargo['id_cargo']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cargo['nombre_cargo']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="nombre">Nombre *</label>
                        <input type="text" id="nombre" name="nombre" required
                               value="<?php echo isset($data['nombre']) ? htmlspecialchars($data['nombre']) : ''; ?>"
                               placeholder="Nombre del empleado">
                    </div>

                    <div class="form-group">
                        <label for="apellido_paterno">Apellido Paterno *</label>
                        <input type="text" id="apellido_paterno" name="apellido_paterno" required
                               value="<?php echo isset($data['apellido_paterno']) ? htmlspecialchars($data['apellido_paterno']) : ''; ?>"
                               placeholder="Apellido paterno">
                    </div>

                    <div class="form-group">
                        <label for="apellido_materno">Apellido Materno</label>
                        <input type="text" id="apellido_materno" name="apellido_materno"
                               value="<?php echo isset($data['apellido_materno']) ? htmlspecialchars($data['apellido_materno']) : ''; ?>"
                               placeholder="Apellido materno (opcional)">
                    </div>

                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required
                               value="<?php echo isset($data['email']) ? htmlspecialchars($data['email']) : ''; ?>"
                               placeholder="correo@ejemplo.com">
                    </div>

                    <div class="form-group">
                        <label for="telefono">Teléfono</label>
                        <input type="tel" id="telefono" name="telefono"
                               value="<?php echo isset($data['telefono']) ? htmlspecialchars($data['telefono']) : ''; ?>"
                               placeholder="5512345678"
                               pattern="[0-9]{10}" 
                               title="10 dígitos sin espacios">
                        <small class="help-text">10 dígitos sin espacios ni guiones</small>
                    </div>

                    <div class="form-group">
                        <label for="fecha_contratacion">Fecha de Contratación</label>
                        <input type="date" id="fecha_contratacion" name="fecha_contratacion"
                               value="<?php echo isset($data['fecha_contratacion']) ? $data['fecha_contratacion'] : date('Y-m-d'); ?>">
                    </div>

                    <div class="form-group">
                        <label for="salario">Salario *</label>
                        <input type="number" id="salario" name="salario" step="0.01" required
                               value="<?php echo isset($data['salario']) ? $data['salario'] : ''; ?>"
                               placeholder="0.00"
                               min="0">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Crear Empleado
                    </button>
                    <a href="empleados.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </section>

        <?php elseif ($action === 'edit' || $action === 'cambiar_password'): ?>
        <section class="form-section">
            <h2><?php echo $action === 'edit' ? 'Editar Empleado: ' . htmlspecialchars($empleado['nombre']) : 'Cambiar Contraseña: ' . htmlspecialchars($empleado['nombre']); ?></h2>
            
            <div class="tab-container">
                <div class="tabs">
                    <button type="button" class="tab <?php echo $action === 'edit' ? 'active' : ''; ?>" onclick="cambiarTab('datos')">
                        <i class="fas fa-user-edit"></i> Datos Personales
                    </button>
                    <button type="button" class="tab <?php echo $action === 'cambiar_password' ? 'active' : ''; ?>" onclick="cambiarTab('password')">
                        <i class="fas fa-key"></i> Cambiar Contraseña
                    </button>
                </div>
                
                <div id="tab-datos" class="tab-content <?php echo $action === 'edit' ? 'active' : ''; ?>">
                    <form method="POST" class="crud-form" id="form-edit">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id_empleado" value="<?php echo $empleado['id_empleado']; ?>">

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="id_usuario">ID de Usuario</label>
                                <input type="text" id="id_usuario" name="id_usuario" readonly
                                       value="<?php echo htmlspecialchars($empleado['id_usuario']); ?>"
                                       class="readonly-field">
                            </div>

                            <div class="form-group">
                                <label for="id_cargo">Cargo *</label>
                                <select id="id_cargo" name="id_cargo" required>
                                    <option value="">Selecciona un cargo</option>
                                    <?php foreach ($cargos as $cargo): ?>
                                        <option value="<?php echo $cargo['id_cargo']; ?>"
                                            <?php echo ($empleado['id_cargo'] == $cargo['id_cargo']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cargo['nombre_cargo']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="nombre">Nombre *</label>
                                <input type="text" id="nombre" name="nombre" required
                                       value="<?php echo htmlspecialchars($empleado['nombre']); ?>">
                            </div>

                            <div class="form-group">
                                <label for="apellido_paterno">Apellido Paterno *</label>
                                <input type="text" id="apellido_paterno" name="apellido_paterno" required
                                       value="<?php echo htmlspecialchars($empleado['apellido_paterno']); ?>">
                            </div>

                            <div class="form-group">
                                <label for="apellido_materno">Apellido Materno</label>
                                <input type="text" id="apellido_materno" name="apellido_materno"
                                       value="<?php echo htmlspecialchars($empleado['apellido_materno']); ?>">
                            </div>

                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" id="email" name="email" required
                                       value="<?php echo htmlspecialchars($empleado['email']); ?>">
                            </div>

                            <div class="form-group">
                                <label for="telefono">Teléfono</label>
                                <input type="tel" id="telefono" name="telefono"
                                       value="<?php echo htmlspecialchars($empleado['telefono']); ?>"
                                       pattern="[0-9]{10}" 
                                       title="10 dígitos sin espacios">
                                <small class="help-text">10 dígitos sin espacios ni guiones</small>
                            </div>

                            <div class="form-group">
                                <label for="fecha_contratacion">Fecha de Contratación</label>
                                <input type="date" id="fecha_contratacion" name="fecha_contratacion"
                                       value="<?php echo $empleado['fecha_contratacion']; ?>">
                            </div>

                            <div class="form-group">
                                <label for="salario">Salario *</label>
                                <input type="number" id="salario" name="salario" step="0.01" required
                                       value="<?php echo $empleado['salario']; ?>"
                                       min="0">
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Actualizar Empleado
                            </button>
                            <a href="empleados.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
                
                <div id="tab-password" class="tab-content <?php echo $action === 'cambiar_password' ? 'active' : ''; ?>">
                    <form method="POST" class="crud-form" id="form-password">
                        <input type="hidden" name="action" value="cambiar_password">
                        <input type="hidden" name="id_empleado" value="<?php echo $empleado['id_empleado']; ?>">
                        
                        <div class="password-info">
                            <i class="fas fa-info-circle"></i> 
                            Cambiar contraseña para: <strong><?php echo htmlspecialchars($empleado['nombre'] . ' ' . $empleado['apellido_paterno']); ?></strong>
                        </div>

                        <div class="password-security">
                            <div class="security-rules">
                                <strong>Requisitos de seguridad:</strong>
                                <ul>
                                    <li>Mínimo 6 caracteres</li>
                                    <li>Recomendado: mezcla de mayúsculas, minúsculas, números y símbolos</li>
                                </ul>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nueva_password">Nueva Contraseña *</label>
                                <input type="password" id="nueva_password" name="nueva_password" required
                                       placeholder="Mínimo 6 caracteres"
                                       minlength="6">
                            </div>

                            <div class="form-group">
                                <label for="confirmar_password">Confirmar Contraseña *</label>
                                <input type="password" id="confirmar_password" name="confirmar_password" required
                                       placeholder="Repite la contraseña"
                                       minlength="6">
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-key"></i> Cambiar Contraseña
                            </button>
                            <a href="empleados.php?action=edit&id=<?php echo $empleado['id_empleado']; ?>" class="btn btn-secondary">Volver a Datos</a>
                        </div>
                    </form>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
        <section class="list-section">
            <div class="section-header">
                <h2>Lista de Empleados</h2>
                <div class="search-box">
                    <input type="text" id="search" placeholder="Buscar empleados...">
                    <i class="fas fa-search"></i>
                </div>
            </div>

            <div class="table-responsive">
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>ID Usuario</th>
                            <th>Nombre Completo</th>
                            <th>Cargo</th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th>Fecha Contratación</th>
                            <th>Salario</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($empleados)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 20px;">
                                    No hay empleados registrados.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($empleados as $emp): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($emp['id_usuario']); ?></strong></td>
                                <td><?php echo htmlspecialchars($emp['nombre'] . ' ' . $emp['apellido_paterno'] . ' ' . $emp['apellido_materno']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo strtolower(str_replace(' ', '-', $emp['nombre_cargo'])); ?>">
                                        <?php echo htmlspecialchars($emp['nombre_cargo']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($emp['email']); ?></td>
                                <td><?php echo $emp['telefono'] ? htmlspecialchars($emp['telefono']) : 'N/A'; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($emp['fecha_contratacion'])); ?></td>
                                <td>$<?php echo number_format($emp['salario'], 2); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="empleados.php?action=edit&id=<?php echo $emp['id_empleado']; ?>" class="btn btn-sm btn-warning" title="Editar datos">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="empleados.php?action=cambiar_password&id=<?php echo $emp['id_empleado']; ?>" class="btn btn-sm btn-info" title="Cambiar contraseña">
                                            <i class="fas fa-key"></i>
                                        </a>
                                        <a href="empleados.php?action=delete&id=<?php echo $emp['id_empleado']; ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('¿Estás seguro de eliminar al empleado <?php echo addslashes($emp['nombre'] . ' ' . $emp['apellido_paterno']); ?>?')" 
                                           title="Eliminar">
                                            <i class="fas fa-trash"></i>
                                        </a>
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
        // Función para mostrar/ocultar pestañas
        function cambiarTab(tabName) {
            // Ocultar todos los contenidos
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Mostrar el contenido seleccionado
            document.getElementById('tab-' + tabName).classList.add('active');
            
            // Actualizar pestañas activas
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Mostrar/ocultar información de seguridad de contraseñas
            const passwordSecurity = document.querySelector('.password-security');
            if (passwordSecurity) {
                passwordSecurity.style.display = tabName === 'password' ? 'block' : 'none';
            }
        }

        // Validación en tiempo real para ID de usuario
        document.addEventListener('DOMContentLoaded', function() {
            const idUsuarioInput = document.getElementById('id_usuario');
            if (idUsuarioInput && !idUsuarioInput.readOnly) {
                idUsuarioInput.addEventListener('input', function() {
                    this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
                });
                
                // Validación visual
                idUsuarioInput.addEventListener('blur', function() {
                    const pattern = /^[A-Z]{3}\d{3}$/;
                    if (!pattern.test(this.value)) {
                        this.classList.add('field-error');
                        this.classList.remove('field-success');
                    } else {
                        this.classList.remove('field-error');
                        this.classList.add('field-success');
                    }
                });
            }
            
            // Validación de contraseñas
            const formPassword = document.getElementById('form-password');
            if (formPassword) {
                const nuevaPassword = document.getElementById('nueva_password');
                const confirmarPassword = document.getElementById('confirmar_password');
                
                function validarPassword() {
                    let isValid = true;
                    
                    if (nuevaPassword.value.length < 6) {
                        nuevaPassword.classList.add('field-error');
                        nuevaPassword.classList.remove('field-success');
                        isValid = false;
                    } else {
                        nuevaPassword.classList.remove('field-error');
                        nuevaPassword.classList.add('field-success');
                    }
                    
                    if (nuevaPassword.value !== confirmarPassword.value) {
                        confirmarPassword.classList.add('field-error');
                        confirmarPassword.classList.remove('field-success');
                        isValid = false;
                    } else if (confirmarPassword.value.length >= 6) {
                        confirmarPassword.classList.remove('field-error');
                        confirmarPassword.classList.add('field-success');
                    }
                    
                    return isValid;
                }
                
                nuevaPassword.addEventListener('input', validarPassword);
                confirmarPassword.addEventListener('input', validarPassword);
                
                formPassword.addEventListener('submit', function(e) {
                    if (!validarPassword()) {
                        e.preventDefault();
                        alert('Por favor, corrige los errores en las contraseñas.');
                        return false;
                    }
                });
            }
            
            // Búsqueda mejorada en tabla
            const searchInput = document.getElementById('search');
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    const rows = document.querySelectorAll('.crud-table tbody tr');
                    
                    rows.forEach(row => {
                        const text = row.textContent.toLowerCase();
                        row.style.display = text.includes(searchTerm) ? '' : 'none';
                    });
                });
            }
            
            // Auto-format para teléfono
            const telefonoInput = document.getElementById('telefono');
            if (telefonoInput) {
                telefonoInput.addEventListener('input', function() {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }
            
            // Validación de email
            const emailInput = document.getElementById('email');
            if (emailInput) {
                emailInput.addEventListener('blur', function() {
                    const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!pattern.test(this.value)) {
                        this.classList.add('field-error');
                        this.classList.remove('field-success');
                    } else {
                        this.classList.remove('field-error');
                        this.classList.add('field-success');
                    }
                });
            }

            // Scroll automático a mensajes de éxito/error
            const alertMessages = document.querySelectorAll('.alert');
            if (alertMessages.length > 0) {
                alertMessages[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    </script>
</body>
</html>