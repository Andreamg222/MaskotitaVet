<?php
class Cliente {
    private $conn;
    private $table_name = "clientes";

    public $id_cliente;
    public $codigo_cliente;
    public $nombre;
    public $apellido_paterno;
    public $apellido_materno;
    public $email;
    public $telefono;
    public $direccion;
    public $colonia;
    public $ciudad;
    public $estado;
    public $codigo_postal;
    public $activo;
    public $fecha_registro;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET codigo_cliente=:codigo_cliente, nombre=:nombre, 
                     apellido_paterno=:apellido_paterno, apellido_materno=:apellido_materno,
                     email=:email, telefono=:telefono, direccion=:direccion,
                     colonia=:colonia, ciudad=:ciudad, estado=:estado, 
                     codigo_postal=:codigo_postal";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":codigo_cliente", $this->codigo_cliente);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":apellido_paterno", $this->apellido_paterno);
        $stmt->bindParam(":apellido_materno", $this->apellido_materno);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":telefono", $this->telefono);
        $stmt->bindParam(":direccion", $this->direccion);
        $stmt->bindParam(":colonia", $this->colonia);
        $stmt->bindParam(":ciudad", $this->ciudad);
        $stmt->bindParam(":estado", $this->estado);
        $stmt->bindParam(":codigo_postal", $this->codigo_postal);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function leer() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE activo = 1 ORDER BY fecha_registro DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function actualizar() {
        $query = "UPDATE " . $this->table_name . " 
                 SET codigo_cliente=:codigo_cliente, nombre=:nombre, 
                     apellido_paterno=:apellido_paterno, apellido_materno=:apellido_materno,
                     email=:email, telefono=:telefono, direccion=:direccion,
                     colonia=:colonia, ciudad=:ciudad, estado=:estado, 
                     codigo_postal=:codigo_postal
                 WHERE id_cliente = :id_cliente";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":codigo_cliente", $this->codigo_cliente);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":apellido_paterno", $this->apellido_paterno);
        $stmt->bindParam(":apellido_materno", $this->apellido_materno);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":telefono", $this->telefono);
        $stmt->bindParam(":direccion", $this->direccion);
        $stmt->bindParam(":colonia", $this->colonia);
        $stmt->bindParam(":ciudad", $this->ciudad);
        $stmt->bindParam(":estado", $this->estado);
        $stmt->bindParam(":codigo_postal", $this->codigo_postal);
        $stmt->bindParam(":id_cliente", $this->id_cliente);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function eliminar() {
        $query = "UPDATE " . $this->table_name . " SET activo = 0 WHERE id_cliente = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id_cliente);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>