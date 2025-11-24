<?php
session_start();
if (!isset($_SESSION['id_empleado'])) {
    header('Location: login.php');
    exit;
}

include '../../config/database.php';
$database = new Database();
$connection = $database->getConnection();

// Obtener estadísticas
$stats = [
    'clientes' => 0,
    'mascotas' => 0,
    'citas_hoy' => 0,
    'ingresos_mes' => 0
];

try {
    $stmt = $connection->query("SELECT COUNT(*) as total FROM clientes WHERE activo = 1");
    $stats['clientes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $connection->query("SELECT COUNT(*) as total FROM mascotas WHERE activo = 1");
    $stats['mascotas'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $connection->query("SELECT COUNT(*) as total FROM citas WHERE DATE(fecha_cita) = CURDATE()");
    $stats['citas_hoy'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $connection->query("SELECT COALESCE(SUM(monto_total), 0) as total FROM pagos WHERE MONTH(fecha_creacion) = MONTH(CURDATE()) AND estado_pago = 'Pagado'");
    $stats['ingresos_mes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch(PDOException $e) {
    // Si hay error, usar valores por defecto
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - Maskotita Vet</title>
    <link rel="stylesheet" href="../estilos/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="../Imagenes/logo.png" alt="Maskotita Vet" class="sidebar-logo">
                <h2>Maskotita Vet</h2>
            </div>
            
            <nav class="sidebar-nav">
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <div class="user-details">
                        <strong><?php echo $_SESSION['nombre_completo']; ?></strong>
                        <span><?php echo $_SESSION['cargo']; ?></span>
                    </div>
                </div>

                <ul class="nav-menu">
                    <li class="nav-item active">
                        <a href="dashboard.php" class="nav-link">
                            <i class="fas fa-home"></i>
                            <span>Inicio</span>
                        </a>
                    </li>
                    <?php if ($_SESSION['cargo'] === 'Recepcionista'): ?>
                    <li class="nav-item">
                        <a href="clientes.php" class="nav-link">
                            <i class="fas fa-users"></i>
                            <span>Clientes</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if ($_SESSION['cargo'] === 'Recepcionista'): ?>
                    <li class="nav-item">
                        <a href="mascotas.php" class="nav-link">
                            <i class="fas fa-paw"></i>
                            <span>Mascotas</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <li class="nav-item">
                        <a href="citas.php" class="nav-link">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Citas</span>
                        </a>
                    </li>
                    
                    <?php if ($_SESSION['cargo'] === 'Administrador'): ?>
                    <li class="nav-item">
                        <a href="empleados.php" class="nav-link">
                            <i class="fas fa-user-tie"></i>
                            <span>Empleados</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <li class="nav-item">
                        <a href="servicios.php" class="nav-link">
                            <i class="fas fa-concierge-bell"></i>
                            <span>Servicios</span>
                        </a>
                    </li>
                    
                    <?php if ($_SESSION['cargo'] === 'Administrador'): ?>
                    <li class="nav-item">
                        <a href="inventario.php" class="nav-link">
                            <i class="fas fa-boxes"></i>
                            <span>Inventario</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if ($_SESSION['cargo'] === 'Administrador' || $_SESSION['cargo'] === 'Recepcionista'): ?>
                    <li class="nav-item">
                        <a href="pagos.php" class="nav-link">
                            <i class="fas fa-money-bill-wave"></i>
                            <span>Pagos</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if ( $_SESSION['cargo'] === 'Veterinario'): ?>
                    <li class="nav-item">
                        <a href="historial_medico.php" class="nav-link">
                            <i class="fas fa-file-medical"></i>
                            <span>Historial Médico</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Cerrar Sesión</span>
                </a>
            </div>
        </aside>

        <main class="main-content">
            <header class="content-header">
                <div class="header-title">
                    <h1>INICIO</h1>
                    <p>Bienvenido al sistema de gestión veterinaria</p>
                </div>
                <div class="header-actions">
                    <span class="welcome-msg">Hola, <?php echo $_SESSION['nombre_completo']; ?></span>
                </div>
            </header>

            <section class="stats-section">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon clients">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['clientes']; ?></h3>
                            <p>Clientes Registrados</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon pets">
                            <i class="fas fa-paw"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['mascotas']; ?></h3>
                            <p>Mascotas Activas</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon appointments">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $stats['citas_hoy']; ?></h3>
                            <p>Citas Hoy</p>
                        </div>
                    </div>
                    
            </section>

            <section class="quick-actions">
                <h2>Acciones Rápidas</h2>
                <div class="actions-grid">
                    <?php if ($_SESSION['cargo'] === 'Administrador' || $_SESSION['cargo'] === 'Recepcionista'): ?>
                    <a href="clientes.php?action=create" class="action-card">
                        <i class="fas fa-user-plus"></i>
                        <span>Nuevo Cliente</span>
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($_SESSION['cargo'] === 'Recepcionista' || $_SESSION['cargo'] === 'Veterinario'): ?>
                    <a href="mascotas.php?action=create" class="action-card">
                        <i class="fas fa-paw"></i>
                        <span>Registrar Mascota</span>
                    </a>
                    <?php endif; ?>
                    
                    <a href="citas.php?action=create" class="action-card">
                        <i class="fas fa-calendar-plus"></i>
                        <span>Agendar Cita</span>
                    </a>
                    
                    <?php if ($_SESSION['cargo'] === 'Administrador'): ?>
                    <a href="empleados.php?action=create" class="action-card">
                        <i class="fas fa-user-plus"></i>
                        <span>Nuevo Empleado</span>
                    </a>
                    <?php endif; ?>
                </div>
            </section>

            <section class="today-appointments">
                <h2>Citas para Hoy</h2>
                <div class="appointments-list">
                    <?php
                    try {
                        $stmt = $connection->prepare("
                            SELECT c.*, m.nombre_mascota, cl.nombre as cliente_nombre, s.nombre_servicio 
                            FROM citas c 
                            JOIN mascotas m ON c.id_mascota = m.id_mascota 
                            JOIN clientes cl ON m.id_cliente = cl.id_cliente 
                            JOIN servicios s ON c.id_servicio = s.id_servicio 
                            WHERE DATE(c.fecha_cita) = CURDATE() 
                            ORDER BY c.fecha_cita ASC 
                            LIMIT 5
                        ");
                        $stmt->execute();
                        $citas_hoy = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        if (count($citas_hoy) > 0) {
                            foreach ($citas_hoy as $cita) {
                                echo '
                                <div class="appointment-item">
                                    <div class="appointment-time">
                                        <strong>' . date('H:i', strtotime($cita['fecha_cita'])) . '</strong>
                                    </div>
                                    <div class="appointment-details">
                                        <h4>' . $cita['nombre_mascota'] . '</h4>
                                        <p>' . $cita['nombre_servicio'] . ' - ' . $cita['cliente_nombre'] . '</p>
                                    </div>
                                    <div class="appointment-status ' . strtolower($cita['estado']) . '">
                                        ' . $cita['estado'] . '
                                    </div>
                                </div>';
                            }
                        } else {
                            echo '<div class="no-data">No hay citas programadas para hoy</div>';
                        }
                    } catch(PDOException $e) {
                        echo '<div class="no-data">Error al cargar las citas</div>';
                    }
                    ?>
                </div>
            </section>
        </main>
    </div>
</body>
</html>