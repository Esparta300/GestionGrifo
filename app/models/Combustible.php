<?php
class Combustible {
    private $conn;
    private $table_name = "combustibles";
    
    public $id_combustible;
    public $combus_nombre;
    public $octanaje;
    public $tipo;
    public $id_precio;
    public $precio_actual;
    
    public function __construct($db) {
        $this->conn = $db;
        error_log("🔧 MODELO COMBUSTIBLE: Instancia creada");
    }
    
    // Diagnosticador: Crear combustible
    public function crear() {
        try {
            $query = "INSERT INTO " . $this->table_name . " 
                     (combus_nombre, octanaje, tipo, id_precio) 
                     VALUES (:combus_nombre, :octanaje, :tipo, :id_precio)";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":combus_nombre", $this->combus_nombre);
            $stmt->bindParam(":octanaje", $this->octanaje);
            $stmt->bindParam(":tipo", $this->tipo);
            $stmt->bindParam(":id_precio", $this->id_precio);
            
            if ($stmt->execute()) {
                $this->id_combustible = $this->conn->lastInsertId();
                error_log("✅ COMBUSTIBLE CREADO: ID " . $this->id_combustible . " - " . $this->combus_nombre);
                return true;
            }
            
            error_log("❌ ERROR CREAR COMBUSTIBLE: No se pudo ejecutar la consulta");
            return false;
            
        } catch (PDOException $e) {
            error_log("❌ EXCEPCIÓN CREAR COMBUSTIBLE: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Leer todos los combustibles
    public function leer() {
        try {
            $query = "SELECT c.*, p.precio as precio_actual 
                     FROM " . $this->table_name . " c 
                     LEFT JOIN precio_combustible p ON c.id_precio = p.id_precio 
                     ORDER BY c.id_combustible";
            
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
    
    // Diagnosticador: Obtener combustible por ID
    public function obtenerPorId($id) {
        try {
            $query = "SELECT c.*, p.precio as precio_actual 
                     FROM " . $this->table_name . " c 
                     LEFT JOIN precio_combustible p ON c.id_precio = p.id_precio 
                     WHERE c.id_combustible = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id);
            $stmt->execute();
            
            $combustible = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($combustible) {
                error_log("🔍 COMBUSTIBLE ENCONTRADO: ID " . $id . " - " . $combustible['combus_nombre']);
            } else {
                error_log("⚠️ COMBUSTIBLE NO ENCONTRADO: ID " . $id);
            }
            
            return $combustible;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR OBTENER COMBUSTIBLE: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Actualizar combustible
    public function actualizar() {
        try {
            $query = "UPDATE " . $this->table_name . " 
                     SET combus_nombre = :combus_nombre, 
                         octanaje = :octanaje, 
                         tipo = :tipo, 
                         id_precio = :id_precio 
                     WHERE id_combustible = :id_combustible";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(":combus_nombre", $this->combus_nombre);
            $stmt->bindParam(":octanaje", $this->octanaje);
            $stmt->bindParam(":tipo", $this->tipo);
            $stmt->bindParam(":id_precio", $this->id_precio);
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
    
    // Diagnosticador: Eliminar combustible
    public function eliminar() {
        try {
            $query = "DELETE FROM " . $this->table_name . " WHERE id_combustible = :id_combustible";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_combustible", $this->id_combustible);
            
            if ($stmt->execute()) {
                error_log("✅ COMBUSTIBLE ELIMINADO: ID " . $this->id_combustible);
                return true;
            }
            
            error_log("❌ ERROR ELIMINAR COMBUSTIBLE: ID " . $this->id_combustible);
            return false;
            
        } catch (PDOException $e) {
            error_log("❌ EXCEPCIÓN ELIMINAR COMBUSTIBLE: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Obtener precios históricos
    public function obtenerHistorialPrecios($id_combustible) {
        try {
            $query = "SELECT * FROM precio_combustible 
                     WHERE id_precio IN (SELECT id_precio FROM combustibles WHERE id_combustible = :id)
                     ORDER BY fecha_cambio DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id_combustible);
            $stmt->execute();
            
            $precios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📊 HISTORIAL PRECIOS: " . count($precios) . " registros para combustible ID " . $id_combustible);
            
            return $precios;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR HISTORIAL PRECIOS: " . $e->getMessage());
            return [];
        }
    }
}
?>