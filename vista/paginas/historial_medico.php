<?php
session_start();
if (!isset($_SESSION['id_empleado']) || ($_SESSION['cargo'] !== 'Administrador' && $_SESSION['cargo'] !== 'Veterinario')) {
    header('Location: login.php');
    exit;
}

include '../../config/database.php';
$database = new Database();
$connection = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id_historial = isset($_GET['id']) ? $_GET['id'] : null;
$id_mascota = isset($_GET['mascota']) ? $_GET['mascota'] : null;
$historial = null;
$error = '';
$success = '';

// Búsqueda y filtros
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$filtro_mascota = isset($_GET['filtro_mascota']) ? $_GET['filtro_mascota'] : '';
$filtro_fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : '';
$filtro_fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : '';

// Generar PDF (versión simple sin librerías)
if (isset($_GET['pdf']) && $_GET['pdf'] == 1 && $id_historial) {
    // Obtener datos completos del historial
    $stmt = $connection->prepare("
        SELECT h.*, m.nombre_mascota, m.fecha_nacimiento, m.sexo, m.color, 
               e.nombre as veterinario_nombre,
               c.nombre as cliente_nombre, c.telefono, c.email
        FROM historial_medico h 
        JOIN mascotas m ON h.id_mascota = m.id_mascota 
        JOIN empleados e ON h.id_veterinario = e.id_empleado 
        JOIN clientes c ON m.id_cliente = c.id_cliente 
        WHERE h.id_historial = ?
    ");
    $stmt->execute([$id_historial]);
    $historial = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$historial) {
        die("Historial no encontrado");
    }
    
    // Crear contenido HTML para el PDF
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Historial Médico - '.$historial['nombre_mascota'].'</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.4; }
            .header { text-align: center; border-bottom: 3px solid #26667F; padding-bottom: 15px; margin-bottom: 25px; }
            .header h1 { color: #26667F; margin: 0; font-size: 24px; }
            .header h2 { color: #666; margin: 5px 0; font-size: 18px; }
            .section { margin-bottom: 20px; }
            .section-title { background: #26667F; color: white; padding: 8px 12px; font-weight: bold; border-radius: 4px; }
            .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 10px 0; }
            .info-item { margin: 6px 0; }
            .info-label { font-weight: bold; color: #26667F; min-width: 150px; display: inline-block; }
            .content-box { border: 1px solid #ddd; padding: 12px; margin: 8px 0; background: #f9f9f9; border-radius: 4px; min-height: 40px; }
            .footer { text-align: center; margin-top: 40px; font-size: 12px; color: #666; border-top: 1px solid #ddd; padding-top: 15px; }
            .logo { font-size: 20px; margin-bottom: 10px; }
            @media print {
                body { margin: 15px; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <div class="logo">🐾 Maskotita Vet</div>
            <h1>Historial Médico</h1>
            <h2>Consulta Veterinaria</h2>
        </div>
        
        <div class="section">
            <div class="section-title">Información de la Mascota</div>
            <div class="info-grid">
                <div class="info-item"><span class="info-label">Mascota:</span> '.htmlspecialchars($historial['nombre_mascota']).'</div>
                <div class="info-item"><span class="info-label">Dueño:</span> '.htmlspecialchars($historial['cliente_nombre']).'</div>
                <div class="info-item"><span class="info-label">Sexo:</span> '.htmlspecialchars($historial['sexo']).'</div>
                <div class="info-item"><span class="info-label">Color:</span> '.htmlspecialchars($historial['color']).'</div>
                <div class="info-item"><span class="info-label">Fecha Nacimiento:</span> '.($historial['fecha_nacimiento'] ? date('d/m/Y', strtotime($historial['fecha_nacimiento'])) : 'N/A').'</div>
                <div class="info-item"><span class="info-label">Teléfono:</span> '.htmlspecialchars($historial['telefono']).'</div>
            </div>
        </div>
        
        <div class="section">
            <div class="section-title">Información de la Consulta</div>
            <div class="info-grid">
                <div class="info-item"><span class="info-label">Fecha Consulta:</span> '.date('d/m/Y H:i', strtotime($historial['fecha_consulta'])).'</div>
                <div class="info-item"><span class="info-label">ID Consulta:</span> '.$historial['id_historial'].'</div>
                <div class="info-item"><span class="info-label">Veterinario:</span> '.htmlspecialchars($historial['veterinario_nombre']).'</div>
                <div class="info-item"><span class="info-label">Peso:</span> '.($historial['peso_actual'] ? $historial['peso_actual'].' kg' : 'N/A').'</div>
                <div class="info-item"><span class="info-label">Temperatura:</span> '.($historial['temperatura'] ? $historial['temperatura'].' °C' : 'N/A').'</div>
            </div>
        </div>
        
        <div class="section">
            <div class="section-title">Síntomas Presentados</div>
            <div class="content-box">'.nl2br(htmlspecialchars($historial['sintomas'] ?: 'No se registraron síntomas')).'</div>
        </div>
        
        <div class="section">
            <div class="section-title">Diagnóstico</div>
            <div class="content-box">'.nl2br(htmlspecialchars($historial['diagnostico'] ?: 'No se registró diagnóstico')).'</div>
        </div>
        
        <div class="section">
            <div class="section-title">Tratamiento Prescrito</div>
            <div class="content-box">'.nl2br(htmlspecialchars($historial['tratamiento'] ?: 'No se prescribió tratamiento')).'</div>
        </div>
        
        <div class="section">
            <div class="section-title">Medicamentos Recetados</div>
            <div class="content-box">'.nl2br(htmlspecialchars($historial['medicamentos_recetados'] ?: 'No se recetaron medicamentos')).'</div>
        </div>
        
        <div class="section">
            <div class="section-title">Observaciones</div>
            <div class="content-box">'.nl2br(htmlspecialchars($historial['observaciones'] ?: 'No hay observaciones adicionales')).'</div>
        </div>
        
        <div class="section">
            <div class="section-title">Seguimiento</div>
            <div class="info-item"><span class="info-label">Próxima Cita:</span> '.($historial['proxima_cita'] ? date('d/m/Y', strtotime($historial['proxima_cita'])) : 'No programada').'</div>
        </div>
        
        <div class="footer">
            <p><strong>Documento generado el '.date('d/m/Y H:i:s').' - Maskotita Vet</strong></p>
            <p>Este es un documento médico oficial. Conserve este documento para futuras referencias.</p>
        </div>
    </body>
    </html>';
    
    // Mostrar el HTML para que el usuario pueda imprimir como PDF desde el navegador
    echo $html;
    exit;
}

// MEJORA 1: Redirección automática después de acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'id_mascota' => $_POST['id_mascota'],
        // MEJORA 2: Elegir veterinario según el tipo de usuario
        'id_veterinario' => ($_SESSION['cargo'] === 'Administrador' && isset($_POST['id_veterinario'])) ? $_POST['id_veterinario'] : $_SESSION['id_empleado'],
        'peso_actual' => $_POST['peso_actual'] ?: null,
        'temperatura' => $_POST['temperatura'] ?: null,
        'sintomas' => trim($_POST['sintomas']),
        'diagnostico' => trim($_POST['diagnostico']),
        'tratamiento' => trim($_POST['tratamiento']),
        'medicamentos_recetados' => trim($_POST['medicamentos_recetados']),
        'proxima_cita' => $_POST['proxima_cita'] ?: null,
        'observaciones' => trim($_POST['observaciones'])
    ];

    if ($_POST['action'] === 'create') {
        try {
            $stmt = $connection->prepare("
                INSERT INTO historial_medico (id_mascota, id_veterinario, peso_actual, temperatura, sintomas, diagnostico, tratamiento, medicamentos_recetados, proxima_cita, observaciones) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['id_mascota'],
                $data['id_veterinario'],
                $data['peso_actual'],
                $data['temperatura'],
                $data['sintomas'],
                $data['diagnostico'],
                $data['tratamiento'],
                $data['medicamentos_recetados'],
                $data['proxima_cita'],
                $data['observaciones']
            ]);
            
            // MEJORA 1: Redirección automática a la lista
            $_SESSION['success'] = "Consulta médica registrada exitosamente";
            header('Location: historial_medico.php?action=list');
            exit;
            
        } catch(PDOException $e) {
            $error = "Error al registrar consulta: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'update') {
        try {
            $stmt = $connection->prepare("
                UPDATE historial_medico 
                SET id_mascota=?, id_veterinario=?, peso_actual=?, temperatura=?, sintomas=?, diagnostico=?, tratamiento=?, medicamentos_recetados=?, proxima_cita=?, observaciones=?
                WHERE id_historial=?
            ");
            $stmt->execute([
                $data['id_mascota'],
                $data['id_veterinario'],
                $data['peso_actual'],
                $data['temperatura'],
                $data['sintomas'],
                $data['diagnostico'],
                $data['tratamiento'],
                $data['medicamentos_recetados'],
                $data['proxima_cita'],
                $data['observaciones'],
                $_POST['id_historial']
            ]);
            
            // MEJORA 1: Redirección automática a la lista
            $_SESSION['success'] = "Consulta médica actualizada exitosamente";
            header('Location: historial_medico.php?action=list');
            exit;
            
        } catch(PDOException $e) {
            $error = "Error al actualizar consulta: " . $e->getMessage();
        }
    }
}

if ($id_historial && $action === 'edit') {
    $stmt = $connection->prepare("
        SELECT h.*, m.nombre_mascota, e.nombre as veterinario_nombre 
        FROM historial_medico h 
        JOIN mascotas m ON h.id_mascota = m.id_mascota 
        JOIN empleados e ON h.id_veterinario = e.id_empleado 
        WHERE h.id_historial = ?
    ");
    $stmt->execute([$id_historial]);
    $historial = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($id_historial && $action === 'delete') {
    try {
        $stmt = $connection->prepare("DELETE FROM historial_medico WHERE id_historial = ?");
        $stmt->execute([$id_historial]);
        
        // MEJORA 1: Redirección automática a la lista
        $_SESSION['success'] = "Registro médico eliminado exitosamente";
        header('Location: historial_medico.php?action=list');
        exit;
        
    } catch(PDOException $e) {
        $error = "Error al eliminar registro: " . $e->getMessage();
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

// MEJORA 2: Obtener lista de veterinarios para el administrador
$veterinarios = [];
if ($_SESSION['cargo'] === 'Administrador') {
    $veterinarios = $connection->query("
        SELECT id_empleado, nombre 
        FROM empleados 
        WHERE cargo = 'Veterinario' AND activo = 1 
        ORDER BY nombre
    ")->fetchAll(PDO::FETCH_ASSOC);
}

// Construir consulta para obtener historial médico con filtros
$sql_historial = "
    SELECT h.*, m.nombre_mascota, e.nombre as veterinario_nombre, c.nombre as cliente_nombre,
           m.fecha_nacimiento, m.sexo, m.color
    FROM historial_medico h 
    JOIN mascotas m ON h.id_mascota = m.id_mascota 
    JOIN empleados e ON h.id_veterinario = e.id_empleado 
    JOIN clientes c ON m.id_cliente = c.id_cliente 
    WHERE 1=1
";

$params = [];
$conditions = [];

// Aplicar filtros de búsqueda
if ($id_mascota) {
    $conditions[] = "h.id_mascota = ?";
    $params[] = $id_mascota;
}

if ($search_term) {
    $conditions[] = "(m.nombre_mascota LIKE ? OR c.nombre LIKE ? OR e.nombre LIKE ? OR 
                     h.diagnostico LIKE ? OR h.sintomas LIKE ? OR h.tratamiento LIKE ? OR 
                     h.medicamentos_recetados LIKE ? OR h.observaciones LIKE ?)";
    $search_like = "%$search_term%";
    for ($i = 0; $i < 8; $i++) {
        $params[] = $search_like;
    }
}

if ($filtro_mascota) {
    $conditions[] = "h.id_mascota = ?";
    $params[] = $filtro_mascota;
}

if ($filtro_fecha_inicio) {
    $conditions[] = "DATE(h.fecha_consulta) >= ?";
    $params[] = $filtro_fecha_inicio;
}

if ($filtro_fecha_fin) {
    $conditions[] = "DATE(h.fecha_consulta) <= ?";
    $params[] = $filtro_fecha_fin;
}

if (!empty($conditions)) {
    $sql_historial .= " AND " . implode(" AND ", $conditions);
}

$sql_historial .= " ORDER BY h.fecha_consulta DESC";

// Si no hay filtros, limitar a 50 registros como antes
if (empty($conditions) && !$id_mascota) {
    $sql_historial .= " LIMIT 50";
}

// Ejecutar consulta
$stmt = $connection->prepare($sql_historial);
$stmt->execute($params);
$historiales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// MEJORA 1: Mostrar mensajes de éxito desde la sesión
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
    <title>Historial Médico - Maskotita Vet</title>
    <link rel="stylesheet" href="../estilos/crud.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 20px;
            border-radius: 10px;
            width: 80%;
            max-width: 800px;
            max-height: 80vh;
            overflow-y: auto;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover {
            color: black;
        }
        .historial-detalle {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
        }
        .historial-detalle h4 {
            color: #26667F;
            border-bottom: 2px solid #26667F;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .detalle-item {
            margin-bottom: 10px;
            padding: 8px;
            background: white;
            border-radius: 5px;
            border-left: 4px solid #26667F;
        }
        .detalle-label {
            font-weight: bold;
            color: #26667F;
        }
        .pdf-button {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-left: 10px;
            font-size: 12px;
        }
        .pdf-button:hover {
            background: #c82333;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .filtros-container {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
        }
        .filtros-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        .filtro-group {
            display: flex;
            flex-direction: column;
        }
        .filtro-group label {
            font-weight: 500;
            margin-bottom: 5px;
            color: #26667F;
        }
        .filtro-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 15px;
        }
        .search-box {
            position: relative;
            margin-bottom: 0;
        }
        .search-box input {
            width: 100%;
            padding: 10px 40px 10px 15px;
            border: 2px solid #e9ecef;
            border-radius: 25px;
            font-size: 14px;
            transition: all 0.3s;
        }
        .search-box input:focus {
            border-color: #26667F;
            outline: none;
            box-shadow: 0 0 0 3px rgba(38, 102, 127, 0.1);
        }
        .search-box i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #26667F;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #26667F;
            margin-bottom: 5px;
        }
        .stat-label {
            font-size: 14px;
            color: #6c757d;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 5px;
        }
        .badge-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        .text-muted {
            color: #6c757d;
        }
        .no-results {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }
        .no-results i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #dee2e6;
        }
        .current-pet {
            background: #e7f3ff;
            padding: 10px 15px;
            border-radius: 5px;
            border-left: 4px solid #26667F;
            margin-bottom: 15px;
        }
        .veterinario-info {
            background: #e7f3ff;
            padding: 8px 12px;
            border-radius: 5px;
            border-left: 4px solid #26667F;
            margin: 10px 0;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="crud-container">
        <header class="crud-header">
            <h1><i class="fas fa-file-medical"></i> Historial Médico</h1>
            <div class="header-actions">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Inicio
                </a>
                <?php if ($id_mascota): ?>
                <a href="mascotas.php" class="btn btn-secondary">
                    <i class="fas fa-paw"></i> Volver a Mascotas
                </a>
                <?php endif; ?>
                <?php if ($_SESSION['cargo'] === 'Veterinario' || $_SESSION['cargo'] === 'Administrador'): ?>
                <a href="historial_medico.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nueva Consulta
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
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if (($action === 'create' || $action === 'edit') && ($_SESSION['cargo'] === 'Veterinario' || $_SESSION['cargo'] === 'Administrador')): ?>
        <section class="form-section">
            <h2><?php echo $action === 'create' ? 'Nueva Consulta Médica' : 'Editar Consulta Médica'; ?></h2>
            
            <!-- MEJORA 2: Información del veterinario según el tipo de usuario -->
            <?php if ($_SESSION['cargo'] === 'Veterinario'): ?>
                <div class="veterinario-info">
                    <i class="fas fa-user-md"></i> 
                    <strong>Veterinario responsable:</strong> <?php echo $_SESSION['nombre']; ?>
                    <input type="hidden" name="id_veterinario" value="<?php echo $_SESSION['id_empleado']; ?>">
                </div>
            <?php endif; ?>

            <form method="POST" class="crud-form">
                <input type="hidden" name="action" value="<?php echo $action === 'edit' ? 'update' : 'create'; ?>">
                <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="id_historial" value="<?php echo $historial['id_historial']; ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <!-- MEJORA 2: Campo de selección de veterinario para administradores -->
                    <?php if ($_SESSION['cargo'] === 'Administrador'): ?>
                    <div class="form-group">
                        <label for="id_veterinario">Veterinario Responsable *</label>
                        <select id="id_veterinario" name="id_veterinario" required>
                            <option value="">Selecciona un veterinario</option>
                            <?php foreach ($veterinarios as $vet): ?>
                                <option value="<?php echo $vet['id_empleado']; ?>"
                                    <?php echo ($historial && $historial['id_veterinario'] == $vet['id_empleado']) ? 'selected' : ''; ?>>
                                    <?php echo $vet['nombre']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="id_mascota">Mascota *</label>
                        <select id="id_mascota" name="id_mascota" required>
                            <option value="">Selecciona una mascota</option>
                            <?php foreach ($mascotas as $mas): ?>
                                <option value="<?php echo $mas['id_mascota']; ?>"
                                    <?php echo (($historial && $historial['id_mascota'] == $mas['id_mascota']) || $id_mascota == $mas['id_mascota']) ? 'selected' : ''; ?>>
                                    <?php echo $mas['nombre_mascota'] . ' - ' . $mas['cliente_nombre']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="peso_actual">Peso Actual (kg)</label>
                        <input type="number" id="peso_actual" name="peso_actual" step="0.1"
                               value="<?php echo $historial ? $historial['peso_actual'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="temperatura">Temperatura (°C)</label>
                        <input type="number" id="temperatura" name="temperatura" step="0.1"
                               value="<?php echo $historial ? $historial['temperatura'] : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="proxima_cita">Próxima Cita</label>
                        <input type="date" id="proxima_cita" name="proxima_cita"
                               value="<?php echo $historial ? $historial['proxima_cita'] : ''; ?>">
                    </div>

                    <div class="form-group full-width">
                        <label for="sintomas">Síntomas</label>
                        <textarea id="sintomas" name="sintomas" rows="3" placeholder="Describa los síntomas presentados por la mascota"><?php echo $historial ? $historial['sintomas'] : ''; ?></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label for="diagnostico">Diagnóstico</label>
                        <textarea id="diagnostico" name="diagnostico" rows="3" placeholder="Diagnóstico de la consulta"><?php echo $historial ? $historial['diagnostico'] : ''; ?></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label for="tratamiento">Tratamiento</label>
                        <textarea id="tratamiento" name="tratamiento" rows="3" placeholder="Tratamiento prescrito"><?php echo $historial ? $historial['tratamiento'] : ''; ?></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label for="medicamentos_recetados">Medicamentos Recetados</label>
                        <textarea id="medicamentos_recetados" name="medicamentos_recetados" rows="2" placeholder="Lista de medicamentos recetados"><?php echo $historial ? $historial['medicamentos_recetados'] : ''; ?></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label for="observaciones">Observaciones</label>
                        <textarea id="observaciones" name="observaciones" rows="2" placeholder="Observaciones adicionales"><?php echo $historial ? $historial['observaciones'] : ''; ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> 
                        <?php echo $action === 'create' ? 'Registrar Consulta' : 'Actualizar Consulta'; ?>
                    </button>
                    <!-- MEJORA 1: Redirección a lista después de cancelar -->
                    <a href="historial_medico.php?action=list" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
        <section class="list-section">
            <div class="section-header">
                <h2>Historial de Consultas Médicas</h2>
                <?php if ($id_mascota): 
                    $mascota_actual = $connection->prepare("SELECT nombre_mascota FROM mascotas WHERE id_mascota = ?");
                    $mascota_actual->execute([$id_mascota]);
                    $mascota_nombre = $mascota_actual->fetch(PDO::FETCH_ASSOC);
                ?>
                    <div class="current-pet">
                        <strong>Mascota actual:</strong> <?php echo $mascota_nombre['nombre_mascota']; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Estadísticas -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($historiales); ?></div>
                    <div class="stat-label">Total Consultas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php 
                        $hoy = date('Y-m-d');
                        $consultas_hoy = array_filter($historiales, function($hist) use ($hoy) {
                            return date('Y-m-d', strtotime($hist['fecha_consulta'])) === $hoy;
                        });
                        echo count($consultas_hoy);
                        ?>
                    </div>
                    <div class="stat-label">Consultas Hoy</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php 
                        $proximas_citas = array_filter($historiales, function($hist) {
                            return $hist['proxima_cita'] && strtotime($hist['proxima_cita']) >= strtotime(date('Y-m-d'));
                        });
                        echo count($proximas_citas);
                        ?>
                    </div>
                    <div class="stat-label">Próximas Citas</div>
                </div>
            </div>

            <!-- Filtros de búsqueda -->
            <div class="filtros-container">
                <form method="GET" class="filtros-form">
                    <input type="hidden" name="action" value="list">
                    <?php if ($id_mascota): ?>
                        <input type="hidden" name="mascota" value="<?php echo $id_mascota; ?>">
                    <?php endif; ?>
                    
                    <div class="filtros-grid">
                        <div class="filtro-group">
                            <label for="search">Búsqueda general</label>
                            <div class="search-box">
                                <input type="text" id="search" name="search" 
                                       value="<?php echo htmlspecialchars($search_term); ?>" 
                                       placeholder="Buscar por mascota, cliente, diagnóstico, síntomas...">
                                <i class="fas fa-search"></i>
                            </div>
                        </div>

                        <div class="filtro-group">
                            <label for="filtro_mascota">Filtrar por mascota</label>
                            <select id="filtro_mascota" name="filtro_mascota">
                                <option value="">Todas las mascotas</option>
                                <?php foreach ($mascotas as $mas): ?>
                                    <option value="<?php echo $mas['id_mascota']; ?>"
                                        <?php echo $filtro_mascota == $mas['id_mascota'] ? 'selected' : ''; ?>>
                                        <?php echo $mas['nombre_mascota'] . ' - ' . $mas['cliente_nombre']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filtro-group">
                            <label for="fecha_inicio">Fecha desde</label>
                            <input type="date" id="fecha_inicio" name="fecha_inicio" 
                                   value="<?php echo $filtro_fecha_inicio; ?>">
                        </div>

                        <div class="filtro-group">
                            <label for="fecha_fin">Fecha hasta</label>
                            <input type="date" id="fecha_fin" name="fecha_fin" 
                                   value="<?php echo $filtro_fecha_fin; ?>">
                        </div>
                    </div>

                    <div class="filtro-buttons">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Aplicar Filtros
                        </button>
                        <a href="historial_medico.php<?php echo $id_mascota ? '?mascota=' . $id_mascota : ''; ?>" 
                           class="btn btn-secondary">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>

            <!-- Resultados -->
            <div class="table-container">
                <?php if (empty($historiales)): ?>
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <h3>No se encontraron consultas</h3>
                        <p><?php echo $search_term || $filtro_mascota || $filtro_fecha_inicio || $filtro_fecha_fin ? 
                            'Intenta ajustar los filtros de búsqueda.' : 
                            'No hay consultas médicas registradas.'; ?></p>
                    </div>
                <?php else: ?>
                <table class="crud-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Mascota</th>
                            <th>Cliente</th>
                            <th>Veterinario</th>
                            <th>Diagnóstico</th>
                            <th>Próxima Cita</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historiales as $hist): ?>
                        <tr>
                            <td>
                                <strong><?php echo date('d/m/Y', strtotime($hist['fecha_consulta'])); ?></strong><br>
                                <small><?php echo date('H:i', strtotime($hist['fecha_consulta'])); ?></small>
                            </td>
                            <td>
                                <strong><?php echo $hist['nombre_mascota']; ?></strong><br>
                                <small><?php echo $hist['sexo'] . ' · ' . $hist['color']; ?></small>
                            </td>
                            <td><?php echo $hist['cliente_nombre']; ?></td>
                            <td><?php echo $hist['veterinario_nombre']; ?></td>
                            <td>
                                <?php if ($hist['diagnostico']): ?>
                                    <span title="<?php echo htmlspecialchars($hist['diagnostico']); ?>">
                                        <?php echo strlen($hist['diagnostico']) > 50 ? 
                                            substr($hist['diagnostico'], 0, 50) . '...' : 
                                            $hist['diagnostico']; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($hist['proxima_cita']): ?>
                                    <strong><?php echo date('d/m/Y', strtotime($hist['proxima_cita'])); ?></strong>
                                    <?php if (strtotime($hist['proxima_cita']) < strtotime('+7 days')): ?>
                                        <span class="badge badge-warning">Próxima</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">No programada</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($_SESSION['cargo'] === 'Veterinario' || $_SESSION['cargo'] === 'Administrador'): ?>
                                    <a href="historial_medico.php?action=edit&id=<?php echo $hist['id_historial']; ?>" 
                                       class="btn btn-sm btn-warning" title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="historial_medico.php?action=delete&id=<?php echo $hist['id_historial']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('¿Estás seguro de eliminar este registro médico?')"
                                       title="Eliminar">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                    <button class="btn btn-sm btn-info" 
                                            onclick="verDetalles(<?php echo $hist['id_historial']; ?>)"
                                            title="Ver detalles">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="historial_medico.php?pdf=1&id=<?php echo $hist['id_historial']; ?>" 
                                       class="pdf-button" target="_blank" title="Generar PDF">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>

    <!-- Modal para ver detalles del historial -->
    <div id="modalDetalles" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <div id="detallesContenido">
                <!-- El contenido se cargará aquí dinámicamente -->
            </div>
        </div>
    </div>

    <script>
        // Búsqueda en tiempo real
        document.getElementById('search')?.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('.crud-table tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Modal functionality
        const modal = document.getElementById('modalDetalles');
        const closeBtn = document.querySelector('.close');

        closeBtn.onclick = function() {
            modal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Función mejorada para ver detalles
        function verDetalles(idHistorial) {
            // Buscar los datos en la tabla
            const rows = document.querySelectorAll('.crud-table tbody tr');
            let historialData = null;
            
            rows.forEach(row => {
                const editLink = row.querySelector('a[href*="action=edit&id=' + idHistorial + '"]');
                if (editLink) {
                    const cells = row.cells;
                    historialData = {
                        fecha: cells[0].textContent.trim(),
                        mascota: cells[1].querySelector('strong').textContent.trim(),
                        cliente: cells[2].textContent.trim(),
                        veterinario: cells[3].textContent.trim(),
                        diagnostico: cells[4].textContent.trim(),
                        proximaCita: cells[5].textContent.trim()
                    };
                }
            });

            if (!historialData) {
                alert('No se pudieron cargar los detalles del historial.');
                return;
            }

            // Crear contenido del modal
            const contenido = `
                <div class="historial-detalle">
                    <h4><i class="fas fa-file-medical-alt"></i> Detalles de la Consulta Médica</h4>
                    <div style="text-align: right; margin-bottom: 15px;">
                        <a href="historial_medico.php?pdf=1&id=${idHistorial}" class="pdf-button" target="_blank">
                            <i class="fas fa-file-pdf"></i> Generar PDF Completo
                        </a>
                    </div>
                    <div class="detalle-item">
                        <span class="detalle-label">ID de Consulta:</span> ${idHistorial}
                    </div>
                    <div class="detalle-item">
                        <span class="detalle-label">Fecha de Consulta:</span> ${historialData.fecha}
                    </div>
                    <div class="detalle-item">
                        <span class="detalle-label">Mascota:</span> ${historialData.mascota}
                    </div>
                    <div class="detalle-item">
                        <span class="detalle-label">Cliente:</span> ${historialData.cliente}
                    </div>
                    <div class="detalle-item">
                        <span class="detalle-label">Veterinario:</span> ${historialData.veterinario}
                    </div>
                    <div class="detalle-item">
                        <span class="detalle-label">Diagnóstico:</span><br>
                        ${historialData.diagnostico}
                    </div>
                    <div class="detalle-item">
                        <span class="detalle-label">Próxima Cita:</span> ${historialData.proximaCita}
                    </div>
                    <div class="detalle-item">
                        <span class="detalle-label">Información completa:</span><br>
                        <small>Para ver todos los detalles como síntomas, tratamiento, medicamentos y observaciones, 
                        genere el PDF completo o edite el registro.</small>
                    </div>
                </div>
            `;
            
            document.getElementById('detallesContenido').innerHTML = contenido;
            modal.style.display = 'block';
        }

        // Validación de fechas en los filtros
        document.addEventListener('DOMContentLoaded', function() {
            const fechaInicio = document.getElementById('fecha_inicio');
            const fechaFin = document.getElementById('fecha_fin');
            
            if (fechaInicio && fechaFin) {
                fechaInicio.addEventListener('change', function() {
                    if (fechaInicio.value && fechaFin.value && fechaInicio.value > fechaFin.value) {
                        fechaFin.value = fechaInicio.value;
                    }
                });
                
                fechaFin.addEventListener('change', function() {
                    if (fechaInicio.value && fechaFin.value && fechaFin.value < fechaInicio.value) {
                        fechaInicio.value = fechaFin.value;
                    }
                });
            }
        });
    </script>
</body>
</html>