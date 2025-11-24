<?php
session_start();
if (!isset($_SESSION['id_empleado']) || ($_SESSION['cargo'] !== 'Administrador' && $_SESSION['cargo'] !== 'Recepcionista')) {
    header('Location: login.php');
    exit;
}

include '../../config/database.php';
$database = new Database();
$connection = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id_pago = isset($_GET['id']) ? $_GET['id'] : null;
$id_cita = isset($_GET['cita']) ? $_GET['cita'] : null;
$pago = null;
$error = '';
$success = '';

// Generar comprobante térmico
if (isset($_GET['comprobante']) && $_GET['comprobante'] == 1 && $id_pago) {
    generarComprobanteTermico($connection, $id_pago);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $connection->beginTransaction();
        
        $data = [
            'id_cita' => $_POST['id_cita'] ?: null,
            'id_cliente' => $_POST['id_cliente'],
            'monto_total' => $_POST['monto_total'],
            'metodo_pago' => $_POST['metodo_pago'],
            'estado_pago' => $_POST['estado_pago'],
            'productos' => isset($_POST['productos']) ? $_POST['productos'] : [],
            'servicios_adicionales' => isset($_POST['servicios_adicionales']) ? $_POST['servicios_adicionales'] : []
        ];

        // Generar folio único
        $folio = 'PAG' . date('YmdHis') . rand(100, 999);
        
        // Insertar pago principal
        $stmt = $connection->prepare("
            INSERT INTO pagos (id_cita, id_cliente, id_empleado, monto_total, metodo_pago, estado_pago, folio_pago, fecha_pago) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $data['id_cita'],
            $data['id_cliente'],
            $_SESSION['id_empleado'],
            $data['monto_total'],
            $data['metodo_pago'],
            $data['estado_pago'],
            $folio
        ]);
        
        $id_pago_nuevo = $connection->lastInsertId();
        
        // Procesar productos vendidos
        if (!empty($data['productos'])) {
            foreach ($data['productos'] as $producto) {
                if ($producto['id_producto'] && $producto['cantidad'] > 0) {
                    // Insertar detalle de producto
                    $stmt_detalle = $connection->prepare("
                        INSERT INTO detalle_pagos (id_pago, id_producto, cantidad, precio_unitario, subtotal)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt_detalle->execute([
                        $id_pago_nuevo,
                        $producto['id_producto'],
                        $producto['cantidad'],
                        $producto['precio_venta'],
                        $producto['cantidad'] * $producto['precio_venta']
                    ]);
                    
                    // Actualizar stock del inventario
                    $stmt_stock = $connection->prepare("
                        UPDATE inventario 
                        SET stock_actual = stock_actual - ? 
                        WHERE id_producto = ? AND stock_actual >= ?
                    ");
                    $stmt_stock->execute([
                        $producto['cantidad'],
                        $producto['id_producto'],
                        $producto['cantidad']
                    ]);
                    
                    if ($stmt_stock->rowCount() === 0) {
                        throw new Exception("Stock insuficiente para el producto: " . $producto['nombre']);
                    }
                }
            }
        }
        
        // Procesar servicios adicionales
        if (!empty($data['servicios_adicionales'])) {
            foreach ($data['servicios_adicionales'] as $servicio) {
                if ($servicio['id_servicio'] && $servicio['monto'] > 0) {
                    // Insertar detalle de servicio adicional
                    $stmt_servicio = $connection->prepare("
                        INSERT INTO detalle_servicios_adicionales (id_pago, id_servicio, nombre_servicio, monto, descripcion)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt_servicio->execute([
                        $id_pago_nuevo,
                        $servicio['id_servicio'],
                        $servicio['nombre'],
                        $servicio['monto'],
                        $servicio['descripcion'] ?? ''
                    ]);
                }
            }
        }
        
        // Si hay cita, marcarla como pagada
        if ($data['id_cita']) {
            $stmt_cita = $connection->prepare("
                UPDATE citas SET estado = 'Pagada' WHERE id_cita = ?
            ");
            $stmt_cita->execute([$data['id_cita']]);
        }
        
        $connection->commit();
        $success = "Pago registrado exitosamente. Folio: " . $folio;
        $action = 'list'; // Redirigir a lista después de crear
        
    } catch (Exception $e) {
        $connection->rollBack();
        $error = "Error al procesar el pago: " . $e->getMessage();
    }
}

if ($id_pago && $action === 'delete') {
    try {
        $connection->beginTransaction();
        
        // Primero eliminar los detalles del pago
        $stmt_detalles = $connection->prepare("DELETE FROM detalle_pagos WHERE id_pago = ?");
        $stmt_detalles->execute([$id_pago]);
        
        // Eliminar servicios adicionales
        $stmt_servicios = $connection->prepare("DELETE FROM detalle_servicios_adicionales WHERE id_pago = ?");
        $stmt_servicios->execute([$id_pago]);
        
        // Luego eliminar el pago
        $stmt = $connection->prepare("DELETE FROM pagos WHERE id_pago = ?");
        $stmt->execute([$id_pago]);
        
        $connection->commit();
        $success = "Pago eliminado exitosamente";
        $action = 'list'; // Redirigir a lista después de eliminar
    } catch(PDOException $e) {
        $connection->rollBack();
        $error = "Error al eliminar pago: " . $e->getMessage();
    }
}

// Obtener datos para formularios
$clientes = $connection->query("SELECT * FROM clientes WHERE activo = 1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$citas = $connection->query("
    SELECT c.*, m.nombre_mascota, cl.nombre as cliente_nombre, cl.id_cliente, s.nombre_servicio, s.costo 
    FROM citas c 
    JOIN mascotas m ON c.id_mascota = m.id_mascota 
    JOIN clientes cl ON m.id_cliente = cl.id_cliente 
    JOIN servicios s ON c.id_servicio = s.id_servicio 
    WHERE c.estado = 'Completada' 
    AND c.id_cita NOT IN (SELECT id_cita FROM pagos WHERE id_cita IS NOT NULL)
    ORDER BY c.fecha_cita DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Obtener productos del inventario
$productos = $connection->query("
    SELECT * FROM inventario 
    WHERE activo = 1 AND stock_actual > 0 
    ORDER BY nombre_producto
")->fetchAll(PDO::FETCH_ASSOC);

// Obtener servicios para selección adicional
$servicios_adicionales = $connection->query("
    SELECT * FROM servicios 
    WHERE activo = 1 
    ORDER BY tipo_servicio, nombre_servicio
")->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de pagos
$stmt = $connection->query("
    SELECT p.*, c.nombre as cliente_nombre, cit.fecha_cita, s.nombre_servicio,
           (SELECT COUNT(*) FROM detalle_pagos dp WHERE dp.id_pago = p.id_pago) as total_productos,
           (SELECT COUNT(*) FROM detalle_servicios_adicionales dsa WHERE dsa.id_pago = p.id_pago) as total_servicios_adicionales
    FROM pagos p 
    JOIN clientes c ON p.id_cliente = c.id_cliente 
    LEFT JOIN citas cit ON p.id_cita = cit.id_cita 
    LEFT JOIN servicios s ON cit.id_servicio = s.id_servicio 
    ORDER BY p.fecha_creacion DESC
    LIMIT 50
");
$pagos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Función para generar comprobante térmico
function generarComprobanteTermico($connection, $id_pago) {
    // Obtener datos del pago
    $stmt = $connection->prepare("
        SELECT p.*, c.nombre as cliente_nombre, c.telefono,
               cit.fecha_cita, s.nombre_servicio, s.costo as servicio_costo,
               e.nombre as empleado_nombre
        FROM pagos p 
        JOIN clientes c ON p.id_cliente = c.id_cliente 
        LEFT JOIN citas cit ON p.id_cita = cit.id_cita 
        LEFT JOIN servicios s ON cit.id_servicio = s.id_servicio 
        JOIN empleados e ON p.id_empleado = e.id_empleado 
        WHERE p.id_pago = ?
    ");
    $stmt->execute([$id_pago]);
    $pago = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$pago) {
        die("Pago no encontrado");
    }
    
    // Obtener productos del pago
    $productos_pago = [];
    try {
        $stmt_productos = $connection->prepare("
            SELECT dp.*, i.nombre_producto 
            FROM detalle_pagos dp 
            JOIN inventario i ON dp.id_producto = i.id_producto 
            WHERE dp.id_pago = ?
        ");
        $stmt_productos->execute([$id_pago]);
        $productos_pago = $stmt_productos->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Si la tabla no existe, continuar sin productos
        $productos_pago = [];
    }
    
    // Obtener servicios adicionales del pago
    $servicios_adicionales_pago = [];
    try {
        $stmt_servicios = $connection->prepare("
            SELECT * FROM detalle_servicios_adicionales 
            WHERE id_pago = ?
        ");
        $stmt_servicios->execute([$id_pago]);
        $servicios_adicionales_pago = $stmt_servicios->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Si la tabla no existe, continuar sin servicios adicionales
        $servicios_adicionales_pago = [];
    }
    
    // Configurar para impresión térmica (80 caracteres de ancho)
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: inline; filename="comprobante_' . $pago['folio_pago'] . '.txt"');
    
    $comprobante = "";
    
    // Encabezado
    $comprobante .= str_pad("🐾 MASKOTITA VET", 80, " ", STR_PAD_BOTH) . "\n";
    $comprobante .= str_pad("Veterinaria y Pet Shop", 80, " ", STR_PAD_BOTH) . "\n";
    $comprobante .= str_pad("Ciudad Nezahualcóyotl, Méx.", 80, " ", STR_PAD_BOTH) . "\n";
    $comprobante .= str_repeat("=", 80) . "\n";
    
    // Información del comprobante
    $comprobante .= "FOLIO: " . $pago['folio_pago'] . "\n";
    $comprobante .= "FECHA: " . date('d/m/Y H:i', strtotime($pago['fecha_pago'])) . "\n";
    $comprobante .= "CLIENTE: " . substr($pago['cliente_nombre'], 0, 30) . "\n";
    $comprobante .= "TEL: " . ($pago['telefono'] ?: 'N/A') . "\n";
    $comprobante .= "ATENDIÓ: " . substr($pago['empleado_nombre'], 0, 20) . "\n";
    $comprobante .= str_repeat("-", 80) . "\n";
    
    // Servicio (si aplica)
    if ($pago['id_cita']) {
        $comprobante .= "SERVICIO:\n";
        $comprobante .= substr($pago['nombre_servicio'], 0, 40) . "\n";
        $comprobante .= str_pad("$ " . number_format($pago['servicio_costo'], 2), 80, " ", STR_PAD_LEFT) . "\n";
        $comprobante .= str_repeat("-", 80) . "\n";
    }
    
    // Servicios adicionales
    if (!empty($servicios_adicionales_pago)) {
        $comprobante .= "SERVICIOS ADICIONALES:\n";
        foreach ($servicios_adicionales_pago as $servicio) {
            $linea = substr($servicio['nombre_servicio'], 0, 30);
            $comprobante .= $linea . "\n";
            $comprobante .= str_pad("$ " . number_format($servicio['monto'], 2), 80, " ", STR_PAD_LEFT) . "\n";
        }
        $comprobante .= str_repeat("-", 80) . "\n";
    }
    
    // Productos
    if (!empty($productos_pago)) {
        $comprobante .= "PRODUCTOS:\n";
        foreach ($productos_pago as $producto) {
            $linea = substr($producto['nombre_producto'], 0, 30);
            $linea .= " x" . $producto['cantidad'];
            $comprobante .= $linea . "\n";
            $comprobante .= str_pad("$ " . number_format($producto['subtotal'], 2), 80, " ", STR_PAD_LEFT) . "\n";
        }
        $comprobante .= str_repeat("-", 80) . "\n";
    }
    
    // Totales (SIN IVA)
    $comprobante .= "TOTAL:" . str_pad("$ " . number_format($pago['monto_total'], 2), 65, " ", STR_PAD_LEFT) . "\n";
    
    // Método de pago
    $comprobante .= str_repeat("-", 80) . "\n";
    $comprobante .= "MÉTODO: " . $pago['metodo_pago'] . "\n";
    $comprobante .= "ESTADO: " . $pago['estado_pago'] . "\n";
    
    // Pie del comprobante
    $comprobante .= str_repeat("=", 80) . "\n";
    $comprobante .= str_pad("¡GRACIAS POR SU COMPRA!", 80, " ", STR_PAD_BOTH) . "\n";
    $comprobante .= str_pad("*** COMPROBANTE NO VALIDO COMO FACTURA ***", 80, " ", STR_PAD_BOTH) . "\n";
    $comprobante .= "\n\n\n\n"; // Espacio para corte
    
    echo $comprobante;
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagos - Maskotita Vet</title>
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
        .productos-section, .servicios-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 15px 0;
            border: 2px solid #e9ecef;
        }
        .producto-item, .servicio-item {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
            gap: 10px;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #dee2e6;
        }
        .producto-header, .servicio-header {
            font-weight: bold;
            background: #26667F;
            color: white;
            border-radius: 4px;
        }
        .stock-info {
            font-size: 12px;
            color: #666;
        }
        .total-section {
            background: #e7f3ff;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #26667F;
        }
        .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
        }
        .cantidad-input, .monto-input {
            width: 80px;
            text-align: center;
        }
        .productos-agregados, .servicios-agregados {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 10px;
            margin: 10px 0;
        }
        
        .search-products-container, .search-services-container {
            background: linear-gradient(135deg, #26667F, #3A7CA5);
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: none;
        }
        
        .search-products-container .search-title,
        .search-services-container .search-title {
            color: white;
            font-size: 1.2em;
            margin-bottom: 15px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .search-products-container .input-group,
        .search-services-container .input-group {
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .search-products-container input,
        .search-services-container input {
            border: none;
            padding: 12px 15px;
            font-size: 16px;
            background: white;
        }
        
        .search-products-container input:focus,
        .search-services-container input:focus {
            border: none;
            box-shadow: none;
            background: white;
        }
        
        .search-products-container .btn,
        .search-services-container .btn {
            border: none;
            padding: 12px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .search-products-container .btn-primary,
        .search-services-container .btn-primary {
            background: #FF6B35;
            color: white;
        }
        
        .search-products-container .btn-primary:hover,
        .search-services-container .btn-primary:hover {
            background: #E55A2B;
            transform: translateY(-2px);
        }
        
        .search-products-container .btn-outline-secondary,
        .search-services-container .btn-outline-secondary {
            background: rgba(255,255,255,0.9);
            color: #26667F;
            border: 2px solid white;
        }
        
        .search-products-container .btn-outline-secondary:hover,
        .search-services-container .btn-outline-secondary:hover {
            background: white;
            color: #26667F;
            transform: translateY(-2px);
        }
        
        .no-products-message, .no-services-message {
            text-align: center;
            padding: 20px;
            color: #666;
            font-style: italic;
            background: #f8f9fa;
            border-radius: 8px;
            margin: 10px 0;
        }

        .badge-variable {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
            font-size: 0.8em;
            padding: 2px 6px;
            border-radius: 4px;
        }

        .servicio-variable-input {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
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
            .producto-item, .servicio-item {
                grid-template-columns: 1fr;
                gap: 5px;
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
            <h1><i class="fas fa-cash-register"></i> Pagos </h1>
            <div class="header-actions">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Inicio
                </a>
                <a href="pagos.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nuevo Pago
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

        <?php if ($action === 'create'): ?>
        <section class="form-section">
            <h2><i class="fas fa-receipt"></i> Nuevo Pago</h2>

            <form method="POST" class="crud-form" id="formTransaccion">
                <input type="hidden" name="action" value="create">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="id_cita">Cita (Opcional)</label>
                        <select id="id_cita" name="id_cita">
                            <option value="">Sin cita asociada</option>
                            <?php foreach ($citas as $cit): ?>
                                <option value="<?php echo $cit['id_cita']; ?>" 
                                        data-cliente="<?php echo $cit['id_cliente']; ?>"
                                        data-costo="<?php echo $cit['costo']; ?>">
                                    <?php echo $cit['nombre_servicio'] . ' - ' . $cit['nombre_mascota'] . ' (' . $cit['cliente_nombre'] . ') - $' . number_format($cit['costo'], 2); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="id_cliente">Cliente *</label>
                        <select id="id_cliente" name="id_cliente" required>
                            <option value="">Selecciona un cliente</option>
                            <?php foreach ($clientes as $cli): ?>
                                <option value="<?php echo $cli['id_cliente']; ?>">
                                    <?php echo $cli['nombre'] . ' ' . $cli['apellido_paterno'] . ' (' . $cli['codigo_cliente'] . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="monto_total">Monto Total *</label>
                        <input type="number" id="monto_total" name="monto_total" step="0.01" required
                               placeholder="0.00" readonly>
                    </div>

                    <div class="form-group">
                        <label for="metodo_pago">Método de Pago *</label>
                        <select id="metodo_pago" name="metodo_pago" required>
                            <option value="">Selecciona método</option>
                            <option value="Efectivo">Efectivo</option>
                            <option value="Tarjeta Débito">Tarjeta Débito</option>
                            <option value="Tarjeta Crédito">Tarjeta Crédito</option>
                            <option value="Transferencia">Transferencia</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="estado_pago">Estado del Pago *</label>
                        <select id="estado_pago" name="estado_pago" required>
                            <option value="Pagado" selected>Pagado</option>
                            <option value="Pendiente">Pendiente</option>
                        </select>
                    </div>
                </div>

                <!-- Sección de Servicios Adicionales -->
                <div class="servicios-section">
                    <h3><i class="fas fa-concierge-bell"></i> Servicios Adicionales</h3>
                    
                    <div class="search-services-container">
                        <div class="search-title">
                            <i class="fas fa-search"></i> Buscar Servicios
                        </div>
                        <div class="row">
                            <div class="col-md-8">
                                <div class="input-group">
                                    <input type="text" id="searchService" class="form-control" 
                                           placeholder="Escribe el nombre del servicio...">
                                    <button class="btn btn-primary" type="button" onclick="searchServices()">
                                        <i class="fas fa-search"></i> Buscar
                                    </button>
                                    <button class="btn btn-outline-secondary" type="button" onclick="clearServiceSearch()">
                                        <i class="fas fa-times"></i> Limpiar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Lista de servicios disponibles -->
                    <div class="servicio-item servicio-header">
                        <div>Servicio</div>
                        <div>Tipo</div>
                        <div>Precio</div>
                        <div>Monto</div>
                        <div>Acción</div>
                    </div>
                    
                    <div id="servicios-container">
                        <?php foreach ($servicios_adicionales as $serv): ?>
                        <div class="servicio-item" data-servicio='<?php echo htmlspecialchars(json_encode($serv), ENT_QUOTES, 'UTF-8'); ?>'>
                            <div>
                                <strong><?php echo $serv['nombre_servicio']; ?></strong>
                                <div class="stock-info"><?php echo $serv['descripcion'] ? substr($serv['descripcion'], 0, 50) . '...' : ''; ?></div>
                            </div>
                            <td>
                                <span class="badge badge-<?php echo strtolower($serv['tipo_servicio']); ?>">
                                    <?php echo $serv['tipo_servicio']; ?>
                                </span>
                            </td>
                            <div>
                                <?php if ($serv['precio_variable'] == 1): ?>
                                    <span class="badge-variable">Variable</span>
                                <?php else: ?>
                                    $<?php echo number_format($serv['costo'], 2); ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <input type="number" class="monto-input" step="0.01" min="0" 
                                       value="<?php echo $serv['precio_variable'] == 1 ? '0' : $serv['costo']; ?>"
                                       <?php echo $serv['precio_variable'] == 1 ? '' : 'readonly'; ?>
                                       data-precio-base="<?php echo $serv['costo']; ?>"
                                       <?php echo $serv['precio_variable'] == 1 ? 'class="monto-input servicio-variable-input"' : 'class="monto-input"'; ?>>
                            </div>
                            <div>
                                <button type="button" class="btn btn-sm btn-info" onclick="agregarServicio(this)">
                                    <i class="fas fa-plus"></i> Agregar
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Servicios agregados -->
                    <div id="servicios-agregados-container" style="display: none;">
                        <h4>Servicios adicionales:</h4>
                        <div id="servicios-agregados" class="servicios-agregados"></div>
                    </div>
                </div>

                <!-- Sección de Productos -->
                <div class="productos-section">
                    <h3><i class="fas fa-shopping-cart"></i> Productos a Vender</h3>
                    
                    <div class="search-products-container">
                        <div class="search-title">
                            <i class="fas fa-search"></i> Buscar Productos
                        </div>
                        <div class="row">
                            <div class="col-md-8">
                                <div class="input-group">
                                    <input type="text" id="searchProduct" class="form-control" 
                                           placeholder="Escribe el nombre del producto...">
                                    <button class="btn btn-primary" type="button" onclick="searchProducts()">
                                        <i class="fas fa-search"></i> Buscar
                                    </button>
                                    <button class="btn btn-outline-secondary" type="button" onclick="clearSearch()">
                                        <i class="fas fa-times"></i> Limpiar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Lista de productos disponibles -->
                    <div class="producto-item producto-header">
                        <div>Producto</div>
                        <div>Precio</div>
                        <div>Stock</div>
                        <div>Cantidad</div>
                        <div>Acción</div>
                    </div>
                    
                    <div id="productos-container">
                        <?php foreach ($productos as $prod): ?>
                        <div class="producto-item" data-producto='<?php echo htmlspecialchars(json_encode($prod), ENT_QUOTES, 'UTF-8'); ?>'>
                            <div>
                                <strong><?php echo $prod['nombre_producto']; ?></strong>
                                <div class="stock-info"><?php echo $prod['categoria']; ?></div>
                            </div>
                            <div>$<?php echo number_format($prod['precio_venta'], 2); ?></div>
                            <div><?php echo $prod['stock_actual']; ?> disp.</div>
                            <div>
                                <input type="number" class="cantidad-input" min="1" max="<?php echo $prod['stock_actual']; ?>" 
                                       value="1" data-precio="<?php echo $prod['precio_venta']; ?>">
                            </div>
                            <div>
                                <button type="button" class="btn btn-sm btn-success" onclick="agregarProducto(this)">
                                    <i class="fas fa-plus"></i> Agregar
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Productos agregados -->
                    <div id="productos-agregados-container" style="display: none;">
                        <h4>Productos en la transacción:</h4>
                        <div id="productos-agregados" class="productos-agregados"></div>
                    </div>
                </div>

                <!-- Resumen de totales -->
                <div class="total-section">
                    <div class="info-grid" style="display: grid; grid-template-columns: 1fr; gap: 10px;">
                        <div style="text-align: center;">
                            <strong style="font-size: 1.2em;">TOTAL: $<span id="total">0.00</span></strong>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-credit-card"></i> Procesar Pago
                    </button>
                    <a href="pagos.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
        <section class="list-section">
            <div class="section-header">
                <h2>Historial de Pagos (<?php echo count($pagos); ?>)</h2>
                <div class="search-box">
                    <input type="text" id="search" placeholder="Buscar pagos...">
                    <i class="fas fa-search"></i>
                </div>
            </div>

            <div class="table-responsive">
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Cliente</th>
                            <th>Servicio</th>
                            <th>Productos</th>
                            <th>Servicios Add</th>
                            <th>Total</th>
                            <th>Método</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pagos)): ?>
                            <tr>
                                <td colspan="10" style="text-align: center; padding: 20px;">
                                    No hay pagos registradas.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pagos as $pag): ?>
                            <tr>
                                <td><strong><?php echo $pag['folio_pago']; ?></strong></td>
                                <td><?php echo $pag['cliente_nombre']; ?></td>
                                <td><?php echo $pag['nombre_servicio'] ?: 'Varios'; ?></td>
                                <td>
                                    <?php if ($pag['total_productos'] > 0): ?>
                                        <span class="badge badge-info"><?php echo $pag['total_productos']; ?> productos</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Sin productos</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($pag['total_servicios_adicionales'] > 0): ?>
                                        <span class="badge badge-warning"><?php echo $pag['total_servicios_adicionales']; ?> servicios</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Sin servicios add</span>
                                    <?php endif; ?>
                                </td>
                                <td>$<?php echo number_format($pag['monto_total'], 2); ?></td>
                                <td><?php echo $pag['metodo_pago']; ?></td>
                                <td>
                                    <span class="badge badge-<?php echo strtolower($pag['estado_pago']); ?>">
                                        <?php echo $pag['estado_pago']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($pag['fecha_creacion'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="pagos.php?action=delete&id=<?php echo $pag['id_pago']; ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('¿Estás seguro de eliminar la transacción <?php echo addslashes($pag['folio_pago']); ?>?')"
                                           title="Eliminar transacción">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <a href="pagos.php?comprobante=1&id=<?php echo $pag['id_pago']; ?>" class="btn btn-sm btn-info" target="_blank"
                                           title="Imprimir comprobante">
                                            <i class="fas fa-print"></i> 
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
        // Productos y servicios agregados a la transacción
        let productosAgregados = [];
        let serviciosAgregados = [];
        let subtotal = 0;

        // ============================
        // FUNCIONES PARA PRODUCTOS
        // ============================

        function searchProducts() {
            const searchTerm = document.getElementById('searchProduct').value.toLowerCase().trim();
            const productRows = document.querySelectorAll('#productos-container .producto-item');
            let foundResults = false;

            productRows.forEach(row => {
                if (row.classList.contains('producto-header')) return;
                
                const productName = row.querySelector('strong').textContent.toLowerCase();
                if (productName.includes(searchTerm)) {
                    row.style.display = '';
                    foundResults = true;
                } else {
                    row.style.display = 'none';
                }
            });

            const noResultsMsg = document.getElementById('noProductsMessage');
            if (!foundResults && searchTerm !== '') {
                if (!noResultsMsg) {
                    const messageRow = document.createElement('div');
                    messageRow.id = 'noProductsMessage';
                    messageRow.className = 'no-products-message';
                    messageRow.innerHTML = `<i class="fas fa-search"></i> No se encontraron productos con el término: "${searchTerm}"`;
                    document.querySelector('#productos-container').appendChild(messageRow);
                }
            } else if (noResultsMsg) {
                noResultsMsg.remove();
            }
        }

        function clearSearch() {
            document.getElementById('searchProduct').value = '';
            const productRows = document.querySelectorAll('#productos-container .producto-item');
            const noResultsMsg = document.getElementById('noProductsMessage');
            
            productRows.forEach(row => {
                row.style.display = '';
            });
            
            if (noResultsMsg) {
                noResultsMsg.remove();
            }
        }

        function agregarProducto(button) {
            try {
                const productoItem = button.closest('.producto-item');
                const productoData = JSON.parse(productoItem.getAttribute('data-producto'));
                const cantidadInput = productoItem.querySelector('.cantidad-input');
                const cantidad = parseInt(cantidadInput.value);
                const precio = parseFloat(cantidadInput.getAttribute('data-precio'));
                
                if (isNaN(cantidad) || cantidad <= 0 || cantidad > productoData.stock_actual) {
                    alert('Cantidad inválida o stock insuficiente');
                    return;
                }

                const index = productosAgregados.findIndex(p => p.id_producto === productoData.id_producto);
                
                if (index !== -1) {
                    productosAgregados[index].cantidad += cantidad;
                    productosAgregados[index].subtotal = productosAgregados[index].cantidad * precio;
                } else {
                    productosAgregados.push({
                        id_producto: productoData.id_producto,
                        nombre: productoData.nombre_producto,
                        cantidad: cantidad,
                        precio_venta: precio,
                        subtotal: cantidad * precio
                    });
                }

                actualizarListaProductos();
                calcularTotales();
                cantidadInput.value = 1;
                
            } catch (error) {
                console.error('Error:', error);
                alert('Error: ' + error.message);
            }
        }

        function actualizarListaProductos() {
            const container = document.getElementById('productos-agregados-container');
            const lista = document.getElementById('productos-agregados');
            
            if (productosAgregados.length === 0) {
                container.style.display = 'none';
                return;
            }
            
            container.style.display = 'block';
            lista.innerHTML = '';
            
            productosAgregados.forEach((producto, index) => {
                const div = document.createElement('div');
                div.className = 'producto-item';
                div.innerHTML = `
                    <div>${producto.nombre}</div>
                    <div>$${producto.precio_venta.toFixed(2)}</div>
                    <div>x${producto.cantidad}</div>
                    <div>$${producto.subtotal.toFixed(2)}</div>
                    <div>
                        <button type="button" class="btn btn-sm btn-danger" onclick="removerProducto(${index})">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
                lista.appendChild(div);
            });
        }

        function removerProducto(index) {
            productosAgregados.splice(index, 1);
            actualizarListaProductos();
            calcularTotales();
        }

        // ============================
        // FUNCIONES PARA SERVICIOS
        // ============================

        function searchServices() {
            const searchTerm = document.getElementById('searchService').value.toLowerCase().trim();
            const serviceRows = document.querySelectorAll('#servicios-container .servicio-item');
            let foundResults = false;

            serviceRows.forEach(row => {
                if (row.classList.contains('servicio-header')) return;
                
                const serviceName = row.querySelector('strong').textContent.toLowerCase();
                if (serviceName.includes(searchTerm)) {
                    row.style.display = '';
                    foundResults = true;
                } else {
                    row.style.display = 'none';
                }
            });

            const noResultsMsg = document.getElementById('noServicesMessage');
            if (!foundResults && searchTerm !== '') {
                if (!noResultsMsg) {
                    const messageRow = document.createElement('div');
                    messageRow.id = 'noServicesMessage';
                    messageRow.className = 'no-services-message';
                    messageRow.innerHTML = `<i class="fas fa-search"></i> No se encontraron servicios con el término: "${searchTerm}"`;
                    document.querySelector('#servicios-container').appendChild(messageRow);
                }
            } else if (noResultsMsg) {
                noResultsMsg.remove();
            }
        }

        function clearServiceSearch() {
            document.getElementById('searchService').value = '';
            const serviceRows = document.querySelectorAll('#servicios-container .servicio-item');
            const noResultsMsg = document.getElementById('noServicesMessage');
            
            serviceRows.forEach(row => {
                row.style.display = '';
            });
            
            if (noResultsMsg) {
                noResultsMsg.remove();
            }
        }

        function agregarServicio(button) {
            try {
                const servicioItem = button.closest('.servicio-item');
                const servicioData = JSON.parse(servicioItem.getAttribute('data-servicio'));
                const montoInput = servicioItem.querySelector('.monto-input');
                let monto = parseFloat(montoInput.value);
                
                if (isNaN(monto) || monto <= 0) {
                    alert('Monto inválido');
                    return;
                }

                // Para servicios de precio variable, usar el monto ingresado
                // Para servicios fijos, usar el precio base
                if (servicioData.precio_variable != 1) {
                    monto = parseFloat(servicioData.costo);
                }

                serviciosAgregados.push({
                    id_servicio: servicioData.id_servicio,
                    nombre: servicioData.nombre_servicio,
                    monto: monto,
                    descripcion: servicioData.descripcion || '',
                    precio_variable: servicioData.precio_variable
                });

                actualizarListaServicios();
                calcularTotales();
                
                // Resetear monto para servicios variables
                if (servicioData.precio_variable == 1) {
                    montoInput.value = '0';
                }
                
            } catch (error) {
                console.error('Error:', error);
                alert('Error: ' + error.message);
            }
        }

        function actualizarListaServicios() {
            const container = document.getElementById('servicios-agregados-container');
            const lista = document.getElementById('servicios-agregados');
            
            if (serviciosAgregados.length === 0) {
                container.style.display = 'none';
                return;
            }
            
            container.style.display = 'block';
            lista.innerHTML = '';
            
            serviciosAgregados.forEach((servicio, index) => {
                const div = document.createElement('div');
                div.className = 'servicio-item';
                div.innerHTML = `
                    <div>${servicio.nombre}</div>
                    <div>${servicio.precio_variable == 1 ? '<span class="badge-variable">Variable</span>' : 'Fijo'}</div>
                    <div>$${servicio.monto.toFixed(2)}</div>
                    <div></div>
                    <div>
                        <button type="button" class="btn btn-sm btn-danger" onclick="removerServicio(${index})">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
                lista.appendChild(div);
            });
        }

        function removerServicio(index) {
            serviciosAgregados.splice(index, 1);
            actualizarListaServicios();
            calcularTotales();
        }

        // ============================
        // CÁLCULO DE TOTALES
        // ============================

        function calcularTotales() {
            subtotal = 0;
            
            // Sumar productos
            productosAgregados.forEach(producto => {
                subtotal += producto.subtotal;
            });
            
            // Sumar servicios adicionales
            serviciosAgregados.forEach(servicio => {
                subtotal += servicio.monto;
            });
            
            // Sumar servicio si hay cita seleccionada
            const citaSelect = document.getElementById('id_cita');
            if (citaSelect.value) {
                const selectedOption = citaSelect.options[citaSelect.selectedIndex];
                const costoServicio = parseFloat(selectedOption.getAttribute('data-costo'));
                subtotal += costoServicio;
            }
            
            const total = subtotal;
            
            document.getElementById('total').textContent = total.toFixed(2);
            document.getElementById('monto_total').value = total.toFixed(2);
        }

        // Auto-completar datos cuando se selecciona una cita
        document.getElementById('id_cita').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                document.getElementById('id_cliente').value = selectedOption.getAttribute('data-cliente');
                calcularTotales();
            }
        });

        // Búsqueda en tiempo real
        document.getElementById('searchProduct').addEventListener('input', searchProducts);
        document.getElementById('searchService').addEventListener('input', searchServices);

        // Preparar datos del formulario antes de enviar
        document.getElementById('formTransaccion').addEventListener('submit', function(e) {
            // Agregar productos como campos hidden
            productosAgregados.forEach((producto, index) => {
                const inputId = document.createElement('input');
                inputId.type = 'hidden';
                inputId.name = `productos[${index}][id_producto]`;
                inputId.value = producto.id_producto;
                this.appendChild(inputId);
                
                const inputCantidad = document.createElement('input');
                inputCantidad.type = 'hidden';
                inputCantidad.name = `productos[${index}][cantidad]`;
                inputCantidad.value = producto.cantidad;
                this.appendChild(inputCantidad);
                
                const inputPrecio = document.createElement('input');
                inputPrecio.type = 'hidden';
                inputPrecio.name = `productos[${index}][precio_venta]`;
                inputPrecio.value = producto.precio_venta;
                this.appendChild(inputPrecio);
                
                const inputNombre = document.createElement('input');
                inputNombre.type = 'hidden';
                inputNombre.name = `productos[${index}][nombre]`;
                inputNombre.value = producto.nombre;
                this.appendChild(inputNombre);
            });

            // Agregar servicios adicionales como campos hidden
            serviciosAgregados.forEach((servicio, index) => {
                const inputId = document.createElement('input');
                inputId.type = 'hidden';
                inputId.name = `servicios_adicionales[${index}][id_servicio]`;
                inputId.value = servicio.id_servicio;
                this.appendChild(inputId);
                
                const inputMonto = document.createElement('input');
                inputMonto.type = 'hidden';
                inputMonto.name = `servicios_adicionales[${index}][monto]`;
                inputMonto.value = servicio.monto;
                this.appendChild(inputMonto);
                
                const inputNombre = document.createElement('input');
                inputNombre.type = 'hidden';
                inputNombre.name = `servicios_adicionales[${index}][nombre]`;
                inputNombre.value = servicio.nombre;
                this.appendChild(inputNombre);
                
                const inputDescripcion = document.createElement('input');
                inputDescripcion.type = 'hidden';
                inputDescripcion.name = `servicios_adicionales[${index}][descripcion]`;
                inputDescripcion.value = servicio.descripcion;
                this.appendChild(inputDescripcion);
            });
        });

        // Búsqueda en tiempo real para la lista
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

        // Inicializar búsquedas al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            searchProducts();
            searchServices();
            
            // Scroll automático a mensajes
            const alertMessages = document.querySelectorAll('.alert');
            if (alertMessages.length > 0) {
                alertMessages[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    </script>
</body>
</html>