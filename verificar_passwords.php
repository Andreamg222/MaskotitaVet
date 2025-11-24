<?php
// verificar_passwords.php - Colócalo en la raíz del proyecto
echo "<h1>Verificador de Contraseñas - Maskotita Vet</h1>";

// Incluir database.php desde la raíz
include 'config/database.php';

try {
    $database = new Database();
    $connection = $database->getConnection();
    
    if (!$connection) {
        die("No se pudo conectar a la base de datos");
    }
    
    echo "<h2>Estado actual de las contraseñas:</h2>";
    
    // Verificar empleados existentes
    $stmt = $connection->query("SELECT id_empleado, id_usuario, nombre, email, password_hash FROM empleados WHERE activo = 1");
    $empleados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($empleados)) {
        echo "<p>No hay empleados activos en la base de datos.</p>";
    } else {
        foreach ($empleados as $emp) {
            echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px 0;'>";
            echo "<strong>ID Usuario:</strong> " . $emp['id_usuario'] . "<br>";
            echo "<strong>Nombre:</strong> " . $emp['nombre'] . "<br>";
            echo "<strong>Email:</strong> " . $emp['email'] . "<br>";
            echo "<strong>Hash almacenado:</strong> " . substr($emp['password_hash'], 0, 50) . "...<br>";
            
            // Probar contraseñas comunes
            $passwords = ['admin123', 'vet123', 'recepcion123', 'estetica123', 'maskotita2025', 'password123'];
            $encontrada = false;
            
            echo "<strong>Prueba de contraseñas:</strong><br>";
            foreach ($passwords as $pass) {
                if (password_verify($pass, $emp['password_hash'])) {
                    echo "<span style='color: green; font-weight: bold;'>✓ CONTRASEÑA VÁLIDA: <strong>$pass</strong></span><br>";
                    $encontrada = true;
                    break;
                } else {
                    echo "<span style='color: gray;'>✗ $pass</span><br>";
                }
            }
            
            if (!$encontrada) {
                echo "<span style='color: red; font-weight: bold;'>✗ NINGUNA CONTRASEÑA FUNCIONA</span><br>";
            }
            
            echo "</div>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<hr>
<h3>Instrucciones:</h3>
<ol>
    <li>Si ves una contraseña en <span style='color: green;'>VERDE</span>, úsala para hacer login</li>
    <li>Si ves <span style='color: red;'>ROJO</span>, ejecuta reset_passwords.php</li>
    <li>Después de verificar, <strong>BORRA este archivo</strong> por seguridad</li>
</ol>