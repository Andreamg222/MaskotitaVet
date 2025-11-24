<?php
class HistorialMedico {
    private $conn;
    private $table_name = "historial_medico";

    public $id_historial;
    public $id_mascota;
    public $id_veterinario;
    public $peso_actual;
    public $temperatura;
    public $sintomas;
    public $diagnostico;
    public $tratamiento;
    public $medicamentos_recetados;
    public $proxima_cita;
    public $observaciones;
    public $fecha_consulta;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET id_mascota=:id_mascota, id_veterinario=:id_veterinario,
                     peso_actual=:peso_actual, temperatura=:temperatura,
                     sintomas=:sintomas, diagnostico=:diagnostico,
                     tratamiento=:tratamiento, medicamentos_recetados=:medicamentos_recetados,
                     proxima_cita=:proxima_cita, observaciones=:observaciones";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_mascota", $this->id_mascota);
        $stmt->bindParam(":id_veterinario", $this->id_veterinario);
        $stmt->bindParam(":peso_actual", $this->peso_actual);
        $stmt->bindParam(":temperatura", $this->temperatura);
        $stmt->bindParam(":sintomas", $this->sintomas);
        $stmt->bindParam(":diagnostico", $this->diagnostico);
        $stmt->bindParam(":tratamiento", $this->tratamiento);
        $stmt->bindParam(":medicamentos_recetados", $this->medicamentos_recetados);
        $stmt->bindParam(":proxima_cita", $this->proxima_cita);
        $stmt->bindParam(":observaciones", $this->observaciones);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function leer() {
        $query = "SELECT h.*, m.nombre_mascota, e.nombre as veterinario_nombre, c.nombre as cliente_nombre
                  FROM " . $this->table_name . " h
                  JOIN mascotas m ON h.id_mascota = m.id_mascota 
                  JOIN empleados e ON h.id_veterinario = e.id_empleado 
                  JOIN clientes c ON m.id_cliente = c.id_cliente 
                  ORDER BY h.fecha_consulta DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function actualizar() {
        $query = "UPDATE " . $this->table_name . " 
                 SET id_mascota=:id_mascota, peso_actual=:peso_actual, temperatura=:temperatura,
                     sintomas=:sintomas, diagnostico=:diagnostico, tratamiento=:tratamiento,
                     medicamentos_recetados=:medicamentos_recetados, proxima_cita=:proxima_cita,
                     observaciones=:observaciones
                 WHERE id_historial = :id_historial";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_mascota", $this->id_mascota);
        $stmt->bindParam(":peso_actual", $this->peso_actual);
        $stmt->bindParam(":temperatura", $this->temperatura);
        $stmt->bindParam(":sintomas", $this->sintomas);
        $stmt->bindParam(":diagnostico", $this->diagnostico);
        $stmt->bindParam(":tratamiento", $this->tratamiento);
        $stmt->bindParam(":medicamentos_recetados", $this->medicamentos_recetados);
        $stmt->bindParam(":proxima_cita", $this->proxima_cita);
        $stmt->bindParam(":observaciones", $this->observaciones);
        $stmt->bindParam(":id_historial", $this->id_historial);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function eliminar() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id_historial = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id_historial);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>