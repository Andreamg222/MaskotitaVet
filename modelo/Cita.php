<?php
class Cita {
    private $conn;
    private $table_name = "citas";

    public $id_cita;
    public $id_mascota;
    public $id_servicio;
    public $id_veterinario;
    public $fecha_cita;
    public $sintomas;
    public $estado;
    public $fecha_creacion;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET id_mascota=:id_mascota, id_servicio=:id_servicio, 
                     id_veterinario=:id_veterinario, fecha_cita=:fecha_cita,
                     sintomas=:sintomas, estado=:estado";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_mascota", $this->id_mascota);
        $stmt->bindParam(":id_servicio", $this->id_servicio);
        $stmt->bindParam(":id_veterinario", $this->id_veterinario);
        $stmt->bindParam(":fecha_cita", $this->fecha_cita);
        $stmt->bindParam(":sintomas", $this->sintomas);
        $stmt->bindParam(":estado", $this->estado);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function leer() {
        $query = "SELECT c.*, m.nombre_mascota, s.nombre_servicio, 
                         e.nombre as veterinario_nombre, cl.nombre as cliente_nombre
                  FROM " . $this->table_name . " c
                  JOIN mascotas m ON c.id_mascota = m.id_mascota 
                  JOIN servicios s ON c.id_servicio = s.id_servicio 
                  LEFT JOIN empleados e ON c.id_veterinario = e.id_empleado 
                  JOIN clientes cl ON m.id_cliente = cl.id_cliente 
                  ORDER BY c.fecha_cita DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function actualizar() {
        $query = "UPDATE " . $this->table_name . " 
                 SET id_mascota=:id_mascota, id_servicio=:id_servicio, 
                     id_veterinario=:id_veterinario, fecha_cita=:fecha_cita,
                     sintomas=:sintomas, estado=:estado
                 WHERE id_cita = :id_cita";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_mascota", $this->id_mascota);
        $stmt->bindParam(":id_servicio", $this->id_servicio);
        $stmt->bindParam(":id_veterinario", $this->id_veterinario);
        $stmt->bindParam(":fecha_cita", $this->fecha_cita);
        $stmt->bindParam(":sintomas", $this->sintomas);
        $stmt->bindParam(":estado", $this->estado);
        $stmt->bindParam(":id_cita", $this->id_cita);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function eliminar() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id_cita = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id_cita);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>