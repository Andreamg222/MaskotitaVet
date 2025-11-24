<?php
session_start();
if (!isset($_SESSION['id_empleado']) || ($_SESSION['cargo'] !== 'Administrador' && $_SESSION['cargo'] !== 'Recepcionista' && $_SESSION['cargo'] !== 'Veterinario')) {
    header('Location: login.php');
    exit;
}

include '../../config/database.php';
$database = new Database();
$connection = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id_mascota = isset($_GET['id']) ? $_GET['id'] : null;
$id_cliente = isset($_GET['cliente']) ? $_GET['cliente'] : null;
$mascota = null;
$error = '';
$success = '';

// =============================================
// COLORES PREDEFINIDOS
// =============================================
$colores = [
    'Negro', 'Blanco', 'Marrón', 'Gris', 'Beige', 'Crema',
    'Atigrado', 'Manchado', 'Blanco y Negro', 'Marrón y Blanco',
    'Gris y Blanco', 'Tricolor', 'Rubio', 'Dorado', 'Plateado',
    'Albino', 'Mestizo', 'Otro'
];

// =============================================
// LISTA COMPLETA DE RAZAS POR ESPECIE
// =============================================
$razas_completas = [
    'Perro' => [
        'Labrador Retriever', 'Pastor Alemán', 'Golden Retriever', 'Bulldog Francés',
        'Bulldog Inglés', 'Poodle', 'Chihuahua', 'Boxer', 'Beagle', 'Dálmata',
        'Rottweiler', 'Yorkshire Terrier', 'Shih Tzu', 'Husky Siberiano', 'Pug',
        'Doberman', 'Gran Danés', 'Border Collie', 'Cocker Spaniel', 'Pitbull',
        'Schnauzer', 'Dachshund', 'Basset Hound', 'Maltés', 'Pomerania',
        'San Bernardo', 'Bull Terrier', 'Akita', 'Shar Pei', 'Mestizo', 'Otro'
    ],
    'Gato' => [
        'Siamés', 'Persa', 'Maine Coon', 'Bengalí', 'Esfinge', 'Angora Turco',
        'British Shorthair', 'Ragdoll', 'Scottish Fold', 'Siberiano',
        'Birmano', 'Abisinio', 'Bombay', 'Burmés', 'Cornish Rex',
        'Devon Rex', 'Himalayo', 'Manx', 'Oriental', 'Mestizo', 'Otro'
    ],
    'Ave' => [
        'Perico', 'Loro', 'Canario', 'Cacatúa', 'Guacamaya', 'Agapornis',
        'Periquito Australiano', 'Ninfa', 'Diamante Mandarín', 'Jilguero',
        'Cotorra', 'Papagayo', 'Tucán', 'Mestizo', 'Otro'
    ],
    'Roedor' => [
        'Hámster', 'Cobaya', 'Ratón', 'Rata', 'Conejo', 'Chinchilla',
        'Gerbo', 'Hámster Sirio', 'Hámster Enano', 'Cobaya Americana',
        'Cobaya Abisinia', 'Conejo Enano', 'Mestizo', 'Otro'
    ],
    'Reptil' => [
        'Tortuga', 'Iguana', 'Gecko', 'Serpiente', 'Camaleón',
        'Dragón Barbudo', 'Tortuga de Agua', 'Tortuga de Tierra',
        'Pitón', 'Boa', 'Anolis', 'Mestizo', 'Otro'
    ],
    'Otro' => ['Mestizo', 'Otro']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'id_cliente' => $_POST['id_cliente'],
        'id_especie' => $_POST['id_especie'],
        'id_raza' => $_POST['id_raza'] ?: null,
        'nombre_mascota' => trim($_POST['nombre_mascota']),
        'fecha_nacimiento' => $_POST['fecha_nacimiento'],
        'sexo' => $_POST['sexo'],
        'color' => trim($_POST['color']),
        'peso' => $_POST['peso'] ?: null,
        'alergias' => trim($_POST['alergias']),
        'condiciones_medicas' => trim($_POST['condiciones_medicas'])
    ];

    if ($_POST['action'] === 'create') {
        try {
            $stmt = $connection->prepare("
                INSERT INTO mascotas (id_cliente, id_especie, id_raza, nombre_mascota, fecha_nacimiento, sexo, color, peso, alergias, condiciones_medicas) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['id_cliente'],
                $data['id_especie'],
                $data['id_raza'],
                $data['nombre_mascota'],
                $data['fecha_nacimiento'],
                $data['sexo'],
                $data['color'],
                $data['peso'],
                $data['alergias'],
                $data['condiciones_medicas']
            ]);
            $success = "Mascota registrada exitosamente";
            $action = 'list'; // Redirigir a lista después de crear
        } catch(PDOException $e) {
            $error = "Error al registrar mascota: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'update') {
        try {
            $stmt = $connection->prepare("
                UPDATE mascotas 
                SET id_cliente=?, id_especie=?, id_raza=?, nombre_mascota=?, fecha_nacimiento=?, sexo=?, color=?, peso=?, alergias=?, condiciones_medicas=?
                WHERE id_mascota=?
            ");
            $stmt->execute([
                $data['id_cliente'],
                $data['id_especie'],
                $data['id_raza'],
                $data['nombre_mascota'],
                $data['fecha_nacimiento'],
                $data['sexo'],
                $data['color'],
                $data['peso'],
                $data['alergias'],
                $data['condiciones_medicas'],
                $_POST['id_mascota']
            ]);
            $success = "Mascota actualizada exitosamente";
            $action = 'list'; // Redirigir a lista después de actualizar
        } catch(PDOException $e) {
            $error = "Error al actualizar mascota: " . $e->getMessage();
        }
    }
}

if ($id_mascota && $action === 'edit') {
    $stmt = $connection->prepare("SELECT * FROM mascotas WHERE id_mascota = ?");
    $stmt->execute([$id_mascota]);
    $mascota = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($id_mascota && $action === 'delete') {
    try {
        $stmt = $connection->prepare("UPDATE mascotas SET activo = 0 WHERE id_mascota = ?");
        $stmt->execute([$id_mascota]);
        $success = "Mascota eliminada exitosamente";
        $action = 'list'; // Redirigir a lista después de eliminar
    } catch(PDOException $e) {
        $error = "Error al eliminar mascota: " . $e->getMessage();
    }
}

// =============================================
// AGREGAR TODAS LAS RAZAS A LA BASE DE DATOS (CORREGIDO)
// =============================================
try {
    // Obtener todas las especies para mapear nombres a IDs
    $especies_db = $connection->query("SELECT id_especie, nombre_especie FROM especies")->fetchAll(PDO::FETCH_ASSOC);
    $especies_map = [];
    foreach ($especies_db as $esp) {
        $especies_map[$esp['nombre_especie']] = $esp['id_especie'];
    }
    
    // Insertar todas las razas si no existen (CORREGIDO: relacionando con especies)
    foreach ($razas_completas as $especie_nombre => $razas_especie) {
        if (!isset($especies_map[$especie_nombre])) {
            continue; // Saltar si la especie no existe en la BD
        }
        
        $id_especie = $especies_map[$especie_nombre];
        
        foreach ($razas_especie as $raza_nombre) {
            // Verificar si la raza ya existe para esta especie
            $check_stmt = $connection->prepare("SELECT id_raza FROM razas WHERE nombre_raza = ? AND id_especie = ?");
            $check_stmt->execute([$raza_nombre, $id_especie]);
            $raza_existente = $check_stmt->fetch();
            
            if (!$raza_existente) {
                // Insertar nueva raza relacionada con la especie
                $insert_stmt = $connection->prepare("INSERT INTO razas (nombre_raza, id_especie) VALUES (?, ?)");
                $insert_stmt->execute([$raza_nombre, $id_especie]);
            }
        }
    }
} catch (PDOException $e) {
    // Ignorar errores si ya existen
    error_log("Error al insertar razas: " . $e->getMessage());
}

// Obtener datos para formularios
$clientes = $connection->query("SELECT * FROM clientes WHERE activo = 1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$especies = $connection->query("SELECT * FROM especies ORDER BY nombre_especie")->fetchAll(PDO::FETCH_ASSOC);

// Obtener todas las razas agrupadas por especie para el JavaScript
$razas_por_especie = [];
foreach ($especies as $especie) {
    $stmt = $connection->prepare("SELECT id_raza, nombre_raza FROM razas WHERE id_especie = ? ORDER BY nombre_raza");
    $stmt->execute([$especie['id_especie']]);
    $razas_por_especie[$especie['id_especie']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Obtener lista de mascotas
if ($id_cliente) {
    $stmt = $connection->prepare("
        SELECT m.*, e.nombre_especie, r.nombre_raza, c.nombre as cliente_nombre 
        FROM mascotas m 
        JOIN especies e ON m.id_especie = e.id_especie 
        LEFT JOIN razas r ON m.id_raza = r.id_raza 
        JOIN clientes c ON m.id_cliente = c.id_cliente 
        WHERE m.id_cliente = ? AND m.activo = 1 
        ORDER BY m.fecha_registro DESC
    ");
    $stmt->execute([$id_cliente]);
} else {
    $stmt = $connection->query("
        SELECT m.*, e.nombre_especie, r.nombre_raza, c.nombre as cliente_nombre 
        FROM mascotas m 
        JOIN especies e ON m.id_especie = e.id_especie 
        LEFT JOIN razas r ON m.id_raza = r.id_raza 
        JOIN clientes c ON m.id_cliente = c.id_cliente 
        WHERE m.activo = 1 
        ORDER BY m.fecha_registro DESC
    ");
}
$mascotas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Mascotas - Maskotita Vet</title>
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
        .table-responsive {
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="crud-container">
        <header class="crud-header">
            <h1><i class="fas fa-paw"></i> Gestión de Mascotas</h1>
            <div class="header-actions">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Inicio
                </a>
                <?php if ($id_cliente): ?>
                <a href="clientes.php" class="btn btn-secondary">
                    <i class="fas fa-users"></i> Volver a Clientes
                </a>
                <?php endif; ?>
                <a href="mascotas.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nueva Mascota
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
            <h2><?php echo $action === 'create' ? 'Nueva Mascota' : 'Editar Mascota'; ?></h2>
            <form method="POST" class="crud-form">
                <input type="hidden" name="action" value="<?php echo $action === 'edit' ? 'update' : 'create'; ?>">
                <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="id_mascota" value="<?php echo $mascota['id_mascota']; ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="id_cliente">Cliente *</label>
                        <select id="id_cliente" name="id_cliente" required>
                            <option value="">Selecciona un cliente</option>
                            <?php foreach ($clientes as $cli): ?>
                                <option value="<?php echo $cli['id_cliente']; ?>"
                                    <?php echo (($mascota && $mascota['id_cliente'] == $cli['id_cliente']) || $id_cliente == $cli['id_cliente']) ? 'selected' : ''; ?>>
                                    <?php echo $cli['nombre'] . ' ' . $cli['apellido_paterno'] . ' (' . $cli['codigo_cliente'] . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="id_especie">Especie *</label>
                        <select id="id_especie" name="id_especie" required>
                            <option value="">Selecciona una especie</option>
                            <?php foreach ($especies as $esp): ?>
                                <option value="<?php echo $esp['id_especie']; ?>"
                                    <?php echo ($mascota && $mascota['id_especie'] == $esp['id_especie']) ? 'selected' : ''; ?>>
                                    <?php echo $esp['nombre_especie']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="id_raza">Raza</label>
                        <select id="id_raza" name="id_raza" disabled>
                            <option value="">Primero selecciona una especie</option>
                            <!-- Las razas se cargarán dinámicamente via JavaScript -->
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="nombre_mascota">Nombre de la Mascota *</label>
                        <input type="text" id="nombre_mascota" name="nombre_mascota" required
                               value="<?php echo $mascota ? $mascota['nombre_mascota'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="fecha_nacimiento">Fecha de Nacimiento</label>
                        <input type="date" id="fecha_nacimiento" name="fecha_nacimiento"
                               value="<?php echo $mascota ? $mascota['fecha_nacimiento'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="sexo">Sexo *</label>
                        <select id="sexo" name="sexo" required>
                            <option value="">Selecciona sexo</option>
                            <option value="Macho" <?php echo ($mascota && $mascota['sexo'] == 'Macho') ? 'selected' : ''; ?>>Macho</option>
                            <option value="Hembra" <?php echo ($mascota && $mascota['sexo'] == 'Hembra') ? 'selected' : ''; ?>>Hembra</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="color">Color</label>
                        <select id="color" name="color">
                            <option value="">Selecciona un color</option>
                            <?php foreach ($colores as $color_option): ?>
                                <option value="<?php echo $color_option; ?>"
                                    <?php echo ($mascota && $mascota['color'] == $color_option) ? 'selected' : ''; ?>>
                                    <?php echo $color_option; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small style="color: #666; font-size: 12px;">O escribe un color personalizado</small>
                        <input type="text" id="color_personalizado" name="color_personalizado" 
                               placeholder="Color personalizado..."
                               style="margin-top: 5px; display: <?php echo ($mascota && !in_array($mascota['color'], $colores)) ? 'block' : 'none'; ?>"
                               value="<?php echo ($mascota && !in_array($mascota['color'], $colores)) ? $mascota['color'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="peso">Peso (kg)</label>
                        <input type="number" id="peso" name="peso" step="0.1" min="0"
                               value="<?php echo $mascota ? $mascota['peso'] : ''; ?>">
                    </div>

                    <div class="form-group full-width">
                        <label for="alergias">Alergias</label>
                        <textarea id="alergias" name="alergias" rows="2" placeholder="Lista de alergias conocidas..."><?php echo $mascota ? $mascota['alergias'] : ''; ?></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label for="condiciones_medicas">Condiciones Médicas</label>
                        <textarea id="condiciones_medicas" name="condiciones_medicas" rows="2" placeholder="Condiciones médicas preexistentes..."><?php echo $mascota ? $mascota['condiciones_medicas'] : ''; ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> 
                        <?php echo $action === 'create' ? 'Registrar Mascota' : 'Actualizar Mascota'; ?>
                    </button>
                    <a href="mascotas.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
        <section class="list-section">
            <div class="section-header">
                <h2>Lista de Mascotas</h2>
                <div class="search-box">
                    <input type="text" id="search" placeholder="Buscar mascotas...">
                    <i class="fas fa-search"></i>
                </div>
            </div>

            <div class="table-responsive">
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Especie</th>
                            <th>Raza</th>
                            <th>Sexo</th>
                            <th>Color</th>
                            <th>Dueño</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($mascotas)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 20px;">
                                    No hay mascotas registradas.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($mascotas as $mas): ?>
                            <tr>
                                <td><strong><?php echo $mas['nombre_mascota']; ?></strong></td>
                                <td><?php echo $mas['nombre_especie']; ?></td>
                                <td><?php echo $mas['nombre_raza'] ?: 'N/A'; ?></td>
                                <td><?php echo $mas['sexo']; ?></td>
                                <td><?php echo $mas['color'] ?: 'N/A'; ?></td>
                                <td><?php echo $mas['cliente_nombre']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($mas['fecha_registro'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="mascotas.php?action=edit&id=<?php echo $mas['id_mascota']; ?>" class="btn btn-sm btn-warning" title="Editar mascota">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="mascotas.php?action=delete&id=<?php echo $mas['id_mascota']; ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('¿Estás seguro de eliminar a la mascota <?php echo addslashes($mas['nombre_mascota']); ?>?')" 
                                           title="Eliminar mascota">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <a href="historial_medico.php?mascota=<?php echo $mas['id_mascota']; ?>" class="btn btn-sm btn-info" title="Historial médico">
                                            <i class="fas fa-file-medical"></i>
                                        </a>
                                        <a href="citas.php?mascota=<?php echo $mas['id_mascota']; ?>" class="btn btn-sm btn-success" title="Agendar cita">
                                            <i class="fas fa-calendar-plus"></i>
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
        // Datos de razas por especie (pasados desde PHP)
        const razasPorEspecie = <?php echo json_encode($razas_por_especie); ?>;
        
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

        // Manejo del campo de color
        const colorSelect = document.getElementById('color');
        const colorPersonalizado = document.getElementById('color_personalizado');
        
        if (colorSelect && colorPersonalizado) {
            colorSelect.addEventListener('change', function() {
                if (this.value === '') {
                    colorPersonalizado.style.display = 'block';
                    colorPersonalizado.setAttribute('name', 'color');
                    colorSelect.setAttribute('name', 'color_temp');
                } else {
                    colorPersonalizado.style.display = 'none';
                    colorSelect.setAttribute('name', 'color');
                    colorPersonalizado.setAttribute('name', 'color_personalizado_temp');
                }
            });
            
            colorPersonalizado.addEventListener('input', function() {
                if (this.value.trim() !== '') {
                    this.setAttribute('name', 'color');
                    colorSelect.setAttribute('name', 'color_temp');
                }
            });
        }

        // Filtrar razas por especie seleccionada (MEJORADO CON DATOS REALES)
        document.getElementById('id_especie').addEventListener('change', function() {
            const especieId = this.value;
            const razaSelect = document.getElementById('id_raza');
            
            // Limpiar opciones actuales
            razaSelect.innerHTML = '<option value="">Selecciona una raza</option>';
            
            if (especieId && razasPorEspecie[especieId]) {
                // Habilitar el select
                razaSelect.disabled = false;
                
                // Agregar las razas de la especie seleccionada
                razasPorEspecie[especieId].forEach(raza => {
                    const option = document.createElement('option');
                    option.value = raza.id_raza;
                    option.textContent = raza.nombre_raza;
                    
                    // Si estamos en modo edición y esta es la raza de la mascota, seleccionarla
                    <?php if ($mascota && $mascota['id_raza']): ?>
                    if (raza.id_raza == <?php echo $mascota['id_raza']; ?>) {
                        option.selected = true;
                    }
                    <?php endif; ?>
                    
                    razaSelect.appendChild(option);
                });
            } else {
                razaSelect.disabled = true;
                razaSelect.innerHTML = '<option value="">Primero selecciona una especie</option>';
            }
        });

        // Si estamos en modo edición, cargar las razas de la especie actual al iniciar
        <?php if ($mascota && $mascota['id_especie']): ?>
        document.addEventListener('DOMContentLoaded', function() {
            // Simular el cambio en la especie para cargar las razas
            const especieSelect = document.getElementById('id_especie');
            especieSelect.dispatchEvent(new Event('change'));
        });
        <?php endif; ?>

        // Scroll automático a mensajes
        document.addEventListener('DOMContentLoaded', function() {
            const alertMessages = document.querySelectorAll('.alert');
            if (alertMessages.length > 0) {
                alertMessages[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    </script>
</body>
</html>