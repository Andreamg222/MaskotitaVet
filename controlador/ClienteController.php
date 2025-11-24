<?php
class ClienteController {
    private $cliente;
    private $db;

    public function __construct($db) {
        $this->db = $db;
        $this->cliente = new Cliente($db);
    }

    public function listar() {
        try {
            $stmt = $this->cliente->leer();
            $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return ['success' => true, 'data' => $clientes];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error al listar clientes: ' . $e->getMessage()];
        }
    }

    public function crear($data) {
        try {
            // Validaciones básicas
            if (empty($data['codigo_cliente']) || empty($data['nombre'])) {
                return ['success' => false, 'message' => 'Código de cliente y nombre son requeridos'];
            }

            // Asignar valores
            $this->cliente->codigo_cliente = $data['codigo_cliente'];
            $this->cliente->nombre = $data['nombre'];
            $this->cliente->apellido_paterno = $data['apellido_paterno'] ?? ''; // CORREGIDO (sin ñ)
            $this->cliente->apellido_materno = $data['apellido_materno'] ?? ''; // CORREGIDO (sin ñ)
            $this->cliente->email = $data['email'] ?? '';
            $this->cliente->telefono = $data['telefono'] ?? '';
            $this->cliente->direccion = $data['direccion'] ?? '';
            $this->cliente->colonia = $data['colonia'] ?? '';
            $this->cliente->ciudad = $data['ciudad'] ?? '';
            $this->cliente->estado = $data['estado'] ?? '';
            $this->cliente->codigo_postal = $data['codigo_postal'] ?? '';

            $resultado = $this->cliente->crear();
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Cliente creado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Error al crear el cliente'];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function actualizar($id, $data) {
        try {
            // Validar que el ID existe
            if (empty($id) || !is_numeric($id)) {
                return ['success' => false, 'message' => 'ID de cliente inválido'];
            }

            // Verificar que el cliente existe
            $clienteExistente = $this->obtenerPorId($id);
            if (!$clienteExistente) {
                return ['success' => false, 'message' => 'Cliente no encontrado'];
            }

            // Validaciones básicas
            if (empty($data['codigo_cliente']) || empty($data['nombre'])) {
                return ['success' => false, 'message' => 'Código de cliente y nombre son requeridos'];
            }

            // Asignar valores
            $this->cliente->id_cliente = $id;
            $this->cliente->codigo_cliente = $data['codigo_cliente'];
            $this->cliente->nombre = $data['nombre'];
            $this->cliente->apellido_paterno = $data['apellido_paterno'] ?? ''; // CORREGIDO (sin ñ)
            $this->cliente->apellido_materno = $data['apellido_materno'] ?? ''; // CORREGIDO (sin ñ)
            $this->cliente->email = $data['email'] ?? '';
            $this->cliente->telefono = $data['telefono'] ?? '';
            $this->cliente->direccion = $data['direccion'] ?? '';
            $this->cliente->colonia = $data['colonia'] ?? '';
            $this->cliente->ciudad = $data['ciudad'] ?? '';
            $this->cliente->estado = $data['estado'] ?? '';
            $this->cliente->codigo_postal = $data['codigo_postal'] ?? '';

            $resultado = $this->cliente->actualizar();
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Cliente actualizado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Error al actualizar el cliente en la base de datos'];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function eliminar($id) {
        try {
            // Validar que el ID existe
            if (empty($id) || !is_numeric($id)) {
                return ['success' => false, 'message' => 'ID de cliente inválido'];
            }

            // Verificar que el cliente existe
            $clienteExistente = $this->obtenerPorId($id);
            if (!$clienteExistente) {
                return ['success' => false, 'message' => 'Cliente no encontrado'];
            }

            $this->cliente->id_cliente = $id;
            $resultado = $this->cliente->eliminar();
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Cliente eliminado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Error al eliminar el cliente'];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function obtenerPorId($id) {
        try {
            $query = "SELECT * FROM clientes WHERE id_cliente = ? AND activo = 1";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return null;
        }
    }

    // Método adicional para buscar clientes
    public function buscar($termino) {
        try {
            $query = "SELECT * FROM clientes 
                     WHERE (nombre LIKE ? OR apellido_paterno LIKE ? OR email LIKE ? OR codigo_cliente LIKE ?) 
                     AND activo = 1 
                     ORDER BY nombre ASC";
            $stmt = $this->db->prepare($query);
            $termino = "%$termino%";
            $stmt->execute([$termino, $termino, $termino, $termino]);
            
            $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return ['success' => true, 'data' => $clientes];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error en la búsqueda: ' . $e->getMessage()];
        }
    }
}
?>