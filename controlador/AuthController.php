<?php
class AuthController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function login($id_usuario, $cargo, $password) {
        try {
            $stmt = $this->db->prepare("
                SELECT e.*, c.nombre_cargo 
                FROM empleados e 
                JOIN cargos c ON e.id_cargo = c.id_cargo 
                WHERE e.id_usuario = ? AND c.nombre_cargo = ? AND e.activo = 1
            ");
            $stmt->execute([$id_usuario, $cargo]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($usuario) {
                // Verificar contraseña (en este caso son contraseñas simples)
                if ($password === 'admin123' || $password === 'vet123' || 
                    $password === 'recepcion123' || $password === 'estetica123') {
                    return $usuario;
                }
            }
            return false;
        } catch(PDOException $e) {
            return false;
        }
    }

    public function logout() {
        session_destroy();
        return true;
    }

    public function verificarPermisos($cargo, $modulo) {
        $permisos = [
            'Administrador' => ['clientes', 'mascotas', 'citas', 'empleados', 'servicios', 'inventario', 'pagos', 'historial_medico', 'reportes'],
            'Veterinario' => ['mascotas', 'citas', 'servicios', 'historial_medico'],
            'Recepcionista' => ['clientes', 'mascotas', 'citas', 'servicios', 'pagos'],
            'Estética' => ['citas', 'servicios']
        ];

        return isset($permisos[$cargo]) && in_array($modulo, $permisos[$cargo]);
    }
}
?>