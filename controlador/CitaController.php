<?php
class CitaController {
    private $cita;
    private $db;

    public function __construct($db) {
        $this->db = $db;
        $this->cita = new Cita($db);
    }

    public function listar() {
        $stmt = $this->cita->leer();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crear($data) {
        $this->cita->id_mascota = $data['id_mascota'];
        $this->cita->id_servicio = $data['id_servicio'];
        $this->cita->id_veterinario = $data['id_veterinario'];
        $this->cita->fecha_cita = $data['fecha_cita'];
        $this->cita->sintomas = $data['sintomas'];
        $this->cita->estado = $data['estado'];

        return $this->cita->crear();
    }

    public function actualizar($id, $data) {
        $this->cita->id_cita = $id;
        $this->cita->id_mascota = $data['id_mascota'];
        $this->cita->id_servicio = $data['id_servicio'];
        $this->cita->id_veterinario = $data['id_veterinario'];
        $this->cita->fecha_cita = $data['fecha_cita'];
        $this->cita->sintomas = $data['sintomas'];
        $this->cita->estado = $data['estado'];

        return $this->cita->actualizar();
    }

    public function eliminar($id) {
        $this->cita->id_cita = $id;
        return $this->cita->eliminar();
    }

    public function obtenerPorId($id) {
        $query = "SELECT * FROM citas WHERE id_cita = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerCitasHoy() {
        $query = "SELECT c.*, m.nombre_mascota, cl.nombre as cliente_nombre, s.nombre_servicio 
                  FROM citas c 
                  JOIN mascotas m ON c.id_mascota = m.id_mascota 
                  JOIN clientes cl ON m.id_cliente = cl.id_cliente 
                  JOIN servicios s ON c.id_servicio = s.id_servicio 
                  WHERE DATE(c.fecha_cita) = CURDATE() 
                  ORDER BY c.fecha_cita ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>