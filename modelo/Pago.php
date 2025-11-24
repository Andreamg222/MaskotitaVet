<?php
class Pago {
    private $conn;
    private $table_name = "pagos";

    public $id_pago;
    public $id_cita;
    public $id_cliente;
    public $monto_total;
    public $metodo_pago;
    public $estado_pago;
    public $folio_pago;
    public $fecha_pago;
    public $fecha_creacion;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET id_cita=:id_cita, id_cliente=:id_cliente, monto_total=:monto_total,
                     metodo_pago=:metodo_pago, estado_pago=:estado_pago, folio_pago=:folio_pago,
                     fecha_pago=NOW()";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":id_cita", $this->id_cita);
        $stmt->bindParam(":id_cliente", $this->id_cliente);
        $stmt->bindParam(":monto_total", $this->monto_total);
        $stmt->bindParam(":metodo_pago", $this->metodo_pago);
        $stmt->bindParam(":estado_pago", $this->estado_pago);
        $stmt->bindParam(":folio_pago", $this->folio_pago);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function leer() {
        $query = "SELECT p.*, c.nombre as cliente_nombre, cit.fecha_cita, s.nombre_servicio
                  FROM " . $this->table_name . " p
                  JOIN clientes c ON p.id_cliente = c.id_cliente 
                  LEFT JOIN citas cit ON p.id_cita = cit.id_cita 
                  LEFT JOIN servicios s ON cit.id_servicio = s.id_servicio 
                  ORDER BY p.fecha_creacion DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function eliminar() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id_pago = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id_pago);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>