<?php
session_start();
if (!isset($_SESSION['id_empleado']) || $_SESSION['cargo'] !== 'Administrador') {
    header('Location: login.php');
    exit;
}

include '../../config/database.php';
$database = new Database();
$connection = $database->getConnection();

// Obtener estadísticas para reportes
$stats = [];

try {
    // Total de clientes
    $stmt = $connection->query("SELECT COUNT(*) as total FROM clientes WHERE activo = 1");
    $stats['total_clientes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total de mascotas
    $stmt = $connection->query("SELECT COUNT(*) as total FROM mascotas WHERE activo = 1");
    $stats['total_mascotas'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Citas del mes
    $stmt = $connection->query("SELECT COUNT(*) as total FROM citas WHERE MONTH(fecha_cita) = MONTH(CURDATE()) AND YEAR(fecha_cita) = YEAR(CURDATE())");
    $stats['citas_mes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Ingresos del mes
    $stmt = $connection->query("SELECT COALESCE(SUM(monto_total), 0) as total FROM pagos WHERE MONTH(fecha_creacion) = MONTH(CURDATE()) AND YEAR(fecha_creacion) = YEAR(CURDATE()) AND estado_pago = 'Pagado'");
    $stats['ingresos_mes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Productos con stock bajo
    $stmt = $connection->query("SELECT COUNT(*) as total FROM inventario WHERE stock_actual <= stock_minimo AND activo = 1");
    $stats['stock_bajo'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Citas por estado
    $stmt = $connection->query("SELECT estado, COUNT(*) as total FROM citas GROUP BY estado");
    $stats['citas_estado'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Ingresos por mes (últimos 6 meses)
    $stmt = $connection->query("
        SELECT DATE_FORMAT(fecha_creacion, '%Y-%m') as mes, 
               COALESCE(SUM(monto_total), 0) as total 
        FROM pagos 
        WHERE fecha_creacion >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
        AND estado_pago = 'Pagado'
        GROUP BY DATE_FORMAT(fecha_creacion, '%Y-%m') 
        ORDER BY mes DESC
        LIMIT 6
    ");
    $stats['ingresos_mensuales'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Error al generar reportes: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Maskotita Vet</title>
    <link rel="stylesheet" href="../estilos/crud.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="crud-container">
        <header class="crud-header">
            <h1><i class="fas fa-chart-bar"></i> Reportes y Estadísticas</h1>
            <div class="header-actions">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Inicio 
                </a>
                <button class="btn btn-primary" onclick="window.print()">
                    <i class="fas fa-print"></i> Imprimir Reporte
                </button>
            </div>
        </header>

        <section class="stats-section" style="margin-bottom: 2rem;">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon clients">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_clientes']; ?></h3>
                        <p>Total Clientes</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon pets">
                        <i class="fas fa-paw"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_mascotas']; ?></h3>
                        <p>Total Mascotas</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon appointments">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['citas_mes']; ?></h3>
                        <p>Citas Este Mes</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon revenue">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-info">
                        <h3>$<?php echo number_format($stats['ingresos_mes'], 2); ?></h3>
                        <p>Ingresos del Mes</p>
                    </div>
                </div>
            </div>
        </section>

        <div class="form-grid">
            <!-- Gráfico de Ingresos Mensuales -->
            <div class="form-section">
                <h2><i class="fas fa-chart-line"></i> Ingresos Mensuales (Últimos 6 meses)</h2>
                <canvas id="ingresosChart" width="400" height="200"></canvas>
            </div>

            <!-- Gráfico de Estado de Citas -->
            <div class="form-section">
                <h2><i class="fas fa-chart-pie"></i> Distribución de Citas por Estado</h2>
                <canvas id="citasChart" width="400" height="200"></canvas>
            </div>
        </div>

        <!-- Alertas Importantes -->
        <section class="form-section">
            <h2><i class="fas fa-exclamation-triangle"></i> Alertas Importantes</h2>
            <div class="alerts-grid">
                <?php if ($stats['stock_bajo'] > 0): ?>
                <div class="alert alert-error">
                    <i class="fas fa-boxes"></i>
                    <strong><?php echo $stats['stock_bajo']; ?> productos</strong> tienen stock bajo y necesitan reabastecimiento.
                    <a href="inventario.php" class="btn btn-sm btn-warning" style="margin-left: auto;">Ver Inventario</a>
                </div>
                <?php endif; ?>
                
                <?php 
                $citas_pendientes = 0;
                foreach ($stats['citas_estado'] as $cita) {
                    if ($cita['estado'] === 'Programada') {
                        $citas_pendientes = $cita['total'];
                    }
                }
                ?>
                <?php if ($citas_pendientes > 0): ?>
                <div class="alert alert-warning" style="background: #fff3cd; color: #856404; border-left-color: #ffc107;">
                    <i class="fas fa-calendar-alt"></i>
                    <strong><?php echo $citas_pendientes; ?> citas</strong> están programadas y pendientes de confirmación.
                    <a href="citas.php" class="btn btn-sm btn-warning" style="margin-left: auto;">Ver Citas</a>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Reporte Detallado -->
        <section class="form-section">
            <h2><i class="fas fa-file-alt"></i> Reporte Detallado</h2>
            <div class="table-container">
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>Métrica</th>
                            <th>Valor</th>
                            <th>Descripción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Clientes Activos</strong></td>
                            <td><?php echo $stats['total_clientes']; ?></td>
                            <td>Total de clientes registrados en el sistema</td>
                        </tr>
                        <tr>
                            <td><strong>Mascotas Registradas</strong></td>
                            <td><?php echo $stats['total_mascotas']; ?></td>
                            <td>Total de mascotas con historial activo</td>
                        </tr>
                        <tr>
                            <td><strong>Citas del Mes</strong></td>
                            <td><?php echo $stats['citas_mes']; ?></td>
                            <td>Citas agendadas en el mes actual</td>
                        </tr>
                        <tr>
                            <td><strong>Ingresos del Mes</strong></td>
                            <td>$<?php echo number_format($stats['ingresos_mes'], 2); ?></td>
                            <td>Total de ingresos registrados este mes</td>
                        </tr>
                        <tr>
                            <td><strong>Productos con Stock Bajo</strong></td>
                            <td><?php echo $stats['stock_bajo']; ?></td>
                            <td>Productos que necesitan reabastecimiento urgente</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        // Gráfico de Ingresos Mensuales
        const ingresosCtx = document.getElementById('ingresosChart').getContext('2d');
        const ingresosChart = new Chart(ingresosCtx, {
            type: 'line',
            data: {
                labels: [<?php 
                    $meses = [];
                    foreach ($stats['ingresos_mensuales'] as $ingreso) {
                        $meses[] = "'" . date('M Y', strtotime($ingreso['mes'] . '-01')) . "'";
                    }
                    echo implode(', ', array_reverse($meses));
                ?>],
                datasets: [{
                    label: 'Ingresos ($)',
                    data: [<?php 
                        $valores = [];
                        foreach ($stats['ingresos_mensuales'] as $ingreso) {
                            $valores[] = $ingreso['total'];
                        }
                        echo implode(', ', array_reverse($valores));
                    ?>],
                    backgroundColor: 'rgba(103, 192, 144, 0.2)',
                    borderColor: '#67C090',
                    borderWidth: 2,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });

        // Gráfico de Estado de Citas
        const citasCtx = document.getElementById('citasChart').getContext('2d');
        const citasChart = new Chart(citasCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php 
                    $estados = [];
                    foreach ($stats['citas_estado'] as $cita) {
                        $estados[] = "'" . $cita['estado'] . "'";
                    }
                    echo implode(', ', $estados);
                ?>],
                datasets: [{
                    data: [<?php 
                        $totales = [];
                        foreach ($stats['citas_estado'] as $cita) {
                            $totales[] = $cita['total'];
                        }
                        echo implode(', ', $totales);
                    ?>],
                    backgroundColor: [
                        '#ffc107',
                        '#28a745',
                        '#17a2b8',
                        '#6c757d',
                        '#dc3545'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });
    </script>

    <style>
        .alerts-grid {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .alert-warning {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        canvas {
            max-width: 100%;
            margin: 0 auto;
            display: block;
        }
        
        @media print {
            .header-actions,
            .btn {
                display: none !important;
            }
        }
    </style>
</body>
</html>