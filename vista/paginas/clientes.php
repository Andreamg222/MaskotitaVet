<?php
// Verificar si la sesión ya está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_empleado']) || ($_SESSION['cargo'] !== 'Administrador' && $_SESSION['cargo'] !== 'Recepcionista')) {
    header('Location: login.php');
    exit;
}

// CORRECCIÓN DE RUTA
$database_paths = [
    __DIR__ . '/../../config/database.php',
    __DIR__ . '/../../../config/database.php',
    '../../config/database.php',
    '../../../config/database.php'
];

$database_included = false;
foreach ($database_paths as $path) {
    if (file_exists($path)) {
        include $path;
        $database_included = true;
        break;
    }
}

if (!$database_included) {
    die("Error: No se pudo encontrar database.php. Verifica la ruta.");
}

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
$id_cliente = isset($_GET['id']) ? $_GET['id'] : null;
$cliente = null;
$error = '';
$success = '';

// Función para generar código de cliente automáticamente
function generarCodigoCliente($connection) {
    // Buscar el máximo código existente de manera segura
    $stmt = $connection->query("SELECT MAX(CAST(SUBSTRING(codigo_cliente, 4) AS UNSIGNED)) as max_numero FROM clientes");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $nuevo_numero = ($result['max_numero'] ?? 0) + 1;
    return 'CLI' . str_pad($nuevo_numero, 3, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'create') {
        // Generar código automáticamente para creación
        $codigo_cliente = generarCodigoCliente($connection);
        
        $data = [
            'codigo_cliente' => $codigo_cliente,
            'nombre' => trim($_POST['nombre']),
            'apellido_paterno' => trim($_POST['apellido_paterno']),
            'apellido_materno' => trim($_POST['apellido_materno']),
            'email' => trim($_POST['email']),
            'telefono' => trim($_POST['telefono']),
            'direccion' => trim($_POST['direccion']),
            'colonia' => trim($_POST['colonia']),
            'ciudad' => trim($_POST['ciudad']),
            'estado' => trim($_POST['estado']),
            'codigo_postal' => trim($_POST['codigo_postal'])
        ];

        try {
            $stmt = $connection->prepare("
                INSERT INTO clientes (codigo_cliente, nombre, apellido_paterno, apellido_materno, email, telefono, direccion, colonia, ciudad, estado, codigo_postal) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['codigo_cliente'],
                $data['nombre'],
                $data['apellido_paterno'],
                $data['apellido_materno'],
                $data['email'],
                $data['telefono'],
                $data['direccion'],
                $data['colonia'],
                $data['ciudad'],
                $data['estado'],
                $data['codigo_postal']
            ]);
            $success = "Cliente creado exitosamente con código: " . $data['codigo_cliente'];
            $action = 'list'; // Redirigir a lista después de crear
        } catch(PDOException $e) {
            $error = "Error al crear cliente: " . $e->getMessage();
        }
        
    } elseif ($_POST['action'] === 'update') {
        if (isset($_POST['id_cliente'])) {
            $id = $_POST['id_cliente'];
            
            $data = [
                'codigo_cliente' => trim($_POST['codigo_cliente']),
                'nombre' => trim($_POST['nombre']),
                'apellido_paterno' => trim($_POST['apellido_paterno']),
                'apellido_materno' => trim($_POST['apellido_materno']),
                'email' => trim($_POST['email']),
                'telefono' => trim($_POST['telefono']),
                'direccion' => trim($_POST['direccion']),
                'colonia' => trim($_POST['colonia']),
                'ciudad' => trim($_POST['ciudad']),
                'estado' => trim($_POST['estado']),
                'codigo_postal' => trim($_POST['codigo_postal'])
            ];

            try {
                $sql = "UPDATE clientes 
                        SET codigo_cliente = ?, nombre = ?, apellido_paterno = ?, apellido_materno = ?, 
                            email = ?, telefono = ?, direccion = ?, colonia = ?, ciudad = ?, estado = ?, codigo_postal = ?
                        WHERE id_cliente = ?";
                
                $stmt = $connection->prepare($sql);
                $resultado = $stmt->execute([
                    $data['codigo_cliente'],
                    $data['nombre'],
                    $data['apellido_paterno'],
                    $data['apellido_materno'],
                    $data['email'],
                    $data['telefono'],
                    $data['direccion'],
                    $data['colonia'],
                    $data['ciudad'],
                    $data['estado'],
                    $data['codigo_postal'],
                    $id
                ]);
                
                if ($resultado && $stmt->rowCount() > 0) {
                    $success = "✅ Cliente actualizado correctamente";
                    $action = 'list'; // Redirigir a lista después de actualizar
                } else {
                    $error = "⚠️ No se realizaron cambios (posiblemente los datos son iguales)";
                }
            } catch(PDOException $e) {
                $error = "❌ Error al actualizar cliente: " . $e->getMessage();
            }
        }
    }
}

if ($id_cliente && $action === 'edit') {
    $stmt = $connection->prepare("SELECT * FROM clientes WHERE id_cliente = ?");
    $stmt->execute([$id_cliente]);
    $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cliente) {
        $error = "Cliente no encontrado";
        $action = 'list';
    }
}

if ($id_cliente && $action === 'delete') {
    try {
        $stmt = $connection->prepare("UPDATE clientes SET activo = 0 WHERE id_cliente = ?");
        $stmt->execute([$id_cliente]);
        $success = "Cliente eliminado exitosamente";
        $action = 'list'; // Redirigir a lista después de eliminar
    } catch(PDOException $e) {
        $error = "Error al eliminar cliente: " . $e->getMessage();
    }
}

$stmt = $connection->query("SELECT * FROM clientes WHERE activo = 1 ORDER BY fecha_registro DESC");
$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener el siguiente código para el formulario de creación
$siguiente_codigo = generarCodigoCliente($connection);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Clientes - Maskotita Vet</title>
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
    </style>
</head>
<body>
    <div class="crud-container">
        <header class="crud-header">
            <h1><i class="fas fa-users"></i> Gestión de Clientes</h1>
            <div class="header-actions">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Inicio
                </a>
                <a href="clientes.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nuevo Cliente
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
            <h2><?php echo $action === 'create' ? 'Nuevo Cliente' : 'Editar Cliente: ' . ($cliente ? $cliente['nombre'] : ''); ?></h2>
            
            <?php if ($action === 'edit' && $cliente): ?>
            <div style="background: #e3f2fd; padding: 10px; border-radius: 5px; margin-bottom: 15px; border-left: 4px solid #26667F;">
                <strong><i class="fas fa-info-circle"></i> Editando cliente:</strong><br>
                <strong>ID:</strong> <?php echo $cliente['id_cliente']; ?> | 
                <strong>Código:</strong> <?php echo $cliente['codigo_cliente']; ?> | 
                <strong>Nombre:</strong> <?php echo $cliente['nombre'] . ' ' . $cliente['apellido_paterno']; ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="crud-form" id="formCliente">
                <input type="hidden" name="action" value="<?php echo $action === 'edit' ? 'update' : 'create'; ?>">
                <?php if ($action === 'edit' && $cliente): ?>
                    <input type="hidden" name="id_cliente" id="id_cliente" value="<?php echo $cliente['id_cliente']; ?>">
                    <input type="hidden" name="codigo_cliente" value="<?php echo $cliente['codigo_cliente']; ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="codigo_cliente">Código Cliente *</label>
                        <?php if ($action === 'create'): ?>
                            <input type="text" id="codigo_cliente" name="codigo_cliente" required
                                   value="<?php echo $siguiente_codigo; ?>" readonly
                                   style="background-color: #f0f0f0; color: #666;">
                            <small style="color: #666; font-size: 12px;">Código generado automáticamente</small>
                        <?php else: ?>
                            <input type="text" id="codigo_cliente" value="<?php echo $cliente ? $cliente['codigo_cliente'] : ''; ?>" readonly
                                   style="background-color: #f0f0f0; color: #666;">
                            <small style="color: #666; font-size: 12px;">El código no se puede modificar en edición</small>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="nombre">Nombre *</label>
                        <input type="text" id="nombre" name="nombre" required
                               value="<?php echo $cliente ? $cliente['nombre'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="apellido_paterno">Apellido Paterno *</label>
                        <input type="text" id="apellido_paterno" name="apellido_paterno" required
                               value="<?php echo $cliente ? $cliente['apellido_paterno'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="apellido_materno">Apellido Materno</label>
                        <input type="text" id="apellido_materno" name="apellido_materno"
                               value="<?php echo $cliente ? $cliente['apellido_materno'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email"
                               value="<?php echo $cliente ? $cliente['email'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="telefono">Teléfono *</label>
                        <input type="tel" id="telefono" name="telefono" required
                               value="<?php echo $cliente ? $cliente['telefono'] : ''; ?>">
                    </div>

                    <div class="form-group full-width">
                        <label for="direccion">Dirección</label>
                        <textarea id="direccion" name="direccion" rows="3"><?php echo $cliente ? $cliente['direccion'] : ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="colonia">Colonia</label>
                        <input type="text" id="colonia" name="colonia"
                               value="<?php echo $cliente ? $cliente['colonia'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="ciudad">Ciudad</label>
                        <input type="text" id="ciudad" name="ciudad"
                               value="<?php echo $cliente ? $cliente['ciudad'] : 'Ciudad Nezahualcóyotl'; ?>">
                    </div>

                    <div class="form-group">
                        <label for="estado">Estado</label>
                        <input type="text" id="estado" name="estado"
                               value="<?php echo $cliente ? $cliente['estado'] : 'Estado de México'; ?>">
                    </div>

                    <div class="form-group">
                        <label for="codigo_postal">Código Postal</label>
                        <input type="text" id="codigo_postal" name="codigo_postal"
                               value="<?php echo $cliente ? $cliente['codigo_postal'] : ''; ?>">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> 
                        <?php echo $action === 'create' ? 'Crear Cliente' : 'Actualizar Cliente'; ?>
                    </button>
                    <a href="clientes.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
        <section class="list-section">
            <div class="section-header">
                <h2>Lista de Clientes (<?php echo count($clientes); ?>)</h2>
                <div class="search-box">
                    <input type="text" id="search" placeholder="Buscar clientes...">
                    <i class="fas fa-search"></i>
                </div>
            </div>

            <div class="table-responsive">
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre Completo</th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th>Dirección</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($clientes)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 20px;">
                                    No hay clientes registrados.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($clientes as $cli): ?>
                            <tr>
                                <td><strong><?php echo $cli['codigo_cliente']; ?></strong></td>
                                <td><?php echo $cli['nombre'] . ' ' . $cli['apellido_paterno'] . ' ' . $cli['apellido_materno']; ?></td>
                                <td><?php echo $cli['email'] ?: 'N/A'; ?></td>
                                <td><?php echo $cli['telefono']; ?></td>
                                <td><?php echo $cli['direccion'] ? substr($cli['direccion'], 0, 30) . '...' : 'N/A'; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($cli['fecha_registro'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="clientes.php?action=edit&id=<?php echo $cli['id_cliente']; ?>" class="btn btn-sm btn-warning" title="Editar cliente">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="clientes.php?action=delete&id=<?php echo $cli['id_cliente']; ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('¿Estás seguro de eliminar al cliente <?php echo addslashes($cli['nombre'] . ' ' . $cli['apellido_paterno']); ?>?')" 
                                           title="Eliminar cliente">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <a href="mascotas.php?cliente=<?php echo $cli['id_cliente']; ?>" class="btn btn-sm btn-info" title="Ver mascotas">
                                            <i class="fas fa-paw"></i>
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

        // Validación en tiempo real para campos
        document.addEventListener('DOMContentLoaded', function() {
            // Validación de email
            const emailInput = document.getElementById('email');
            if (emailInput) {
                emailInput.addEventListener('blur', function() {
                    const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (this.value && !pattern.test(this.value)) {
                        this.classList.add('field-error');
                        this.classList.remove('field-success');
                    } else if (this.value) {
                        this.classList.remove('field-error');
                        this.classList.add('field-success');
                    } else {
                        this.classList.remove('field-error');
                        this.classList.remove('field-success');
                    }
                });
            }

            // Validación de teléfono (solo números)
            const telefonoInput = document.getElementById('telefono');
            if (telefonoInput) {
                telefonoInput.addEventListener('input', function() {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }

            // Validación de código postal (solo números)
            const cpInput = document.getElementById('codigo_postal');
            if (cpInput) {
                cpInput.addEventListener('input', function() {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }

            // Scroll automático a mensajes
            const alertMessages = document.querySelectorAll('.alert');
            if (alertMessages.length > 0) {
                alertMessages[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
            }

            // Validación de campos obligatorios antes de enviar
            const form = document.getElementById('formCliente');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const nombre = document.getElementById('nombre');
                    const apellidoPaterno = document.getElementById('apellido_paterno');
                    const telefono = document.getElementById('telefono');
                    
                    let valid = true;
                    
                    if (!nombre.value.trim()) {
                        nombre.classList.add('field-error');
                        valid = false;
                    }
                    
                    if (!apellidoPaterno.value.trim()) {
                        apellidoPaterno.classList.add('field-error');
                        valid = false;
                    }
                    
                    if (!telefono.value.trim()) {
                        telefono.classList.add('field-error');
                        valid = false;
                    }
                    
                    if (!valid) {
                        e.preventDefault();
                        alert('Por favor, completa los campos obligatorios marcados en rojo.');
                    }
                });
            }

            // Remover error cuando el usuario empiece a escribir
            const inputs = document.querySelectorAll('input[required]');
            inputs.forEach(input => {
                input.addEventListener('input', function() {
                    if (this.value.trim()) {
                        this.classList.remove('field-error');
                    }
                });
            });
        });
    </script>
</body>
</html>