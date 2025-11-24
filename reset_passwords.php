<?php
// reset_passwords.php - Colócalo en la raíz del proyecto
echo "<h1>Reseteo de Contraseñas - Maskotita Vet</h1>";

include 'config/database.php';

try {
    $database = new Database();
    $connection = $database->getConnection();
    
    // Contraseñas a establecer
    $usuarios_passwords = [
        'ADM001' => 'admin123',
        'VET001' => 'vet123', 
        'REC001' => 'recepcion123',
        'EST001' => 'estetica123'
    ];
    
    foreach ($usuarios_passwords as $id_usuario => $password) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $connection->prepare("UPDATE empleados SET password_hash = ? WHERE id_usuario = ?");
        
        if ($stmt->execute([$password_hash, $id_usuario])) {
            echo "<div style='color: green; margin: 10px 0;'>";
            echo "✅ <strong>$id_usuario</strong> - Nueva contraseña: <strong>$password</strong><br>";
            
            // Verificar que se guardó correctamente
            $stmt_check = $connection->prepare("SELECT password_hash FROM empleados WHERE id_usuario = ?");
            $stmt_check->execute([$id_usuario]);
            $hash_guardado = $stmt_check->fetchColumn();
            
            if (password_verify($password, $hash_guardado)) {
                echo "✅ Verificación: CORRECTO<br>";
            } else {
                echo "❌ Verificación: FALLÓ<br>";
            }
            echo "</div>";
        } else {
            echo "<div style='color: red;'>❌ Error actualizando $id_usuario</div>";
        }
    }
    
    echo "<hr><h3>Resumen de contraseñas:</h3>";
    echo "<ul>";
    foreach ($usuarios_passwords as $id => $pass) {
        echo "<li><strong>$id</strong> : $pass</li>";
    }
    echo "</ul>";
    
    echo "<p style='color: red; font-weight: bold;'>⚠️ ¡NO OLVIDES BORRAR ESTE ARCHIVO DESPUÉS DE USARLO!</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>