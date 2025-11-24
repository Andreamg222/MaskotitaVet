<?php
class MascotaController {
    private $mascota;
    private $db;

    public function __construct($db) {
        $this->db = $db;
        $this->mascota = new Mascota($db);
    }

    public function listar() {
        $stmt = $this->mascota->leer();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crear($data) {
        $this->mascota->id_cliente = $data['id_cliente'];
        $this->mascota->id_especie = $data['id_especie'];
        $this->mascota->id_raza = $data['id_raza'];
        $this->mascota->nombre_mascota = $data['nombre_mascota'];
        $this->mascota->fecha_nacimiento = $data['fecha_nacimiento'];
        $this->mascota->sexo = $data['sexo'];
        $this->mascota->color = $data['color'];
        $this->mascota->peso = $data['peso'];
        $this->mascota->alergias = $data['alergias'];
        $this->mascota->condiciones_medicas = $data['condiciones_medicas'];

        return $this->mascota->crear();
    }

    public function actualizar($id, $data) {
        $this->mascota->id_mascota = $id;
        $this->mascota->id_cliente = $data['id_cliente'];
        $this->mascota->id_especie = $data['id_especie'];
        $this->mascota->id_raza = $data['id_raza'];
        $this->mascota->nombre_mascota = $data['nombre_mascota'];
        $this->mascota->fecha_nacimiento = $data['fecha_nacimiento'];
        $this->mascota->sexo = $data['sexo'];
        $this->mascota->color = $data['color'];
        $this->mascota->peso = $data['peso'];
        $this->mascota->alergias = $data['alergias'];
        $this->mascota->condiciones_medicas = $data['condiciones_medicas'];

        return $this->mascota->actualizar();
    }

    public function eliminar($id) {
        $this->mascota->id_mascota = $id;
        return $this->mascota->eliminar();
    }

    public function obtenerPorId($id) {
        $query = "SELECT * FROM mascotas WHERE id_mascota = ? AND activo = 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerPorCliente($id_cliente) {
        $query = "SELECT m.*, e.nombre_especie, r.nombre_raza 
                  FROM mascotas m 
                  JOIN especies e ON m.id_especie = e.id_especie 
                  LEFT JOIN razas r ON m.id_raza = r.id_raza 
                  WHERE m.id_cliente = ? AND m.activo = 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id_cliente]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>