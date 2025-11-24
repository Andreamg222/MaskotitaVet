<?php
session_start();
if (!isset($_SESSION['id_empleado'])) {
    header('Location: login.php');
    exit;
}

include '../../config/database.php';
$database = new Database();
$connection = $database->getConnection();

$id_pago = isset($_GET['id']) ? $_GET['id'] : null;

if (!$id_pago) {
    die("ID de pago no especificado");
}

try {
    $stmt = $connection->prepare("
        SELECT p.*, c.nombre as cliente_nombre, c.apellido_paterno, c.apellido_materno, 
               cit.fecha_cita, s.nombre_servicio, s.costo, e.nombre as empleado_nombre
        FROM pagos p 
        JOIN clientes c ON p.id_cliente = c.id_cliente 
        LEFT JOIN citas cit ON p.id_cita = cit.id_cita 
        LEFT JOIN servicios s ON cit.id_servicio = s.id_servicio 
        LEFT JOIN empleados e ON p.id_cliente = e.id_empleado 
        WHERE p.id_pago = ?
    ");
    $stmt->execute([$id_pago]);
    $pago = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$pago) {
        die("Pago no encontrado");
    }
} catch(PDOException $e) {
    die("Error al obtener datos del pago: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobante de Pago - Maskotita Vet</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .comprobante {
            max-width: 600px;
            margin: 0 auto;
            border: 2px solid #26667F;
            border-radius: 10px;
            padding: 20px;
            background: white;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #67C090;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h1 {
            color: #124170;
            margin: 0;
            font-size: 24px;
        }
        .header h2 {
            color: #26667F;
            margin: 5px 0;
            font-size: 18px;
        }
        .info-section {
            margin-bottom: 20px;
        }
        .info-section h3 {
            color: #124170;
            border-bottom: 1px solid #DDF4E7;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .info-item {
            margin-bottom: 8px;
        }
        .info-label {
            font-weight: bold;
            color: #26667F;
        }
        .total {
            background: #DDF4E7;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
            margin: 20px 0;
        }
        .total-amount {
            font-size: 24px;
            font-weight: bold;
            color: #124170;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #ccc;
            color: #666;
            font-size: 12px;
        }
        @media print {
            body {
                padding: 0;
            }
            .comprobante {
                border: none;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="comprobante">
        <div class="header">
            <h1>Maskotita Vet</h1>
            <h2>Clínica Veterinaria y Estética</h2>
            <p>📍 Ciudad Nezahualcóyotl, Estado de México</p>
            <p>📞 Tel: (55) 1234-5678 ✉️ contacto@maskotitavet.com</p>
        </div>
        
        <div class="info-section">
            <h3>COMPROBANTE DE PAGO</h3>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Folio:</span> <?php echo $pago['folio_pago']; ?>
                </div>
                <div class="info-item">
                    <span class="info-label">Fecha:</span> <?php echo date('d/m/Y H:i', strtotime($pago['fecha_creacion'])); ?>
                </div>
            </div>
        </div>
        
        <div class="info-section">
            <h3>INFORMACIÓN DEL CLIENTE</h3>
            <div class="info-item">
                <span class="info-label">Cliente:</span> 
                <?php echo $pago['cliente_nombre'] . ' ' . $pago['apellido_paterno'] . ' ' . $pago['apellido_materno']; ?>
            </div>
        </div>
        
        <?php if ($pago['id_cita']): ?>
        <div class="info-section">
            <h3>DETALLES DEL SERVICIO</h3>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Servicio:</span> <?php echo $pago['nombre_servicio']; ?>
                </div>
                <div class="info-item">
                    <span class="info-label">Fecha Cita:</span> <?php echo date('d/m/Y H:i', strtotime($pago['fecha_cita'])); ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="info-section">
            <h3>INFORMACIÓN DEL PAGO</h3>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Método de Pago:</span> <?php echo $pago['metodo_pago']; ?>
                </div>
                <div class="info-item">
                    <span class="info-label">Estado:</span> <?php echo $pago['estado_pago']; ?>
                </div>
            </div>
        </div>
        
        <div class="total">
            <div class="total-amount">
                Total: $<?php echo number_format($pago['monto_total'], 2); ?>
            </div>
        </div>
        
        <div class="footer">
            <p><strong>¡Gracias por su preferencia!</strong></p>
            <p>Este comprobante es válido como factura</p>
            <p>Maskotita Vet - Sistema de Gestión Veterinaria</p>
            <p>Comprobante generado automáticamente</p>
        </div>
    </div>
    
    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>