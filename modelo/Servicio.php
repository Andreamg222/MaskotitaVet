<?php
class Servicio {
    private $conn;
    private $table_name = "servicios";

    public $id_servicio;
    public $nombre_servicio;
    public $tipo_servicio;
    public $descripcion;
    public $duracion_estimada;
    public $costo;
    public $activo;
    public $fecha_creacion;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET nombre_servicio=:nombre_servicio, tipo_servicio=:tipo_servicio,
                     descripcion=:descripcion, duracion_estimada=:duracion_estimada,
                     costo=:costo";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":nombre_servicio", $this->nombre_servicio);
        $stmt->bindParam(":tipo_servicio", $this->tipo_servicio);
        $stmt->bindParam(":descripcion", $this->descripcion);
        $stmt->bindParam(":duracion_estimada", $this->duracion_estimada);
        $stmt->bindParam(":costo", $this->costo);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function leer() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE activo = 1 ORDER BY tipo_servicio, nombre_servicio";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function actualizar() {
        $query = "UPDATE " . $this->table_name . " 
                 SET nombre_servicio=:nombre_servicio, tipo_servicio=:tipo_servicio,
                     descripcion=:descripcion, duracion_estimada=:duracion_estimada,
                     costo=:costo
                 WHERE id_servicio = :id_servicio";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":nombre_servicio", $this->nombre_servicio);
        $stmt->bindParam(":tipo_servicio", $this->tipo_servicio);
        $stmt->bindParam(":descripcion", $this->descripcion);
        $stmt->bindParam(":duracion_estimada", $this->duracion_estimada);
        $stmt->bindParam(":costo", $this->costo);
        $stmt->bindParam(":id_servicio", $this->id_servicio);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function eliminar() {
        $query = "UPDATE " . $this->table_name . " SET activo = 0 WHERE id_servicio = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id_servicio);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>