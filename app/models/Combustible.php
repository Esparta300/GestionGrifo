<?php
class Combustible {
    private $conn;
    private $table_name = "combustibles";
    
    public $id_combustible;
    public $nombre;
    public $octanaje;
    public $tipo_medida;
    public $precio_actual;
    public $estado;
    
    public function __construct($db) {
        $this->conn = $db;
        error_log("🔧 MODELO COMBUSTIBLE: Instancia creada");
    }
    
    // CORREGIDO: Crear combustible con nueva estructura
    public function crear() {
        try {
            $query = "INSERT INTO " . $this->table_name . " 
                     (nombre, octanaje, tipo_medida, precio_actual, estado) 
                     VALUES (:nombre, :octanaje, :tipo_medida, :precio_actual, :estado)";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":nombre", $this->nombre);
            $stmt->bindParam(":octanaje", $this->octanaje);
            $stmt->bindParam(":tipo_medida", $this->tipo_medida);
            $stmt->bindParam(":precio_actual", $this->precio_actual);
            $estado = $this->estado ?? true;
            $stmt->bindParam(":estado", $estado, PDO::PARAM_BOOL);
            
            if ($stmt->execute()) {
                $this->id_combustible = $this->conn->lastInsertId();
                
                // Registrar en historial de precios
                $this->registrarHistorialPrecio($this->id_combustible, $this->precio_actual);
                
                error_log("✅ COMBUSTIBLE CREADO: ID " . $this->id_combustible . " - " . $this->nombre);
                return true;
            }
            
            error_log("❌ ERROR CREAR COMBUSTIBLE: No se pudo ejecutar la consulta");
            return false;
            
        } catch (PDOException $e) {
            error_log("❌ EXCEPCIÓN CREAR COMBUSTIBLE: " . $e->getMessage());
            return false;
        }
    }
    
    // CORREGIDO: Leer todos los combustibles con nueva estructura
    public function leer() {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                     WHERE estado = 1 
                     ORDER BY nombre";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📖 COMBUSTIBLES LEÍDOS: " . count($resultado) . " combustibles encontrados");
            
            return $resultado;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR LEER COMBUSTIBLES: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Leer todos los combustibles (incluyendo inactivos)
    public function leerTodos() {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                     ORDER BY estado DESC, nombre";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📖 TODOS LOS COMBUSTIBLES LEÍDOS: " . count($resultado) . " combustibles encontrados");
            
            return $resultado;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR LEER TODOS COMBUSTIBLES: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Obtener combustible por ID con nueva estructura
    public function obtenerPorId($id) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                     WHERE id_combustible = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id);
            $stmt->execute();
            
            $combustible = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($combustible) {
                error_log("🔍 COMBUSTIBLE ENCONTRADO: ID " . $id . " - " . $combustible['nombre']);
            } else {
                error_log("⚠️ COMBUSTIBLE NO ENCONTRADO: ID " . $id);
            }
            
            return $combustible;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR OBTENER COMBUSTIBLE: " . $e->getMessage());
            return false;
        }
    }
    
    // CORREGIDO: Actualizar combustible con nueva estructura
    public function actualizar() {
        try {
            $query = "UPDATE " . $this->table_name . " 
                     SET nombre = :nombre, 
                         octanaje = :octanaje, 
                         tipo_medida = :tipo_medida,
                         estado = :estado
                     WHERE id_combustible = :id_combustible";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":nombre", $this->nombre);
            $stmt->bindParam(":octanaje", $this->octanaje);
            $stmt->bindParam(":tipo_medida", $this->tipo_medida);
            $stmt->bindParam(":estado", $this->estado, PDO::PARAM_BOOL);
            $stmt->bindParam(":id_combustible", $this->id_combustible);
            
            if ($stmt->execute()) {
                error_log("✅ COMBUSTIBLE ACTUALIZADO: ID " . $this->id_combustible);
                return true;
            }
            
            error_log("❌ ERROR ACTUALIZAR COMBUSTIBLE: ID " . $this->id_combustible);
            return false;
            
        } catch (PDOException $e) {
            error_log("❌ EXCEPCIÓN ACTUALIZAR COMBUSTIBLE: " . $e->getMessage());
            return false;
        }
    }
    
    // CORREGIDO: Actualizar precio de combustible
    public function actualizarPrecio($nuevo_precio, $id_usuario_cambio) {
        try {
            $query = "UPDATE " . $this->table_name . " 
                     SET precio_actual = :precio_actual 
                     WHERE id_combustible = :id_combustible";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":precio_actual", $nuevo_precio);
            $stmt->bindParam(":id_combustible", $this->id_combustible);
            
            if ($stmt->execute()) {
                // Registrar en historial de precios
                $this->registrarHistorialPrecio($this->id_combustible, $nuevo_precio, $id_usuario_cambio);
                
                error_log("💰 PRECIO COMBUSTIBLE ACTUALIZADO: ID " . $this->id_combustible . " - Precio: " . $nuevo_precio);
                return true;
            }
            
            error_log("❌ ERROR ACTUALIZAR PRECIO COMBUSTIBLE: ID " . $this->id_combustible);
            return false;
            
        } catch (PDOException $e) {
            error_log("❌ EXCEPCIÓN ACTUALIZAR PRECIO COMBUSTIBLE: " . $e->getMessage());
            return false;
        }
    }
    
    // CORREGIDO: Eliminar combustible (cambiar estado)
    public function eliminar() {
        try {
            $query = "UPDATE " . $this->table_name . " 
                     SET estado = 0 
                     WHERE id_combustible = :id_combustible";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_combustible", $this->id_combustible);
            
            if ($stmt->execute()) {
                error_log("✅ COMBUSTIBLE ELIMINADO (INACTIVO): ID " . $this->id_combustible);
                return true;
            }
            
            error_log("❌ ERROR ELIMINAR COMBUSTIBLE: ID " . $this->id_combustible);
            return false;
            
        } catch (PDOException $e) {
            error_log("❌ EXCEPCIÓN ELIMINAR COMBUSTIBLE: " . $e->getMessage());
            return false;
        }
    }
    
    // CORREGIDO: Obtener precios históricos con nueva estructura
    public function obtenerHistorialPrecios($id_combustible) {
        try {
            $query = "SELECT hp.*, u.nombre_user, u.apellido 
                     FROM historial_precios hp
                     JOIN usuarios u ON hp.id_usuario_cambio = u.id_usuario
                     WHERE hp.id_combustible = :id_combustible
                     ORDER BY hp.fecha_cambio DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_combustible", $id_combustible);
            $stmt->execute();
            
            $precios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📊 HISTORIAL PRECIOS: " . count($precios) . " registros para combustible ID " . $id_combustible);
            
            return $precios;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR HISTORIAL PRECIOS: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Registrar en historial de precios
    private function registrarHistorialPrecio($id_combustible, $precio, $id_usuario_cambio = null) {
        try {
            $query = "INSERT INTO historial_precios 
                     (id_combustible, precio, id_usuario_cambio) 
                     VALUES (:id_combustible, :precio, :id_usuario_cambio)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_combustible", $id_combustible);
            $stmt->bindParam(":precio", $precio);
            
            // Si no se proporciona usuario, usar un valor por defecto (admin del sistema)
            if ($id_usuario_cambio === null) {
                $id_usuario_cambio = 1; // Asumiendo que el usuario ID 1 es el administrador del sistema
            }
            $stmt->bindParam(":id_usuario_cambio", $id_usuario_cambio);
            
            if ($stmt->execute()) {
                error_log("📝 HISTORIAL PRECIO REGISTRADO: Combustible ID " . $id_combustible . " - Precio: " . $precio);
                return true;
            }
            
            error_log("❌ ERROR REGISTRAR HISTORIAL PRECIO");
            return false;
            
        } catch (PDOException $e) {
            error_log("❌ EXCEPCIÓN REGISTRAR HISTORIAL PRECIO: " . $e->getMessage());
            return false;
        }
    }
    
    // NUEVO: Obtener combustibles activos para selección
    public function obtenerCombustiblesActivos() {
        try {
            $query = "SELECT id_combustible, nombre, precio_actual, tipo_medida 
                     FROM " . $this->table_name . " 
                     WHERE estado = 1 
                     ORDER BY nombre";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $combustibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("⛽ COMBUSTIBLES ACTIVOS: " . count($combustibles) . " combustibles disponibles");
            
            return $combustibles;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR COMBUSTIBLES ACTIVOS: " . $e->getMessage());
            return [];
        }
    }
    
    // NUEVO: Buscar combustible por nombre
    public function buscarPorNombre($nombre) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                     WHERE nombre LIKE :nombre 
                     AND estado = 1 
                     LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $nombre_param = "%" . $nombre . "%";
            $stmt->bindParam(":nombre", $nombre_param);
            $stmt->execute();
            
            $combustible = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($combustible) {
                error_log("🔍 COMBUSTIBLE ENCONTRADO POR NOMBRE: " . $nombre);
            } else {
                error_log("⚠️ COMBUSTIBLE NO ENCONTRADO POR NOMBRE: " . $nombre);
            }
            
            return $combustible;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR BUSCAR COMBUSTIBLE POR NOMBRE: " . $e->getMessage());
            return false;
        }
    }
    
    // NUEVO: Obtener estadísticas de combustibles
    public function obtenerEstadisticas() {
        try {
            $query = "
                SELECT 
                    COUNT(*) as total_combustibles,
                    COUNT(CASE WHEN estado = 1 THEN 1 END) as activos,
                    COUNT(CASE WHEN estado = 0 THEN 1 END) as inactivos,
                    AVG(precio_actual) as precio_promedio,
                    MIN(precio_actual) as precio_minimo,
                    MAX(precio_actual) as precio_maximo
                FROM " . $this->table_name;
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $estadisticas = $stmt->fetch(PDO::FETCH_ASSOC);
            error_log("📈 ESTADÍSTICAS COMBUSTIBLES: " . $estadisticas['total_combustibles'] . " combustibles totales");
            
            return $estadisticas;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR ESTADÍSTICAS COMBUSTIBLES: " . $e->getMessage());
            return [];
        }
    }
    
    // NUEVO: Verificar si el combustible puede ser eliminado (sin relaciones)
    public function puedeEliminar($id_combustible) {
        try {
            // Verificar si está en uso en maquina_combustibles
            $query_maquinas = "SELECT COUNT(*) as count FROM maquina_combustibles WHERE id_combustible = :id_combustible";
            $stmt_maquinas = $this->conn->prepare($query_maquinas);
            $stmt_maquinas->bindParam(":id_combustible", $id_combustible);
            $stmt_maquinas->execute();
            $maquinas = $stmt_maquinas->fetch(PDO::FETCH_ASSOC);
            
            // Verificar si está en uso en totales_combustible
            $query_totales = "SELECT COUNT(*) as count FROM totales_combustible WHERE id_combustible = :id_combustible";
            $stmt_totales = $this->conn->prepare($query_totales);
            $stmt_totales->bindParam(":id_combustible", $id_combustible);
            $stmt_totales->execute();
            $totales = $stmt_totales->fetch(PDO::FETCH_ASSOC);
            
            $puede_eliminar = ($maquinas['count'] == 0 && $totales['count'] == 0);
            
            error_log("🔍 VERIFICAR ELIMINACIÓN COMBUSTIBLE: ID " . $id_combustible . " - " . ($puede_eliminar ? "SÍ" : "NO"));
            
            return [
                'puede_eliminar' => $puede_eliminar,
                'en_maquinas' => $maquinas['count'] > 0,
                'en_totales' => $totales['count'] > 0
            ];
            
        } catch (PDOException $e) {
            error_log("❌ ERROR VERIFICAR ELIMINACIÓN COMBUSTIBLE: " . $e->getMessage());
            return ['puede_eliminar' => false, 'en_maquinas' => false, 'en_totales' => false];
        }
    }
}
?>