<?php
session_start();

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

if (isset($_SESSION['id_empleado'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cargo = trim($_POST['cargo']);
    $id_usuario = trim($_POST['id_usuario']);
    $password = $_POST['password'];
    
    if (empty($cargo) || empty($id_usuario) || empty($password)) {
        $error = "Todos los campos son obligatorios.";
    } else {
        $database = new Database();
        $connection = $database->getConnection();
        
        if ($connection) {
            try {
                $stmt = $connection->prepare("
                    SELECT e.*, c.nombre_cargo 
                    FROM empleados e 
                    JOIN cargos c ON e.id_cargo = c.id_cargo 
                    WHERE e.id_usuario = ? AND c.nombre_cargo = ? AND e.activo = 1
                ");
                $stmt->execute([$id_usuario, $cargo]);
                $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($usuario && password_verify($password, $usuario['password_hash'])) {
                    $_SESSION['id_empleado'] = $usuario['id_empleado'];
                    $_SESSION['id_usuario'] = $usuario['id_usuario'];
                    $_SESSION['cargo'] = $usuario['nombre_cargo'];
                    $_SESSION['nombre_completo'] = $usuario['nombre'] . ' ' . $usuario['apellido_paterno'];
                    $_SESSION['email'] = $usuario['email'];
                    $_SESSION['login_time'] = time();
                    
                    header('Location: dashboard.php');
                    exit;
                } else {
                    $error = "Usuario, cargo o contraseña incorrectos.";
                }
            } catch(PDOException $e) {
                $error = "Error del sistema: " . $e->getMessage();
            }
        } else {
            $error = "Error de conexión a la base de datos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maskotita Vet - Iniciar Sesión</title>
    <link rel="stylesheet" href="../estilos/InicioSesion.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <header class="main-header">
        <div class="header-content">
            <img src="../Imagenes/logo.png" alt="Maskotita Vet" class="logo">
            <h1>Maskotita Vet</h1>
        </div>
    </header>

    <main class="login-container">
        <div class="login-form-container">
            <div class="login-header">
                <h2>Iniciar Sesión</h2>
                <p>¡BIENVENIDO!</p>
                <p>Accede a tu cuenta de Maskotita Vet</p>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form class="login-form" method="POST">
                <div class="form-group">
                    <label for="cargo">Cargo:</label>
                    <select id="cargo" name="cargo" required>
                        <option value="">Selecciona tu cargo</option>
                        <option value="Administrador" <?php echo (isset($_POST['cargo']) && $_POST['cargo'] == 'Administrador') ? 'selected' : ''; ?>>Administrador</option>
                        <option value="Veterinario" <?php echo (isset($_POST['cargo']) && $_POST['cargo'] == 'Veterinario') ? 'selected' : ''; ?>>Veterinario</option>
                        <option value="Recepcionista" <?php echo (isset($_POST['cargo']) && $_POST['cargo'] == 'Recepcionista') ? 'selected' : ''; ?>>Recepcionista</option>
                        <option value="Estética" <?php echo (isset($_POST['cargo']) && $_POST['cargo'] == 'Estética') ? 'selected' : ''; ?>>Personal de Estética</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_usuario">Usuario:</label>
                    <input type="text" id="id_usuario" name="id_usuario" required 
                           placeholder="Ej: ADM001, VET001, REC001, EST001"
                           value="<?php echo isset($_POST['id_usuario']) ? htmlspecialchars($_POST['id_usuario']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required
                           placeholder="Ingresa tu contraseña">
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                </button>
                <button class="btn-index" onclick="window.location='../../index.php'">
                     <i class="fa-solid fa-house"></i> Inicio
                </button>

            </form>
        </div>
    </main>

    <footer class="main-footer">
        <div class="footer-content">
            <div class="footer-logo">
                <img src="../Imagenes/LogoBN.png" alt="Maskotita Vet" class="footer-logo">
            </div>
           <div class="footer-columna">
                <h3>Contacto</h3>
                <ul>
                    <li><i class="fas fa-phone"></i> (55) 5213 - 5395</li>
                    <li><i class="fab fa-facebook"></i> Facebook: <a href="https://www.facebook.com/share/17bwAWTctj/?mibextid=wwXIfr">Maskotita Vet </a></li>
                    <li><i class="fas fa-map-marker-alt"></i> Manuel Bernal 12, entre calle Mario y Víctor, Pavon, 57610 Cdad. Nezahualcóyotl, Méx.</li>
                </ul>
            </div>
    </footer>

    <script>
        // Convertir a mayúsculas el ID de usuario
        document.getElementById('id_usuario').addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });

        // Focus en el campo de cargo al cargar
        document.getElementById('cargo').focus();
    </script>
</body>
</html>