<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../modelo/Empleado.php';

class EmpleadoController {
    private $db;
    private $empleadoModel;

    public function __construct() {
        // Crear conexión a base de datos correctamente
        $database = new Database();
        $this->db = $database->getConnection();

        // Cargar modelo
        $this->empleadoModel = new Empleado($this->db);
    }

    public function listar() {
        $stmt = $this->empleadoModel->leer();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crear($data) {
        $this->empleadoModel->id_usuario = $data['id_usuario'];
        $this->empleadoModel->id_cargo = $data['id_cargo'];
        $this->empleadoModel->nombre = $data['nombre'];
        $this->empleadoModel->apellido_paterno = $data['apellido_paterno'];
        $this->empleadoModel->apellido_materno = $data['apellido_materno'];
        $this->empleadoModel->email = $data['email'];
        $this->empleadoModel->telefono = $data['telefono'];
        $this->empleadoModel->salario = $data['salario'];
        $this->empleadoModel->fecha_contratacion = $data['fecha_contratacion'];

        // Password siempre obligatorio al crear
        $this->empleadoModel->password_hash = password_hash($data['password_hash'], PASSWORD_DEFAULT);

        return $this->empleadoModel->crear();
    }

    public function obtener($id) {
        return $this->empleadoModel->obtenerPorId($id);
    }

    public function actualizar($id, $data) {
        $this->empleadoModel->id_empleado = $id;
        $this->empleadoModel->id_usuario = $data['id_usuario'];
        $this->empleadoModel->id_cargo = $data['id_cargo'];
        $this->empleadoModel->nombre = $data['nombre'];
        $this->empleadoModel->apellido_paterno = $data['apellido_paterno'];
        $this->empleadoModel->apellido_materno = $data['apellido_materno'];
        $this->empleadoModel->email = $data['email'];
        $this->empleadoModel->telefono = $data['telefono'];
        $this->empleadoModel->salario = $data['salario'];
        $this->empleadoModel->fecha_contratacion = $data['fecha_contratacion'];

        // Si viene contraseña, se actualiza; si viene vacía, se mantiene
        if (!empty($data['password_hash'])) {
            $this->empleadoModel->password_hash = password_hash($data['password_hash'], PASSWORD_DEFAULT);
        } else {
            $this->empleadoModel->password_hash = null;
        }

        return $this->empleadoModel->actualizar();
    }

    public function eliminar($id) {
        $this->empleadoModel->id_empleado = $id;
        return $this->empleadoModel->eliminar();
    }
}
?>
