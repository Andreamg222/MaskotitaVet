<?php
class HistorialMedicoController {
    private $historial;
    private $db;

    public function __construct($db) {
        $this->db = $db;
        $this->historial = new HistorialMedico($db);
    }

    public function listar() {
        $stmt = $this->historial->leer();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crear($data) {
        $this->historial->id_mascota = $data['id_mascota'];
        $this->historial->id_veterinario = $data['id_veterinario'];
        $this->historial->peso_actual = $data['peso_actual'];
        $this->historial->temperatura = $data['temperatura'];
        $this->historial->sintomas = $data['sintomas'];
        $this->historial->diagnostico = $data['diagnostico'];
        $this->historial->tratamiento = $data['tratamiento'];
        $this->historial->medicamentos_recetados = $data['medicamentos_recetados'];
        $this->historial->proxima_cita = $data['proxima_cita'];
        $this->historial->observaciones = $data['observaciones'];

        return $this->historial->crear();
    }

    public function actualizar($id, $data) {
        $this->historial->id_historial = $id;
        $this->historial->id_mascota = $data['id_mascota'];
        $this->historial->peso_actual = $data['peso_actual'];
        $this->historial->temperatura = $data['temperatura'];
        $this->historial->sintomas = $data['sintomas'];
        $this->historial->diagnostico = $data['diagnostico'];
        $this->historial->tratamiento = $data['tratamiento'];
        $this->historial->medicamentos_recetados = $data['medicamentos_recetados'];
        $this->historial->proxima_cita = $data['proxima_cita'];
        $this->historial->observaciones = $data['observaciones'];

        return $this->historial->actualizar();
    }

    public function eliminar($id) {
        $this->historial->id_historial = $id;
        return $this->historial->eliminar();
    }

    public function obtenerPorId($id) {
        $query = "SELECT * FROM historial_medico WHERE id_historial = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerPorMascota($id_mascota) {
        $query = "SELECT h.*, e.nombre as veterinario_nombre 
                  FROM historial_medico h 
                  JOIN empleados e ON h.id_veterinario = e.id_empleado 
                  WHERE h.id_mascota = ? 
                  ORDER BY h.fecha_consulta DESC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id_mascota]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>