<?php
class ServicioController {
    private $servicio;
    private $db;

    public function __construct($db) {
        $this->db = $db;
        $this->servicio = new Servicio($db);
    }

    public function listar() {
        $stmt = $this->servicio->leer();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crear($data) {
        $this->servicio->nombre_servicio = $data['nombre_servicio'];
        $this->servicio->tipo_servicio = $data['tipo_servicio'];
        $this->servicio->descripcion = $data['descripcion'];
        $this->servicio->duracion_estimada = $data['duracion_estimada'];
        $this->servicio->costo = $data['costo'];

        return $this->servicio->crear();
    }

    public function actualizar($id, $data) {
        $this->servicio->id_servicio = $id;
        $this->servicio->nombre_servicio = $data['nombre_servicio'];
        $this->servicio->tipo_servicio = $data['tipo_servicio'];
        $this->servicio->descripcion = $data['descripcion'];
        $this->servicio->duracion_estimada = $data['duracion_estimada'];
        $this->servicio->costo = $data['costo'];

        return $this->servicio->actualizar();
    }

    public function eliminar($id) {
        $this->servicio->id_servicio = $id;
        return $this->servicio->eliminar();
    }

    public function obtenerPorId($id) {
        $query = "SELECT * FROM servicios WHERE id_servicio = ? AND activo = 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>