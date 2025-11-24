<?php
session_start();
if (!isset($_SESSION['id_empleado']) || $_SESSION['cargo'] !== 'Administrador') {
    header('Location: login.php');
    exit;
}

include '../../config/database.php';
$database = new Database();
$connection = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id_producto = isset($_GET['id']) ? $_GET['id'] : null;
$producto = null;
$error = '';
$success = '';

// Insertar productos predeterminados si la tabla está vacía
try {
    $check_stmt = $connection->query("SELECT COUNT(*) as total FROM inventario WHERE activo = 1");
    $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['total'] == 0) {
        $productos_predeterminados = [
            // Medicamentos
            ['Antiparasitario Interno', 'Medicamento', 'Tabletas para desparasitación interna', 8.50, 15.00, 25, 10, 'VetSupply', '2025-12-31'],
            ['Antiparasitario Externo', 'Medicamento', 'Pipetas para control de pulgas y garrapatas', 12.00, 22.00, 30, 15, 'PetCare', '2025-10-15'],
            ['Antiinflamatorio', 'Medicamento', 'Tabletas antiinflamatorias para perros', 15.00, 28.00, 20, 8, 'VetPharma', '2025-08-20'],
            ['Antibiótico', 'Medicamento', 'Antibiótico de amplio espectro', 18.50, 35.00, 15, 5, 'AnimalHealth', '2025-09-30'],
            ['Vacuna Triple Felina', 'Medicamento', 'Vacuna para gatos contra rinotraqueitis, calicivirus y panleucopenia', 25.00, 45.00, 12, 6, 'BioVet', '2025-07-15'],
            
            // Alimentos
            ['Croquetas Premium Perro Adulto', 'Alimento', 'Alimento balanceado para perros adultos raza pequeña', 120.00, 220.00, 40, 20, 'Royal Canin', '2025-11-30'],
            ['Croquetas Premium Gato Adulto', 'Alimento', 'Alimento para gatos adultos esterilizados', 110.00, 200.00, 35, 15, 'Purina Pro Plan', '2025-10-25'],
            ['Alimento Húmedo Puppy', 'Alimento', 'Alimento húmedo para cachorros', 15.00, 28.00, 50, 25, 'Hill\'s Science Diet', '2025-09-20'],
            ['Snacks Dentales', 'Alimento', 'Premios para limpieza dental', 25.00, 45.00, 60, 30, 'Pedigree', '2025-12-15'],
            
            // Accesorios
            ['Collar Ajustable', 'Accesorio', 'Collar de nylon ajustable para perros', 8.00, 15.00, 45, 20, 'PetStyle', null],
            ['Correa Retráctil', 'Accesorio', 'Correa retráctil 5 metros', 12.00, 25.00, 30, 15, 'Flexi', null],
            ['Cama Ovalada', 'Accesorio', 'Cama suave ovalada para mascotas', 35.00, 65.00, 15, 8, 'FurryHome', null],
            ['Comedero Acero', 'Accesorio', 'Comedero de acero inoxidable', 6.00, 12.00, 40, 20, 'PetFeeder', null],
            ['Juguigo de Goma', 'Accesorio', 'Juguete de goma resistente para perros', 5.00, 10.00, 55, 25, 'Kong', null],
            
            // Limpieza
            ['Shampoo Antipulgas', 'Limpieza', 'Shampoo para control de pulgas y garrapatas', 18.00, 32.00, 25, 12, 'PetClean', '2026-01-31'],
            ['Desinfectante Ambiental', 'Limpieza', 'Desinfectante para áreas de mascotas', 22.00, 40.00, 20, 10, 'CleanPet', '2025-12-20'],
            ['Toallas Húmedas', 'Limpieza', 'Toallas húmedas para limpieza rápida', 12.00, 22.00, 80, 40, 'FreshPaws', '2026-03-15'],
            ['Eliminador de Olores', 'Limpieza', 'Eliminador de olores para alfombras', 15.00, 28.00, 30, 15, 'OdorGone', '2025-11-30']
        ];
        
        $insert_stmt = $connection->prepare("
            INSERT INTO inventario (nombre_producto, categoria, descripcion, precio_compra, precio_venta, stock_actual, stock_minimo, proveedor, fecha_vencimiento) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($productos_predeterminados as $producto) {
            $insert_stmt->execute($producto);
        }
        
        $success = "Productos predeterminados agregados al inventario";
    }
} catch (PDOException $e) {
    // Silenciar error si ya existen productos
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nombre_producto' => trim($_POST['nombre_producto']),
        'categoria' => $_POST['categoria'],
        'descripcion' => trim($_POST['descripcion']),
        'precio_compra' => $_POST['precio_compra'] ?: null,
        'precio_venta' => $_POST['precio_venta'] ?: null,
        'stock_actual' => $_POST['stock_actual'] ?: 0,
        'stock_minimo' => $_POST['stock_minimo'] ?: 5,
        'proveedor' => trim($_POST['proveedor']),
        'fecha_vencimiento' => $_POST['fecha_vencimiento'] ?: null
    ];

    if ($_POST['action'] === 'create') {
        try {
            $stmt = $connection->prepare("
                INSERT INTO inventario (nombre_producto, categoria, descripcion, precio_compra, precio_venta, stock_actual, stock_minimo, proveedor, fecha_vencimiento) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['nombre_producto'],
                $data['categoria'],
                $data['descripcion'],
                $data['precio_compra'],
                $data['precio_venta'],
                $data['stock_actual'],
                $data['stock_minimo'],
                $data['proveedor'],
                $data['fecha_vencimiento']
            ]);
            $success = "Producto agregado al inventario exitosamente";
            $action = 'list'; // Redirigir a lista después de crear
        } catch(PDOException $e) {
            $error = "Error al agregar producto: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'update') {
        try {
            $stmt = $connection->prepare("
                UPDATE inventario 
                SET nombre_producto=?, categoria=?, descripcion=?, precio_compra=?, precio_venta=?, stock_actual=?, stock_minimo=?, proveedor=?, fecha_vencimiento=?
                WHERE id_producto=?
            ");
            $stmt->execute([
                $data['nombre_producto'],
                $data['categoria'],
                $data['descripcion'],
                $data['precio_compra'],
                $data['precio_venta'],
                $data['stock_actual'],
                $data['stock_minimo'],
                $data['proveedor'],
                $data['fecha_vencimiento'],
                $_POST['id_producto']
            ]);
            $success = "Producto actualizado exitosamente";
            $action = 'list'; // Redirigir a lista después de actualizar
        } catch(PDOException $e) {
            $error = "Error al actualizar producto: " . $e->getMessage();
        }
    }
}

if ($id_producto && $action === 'edit') {
    $stmt = $connection->prepare("SELECT * FROM inventario WHERE id_producto = ?");
    $stmt->execute([$id_producto]);
    $producto = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($id_producto && $action === 'delete') {
    try {
        $stmt = $connection->prepare("UPDATE inventario SET activo = 0 WHERE id_producto = ?");
        $stmt->execute([$id_producto]);
        $success = "Producto eliminado exitosamente";
        $action = 'list'; // Redirigir a lista después de eliminar
    } catch(PDOException $e) {
        $error = "Error al eliminar producto: " . $e->getMessage();
    }
}

$stmt = $connection->query("SELECT * FROM inventario WHERE activo = 1 ORDER BY categoria, nombre_producto");
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Inventario - Maskotita Vet</title>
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
            <h1><i class="fas fa-boxes"></i> Gestión de Inventario</h1>
            <div class="header-actions">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Inicio
                </a>
                <a href="inventario.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nuevo Producto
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
            <h2><?php echo $action === 'create' ? 'Nuevo Producto' : 'Editar Producto'; ?></h2>
            <form method="POST" class="crud-form">
                <input type="hidden" name="action" value="<?php echo $action === 'edit' ? 'update' : 'create'; ?>">
                <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="id_producto" value="<?php echo $producto['id_producto']; ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombre_producto">Nombre del Producto *</label>
                        <input type="text" id="nombre_producto" name="nombre_producto" required
                               value="<?php echo $producto ? $producto['nombre_producto'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="categoria">Categoría *</label>
                        <select id="categoria" name="categoria" required>
                            <option value="">Selecciona una categoría</option>
                            <option value="Medicamento" <?php echo ($producto && $producto['categoria'] == 'Medicamento') ? 'selected' : ''; ?>>Medicamento</option>
                            <option value="Alimento" <?php echo ($producto && $producto['categoria'] == 'Alimento') ? 'selected' : ''; ?>>Alimento</option>
                            <option value="Accesorio" <?php echo ($producto && $producto['categoria'] == 'Accesorio') ? 'selected' : ''; ?>>Accesorio</option>
                            <option value="Limpieza" <?php echo ($producto && $producto['categoria'] == 'Limpieza') ? 'selected' : ''; ?>>Limpieza</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="precio_compra">Precio de Compra</label>
                        <input type="number" id="precio_compra" name="precio_compra" step="0.01"
                               value="<?php echo $producto ? $producto['precio_compra'] : ''; ?>"
                               placeholder="0.00">
                    </div>

                    <div class="form-group">
                        <label for="precio_venta">Precio de Venta</label>
                        <input type="number" id="precio_venta" name="precio_venta" step="0.01"
                               value="<?php echo $producto ? $producto['precio_venta'] : ''; ?>"
                               placeholder="0.00">
                    </div>

                    <div class="form-group">
                        <label for="stock_actual">Stock Actual</label>
                        <input type="number" id="stock_actual" name="stock_actual"
                               value="<?php echo $producto ? $producto['stock_actual'] : '0'; ?>">
                    </div>

                    <div class="form-group">
                        <label for="stock_minimo">Stock Mínimo</label>
                        <input type="number" id="stock_minimo" name="stock_minimo"
                               value="<?php echo $producto ? $producto['stock_minimo'] : '5'; ?>">
                    </div>

                    <div class="form-group">
                        <label for="proveedor">Proveedor</label>
                        <input type="text" id="proveedor" name="proveedor"
                               value="<?php echo $producto ? $producto['proveedor'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="fecha_vencimiento">Fecha de Vencimiento</label>
                        <input type="date" id="fecha_vencimiento" name="fecha_vencimiento"
                               value="<?php echo $producto ? $producto['fecha_vencimiento'] : ''; ?>">
                    </div>

                    <div class="form-group full-width">
                        <label for="descripcion">Descripción</label>
                        <textarea id="descripcion" name="descripcion" rows="3"><?php echo $producto ? $producto['descripcion'] : ''; ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> 
                        <?php echo $action === 'create' ? 'Agregar Producto' : 'Actualizar Producto'; ?>
                    </button>
                    <a href="inventario.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
        <section class="list-section">
            <div class="section-header">
                <h2>Inventario de Productos (<?php echo count($productos); ?>)</h2>
                <div class="search-box">
                    <input type="text" id="search" placeholder="Buscar productos...">
                    <i class="fas fa-search"></i>
                </div>
            </div>

            <div class="table-responsive">
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Precio Compra</th>
                            <th>Precio Venta</th>
                            <th>Stock</th>
                            <th>Stock Mínimo</th>
                            <th>Proveedor</th>
                            <th>Vencimiento</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($productos)): ?>
                            <tr>
                                <td colspan="10" style="text-align: center; padding: 20px;">
                                    No hay productos en el inventario.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($productos as $prod): 
                                $stock_bajo = $prod['stock_actual'] <= $prod['stock_minimo'];
                                $vencido = $prod['fecha_vencimiento'] && strtotime($prod['fecha_vencimiento']) < time();
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo $prod['nombre_producto']; ?></strong>
                                    <?php if ($prod['descripcion']): ?>
                                    <br><small><?php echo substr($prod['descripcion'], 0, 30) . '...'; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo strtolower($prod['categoria']); ?>">
                                        <?php echo $prod['categoria']; ?>
                                    </span>
                                </td>
                                <td><?php echo $prod['precio_compra'] ? '$' . number_format($prod['precio_compra'], 2) : 'N/A'; ?></td>
                                <td><?php echo $prod['precio_venta'] ? '$' . number_format($prod['precio_venta'], 2) : 'N/A'; ?></td>
                                <td>
                                    <span style="color: <?php echo $stock_bajo ? '#dc3545' : '#28a745'; ?>; font-weight: bold;">
                                        <?php echo $prod['stock_actual']; ?>
                                    </span>
                                </td>
                                <td><?php echo $prod['stock_minimo']; ?></td>
                                <td><?php echo $prod['proveedor'] ?: 'N/A'; ?></td>
                                <td>
                                    <?php if ($prod['fecha_vencimiento']): ?>
                                        <span style="color: <?php echo $vencido ? '#dc3545' : '#28a745'; ?>;">
                                            <?php echo date('d/m/Y', strtotime($prod['fecha_vencimiento'])); ?>
                                        </span>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($stock_bajo): ?>
                                        <span class="badge badge-danger" style="background: #f8d7da; color: #721c24;">Stock Bajo</span>
                                    <?php elseif ($vencido): ?>
                                        <span class="badge badge-danger">Vencido</span>
                                    <?php else: ?>
                                        <span class="badge badge-success" style="background: #d4edda; color: #155724;">OK</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="inventario.php?action=edit&id=<?php echo $prod['id_producto']; ?>" class="btn btn-sm btn-warning" title="Editar producto">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="inventario.php?action=delete&id=<?php echo $prod['id_producto']; ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('¿Estás seguro de eliminar el producto <?php echo addslashes($prod['nombre_producto']); ?>?')" 
                                           title="Eliminar producto">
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
        // Búsqueda en tiempo real
        document.getElementById('search').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('.crud-table tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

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