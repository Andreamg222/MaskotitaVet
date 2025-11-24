<?php
class PagoController {
    private $pago;
    private $db;

    public function __construct($db) {
        $this->db = $db;
        $this->pago = new Pago($db);
    }

    public function listar() {
        $stmt = $this->pago->leer();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crear($data) {
        $this->pago->id_cita = $data['id_cita'];
        $this->pago->id_cliente = $data['id_cliente'];
        $this->pago->monto_total = $data['monto_total'];
        $this->pago->metodo_pago = $data['metodo_pago'];
        $this->pago->estado_pago = $data['estado_pago'];
        $this->pago->folio_pago = $data['folio_pago'];

        return $this->pago->crear();
    }

    public function eliminar($id) {
        $this->pago->id_pago = $id;
        return $this->pago->eliminar();
    }

    public function obtenerPorId($id) {
        $query = "SELECT p.*, c.nombre as cliente_nombre, c.apellido_paterno, c.apellido_materno,
                         cit.fecha_cita, s.nombre_servicio, s.costo
                  FROM pagos p 
                  JOIN clientes c ON p.id_cliente = c.id_cliente 
                  LEFT JOIN citas cit ON p.id_cita = cit.id_cita 
                  LEFT JOIN servicios s ON cit.id_servicio = s.id_servicio 
                  WHERE p.id_pago = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function generarFolio() {
        return 'PAG' . date('YmdHis') . rand(100, 999);
    }
}
?>