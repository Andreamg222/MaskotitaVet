<?php
class Mascota {
    private $conn;
    private $table_name = "mascotas";

    public $id_mascota;
    public $id_cliente;
    public $id_especie;
    public $id_raza;
    public $nombre_mascota;
    public $fecha_nacimiento;
    public $sexo;
    public $color;
    public $peso;
    public $alergias;
    public $condiciones_medicas;
    public $activo;
    public $fecha_registro;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET id_cliente=:id_cliente, id_especie=:id_especie, id_raza=:id_raza,
                     nombre_mascota=:nombre_mascota, fecha_nacimiento=:fecha_nacimiento,
                     sexo=:sexo, color=:color, peso=:peso, alergias=:alergias,
                     condiciones_medicas=:condiciones_medicas";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_cliente", $this->id_cliente);
        $stmt->bindParam(":id_especie", $this->id_especie);
        $stmt->bindParam(":id_raza", $this->id_raza);
        $stmt->bindParam(":nombre_mascota", $this->nombre_mascota);
        $stmt->bindParam(":fecha_nacimiento", $this->fecha_nacimiento);
        $stmt->bindParam(":sexo", $this->sexo);
        $stmt->bindParam(":color", $this->color);
        $stmt->bindParam(":peso", $this->peso);
        $stmt->bindParam(":alergias", $this->alergias);
        $stmt->bindParam(":condiciones_medicas", $this->condiciones_medicas);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function leer() {
        $query = "SELECT m.*, e.nombre_especie, r.nombre_raza, c.nombre as cliente_nombre 
                  FROM " . $this->table_name . " m
                  JOIN especies e ON m.id_especie = e.id_especie 
                  LEFT JOIN razas r ON m.id_raza = r.id_raza 
                  JOIN clientes c ON m.id_cliente = c.id_cliente 
                  WHERE m.activo = 1 
                  ORDER BY m.fecha_registro DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function actualizar() {
        $query = "UPDATE " . $this->table_name . " 
                 SET id_cliente=:id_cliente, id_especie=:id_especie, id_raza=:id_raza,
                     nombre_mascota=:nombre_mascota, fecha_nacimiento=:fecha_nacimiento,
                     sexo=:sexo, color=:color, peso=:peso, alergias=:alergias,
                     condiciones_medicas=:condiciones_medicas
                 WHERE id_mascota = :id_mascota";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_cliente", $this->id_cliente);
        $stmt->bindParam(":id_especie", $this->id_especie);
        $stmt->bindParam(":id_raza", $this->id_raza);
        $stmt->bindParam(":nombre_mascota", $this->nombre_mascota);
        $stmt->bindParam(":fecha_nacimiento", $this->fecha_nacimiento);
        $stmt->bindParam(":sexo", $this->sexo);
        $stmt->bindParam(":color", $this->color);
        $stmt->bindParam(":peso", $this->peso);
        $stmt->bindParam(":alergias", $this->alergias);
        $stmt->bindParam(":condiciones_medicas", $this->condiciones_medicas);
        $stmt->bindParam(":id_mascota", $this->id_mascota);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function eliminar() {
        $query = "UPDATE " . $this->table_name . " SET activo = 0 WHERE id_mascota = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id_mascota);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>