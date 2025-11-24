<?php
class Empleado {
    private $conn;
    private $table_name = "empleados";

    public $id_empleado;
    public $id_usuario;
    public $id_cargo;
    public $nombre;
    public $apellido_paterno;
    public $apellido_materno;
    public $email;
    public $telefono;
    public $password_hash;
    public $fecha_contratacion;
    public $salario;
    public $activo;
    public $fecha_creacion;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET id_usuario=:id_usuario, id_cargo=:id_cargo, nombre=:nombre,
                     apellido_paterno=:apellido_paterno, apellido_materno=:apellido_materno,
                     email=:email, telefono=:telefono, password_hash=:password_hash,
                     fecha_contratacion=:fecha_contratacion, salario=:salario";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_usuario", $this->id_usuario);
        $stmt->bindParam(":id_cargo", $this->id_cargo);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":apellido_paterno", $this->apellido_paterno);
        $stmt->bindParam(":apellido_materno", $this->apellido_materno);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":telefono", $this->telefono);
        $stmt->bindParam(":password_hash", $this->password_hash);
        $stmt->bindParam(":fecha_contratacion", $this->fecha_contratacion);
        $stmt->bindParam(":salario", $this->salario);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function leer() {
        $query = "SELECT e.*, c.nombre_cargo 
                  FROM " . $this->table_name . " e
                  JOIN cargos c ON e.id_cargo = c.id_cargo 
                  WHERE e.activo = 1 
                  ORDER BY e.fecha_creacion DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function actualizar() {
        $query = "UPDATE " . $this->table_name . " 
                 SET id_usuario=:id_usuario, id_cargo=:id_cargo, nombre=:nombre,
                     apellido_paterno=:apellido_paterno, apellido_materno=:apellido_materno,
                     email=:email, telefono=:telefono, fecha_contratacion=:fecha_contratacion,
                     salario=:salario
                 WHERE id_empleado = :id_empleado";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_usuario", $this->id_usuario);
        $stmt->bindParam(":id_cargo", $this->id_cargo);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":apellido_paterno", $this->apellido_paterno);
        $stmt->bindParam(":apellido_materno", $this->apellido_materno);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":telefono", $this->telefono);
        $stmt->bindParam(":fecha_contratacion", $this->fecha_contratacion);
        $stmt->bindParam(":salario", $this->salario);
        $stmt->bindParam(":id_empleado", $this->id_empleado);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function eliminar() {
        $query = "UPDATE " . $this->table_name . " SET activo = 0 WHERE id_empleado = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id_empleado);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>