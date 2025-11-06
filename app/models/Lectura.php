<?php
class Lectura {
    private $conn;
    private $table_apertura_galones = "lecturas_apertura_galones";
    private $table_cierre_galones = "lecturas_cierre_galones";
    private $table_apertura_soles = "lecturas_apertura_soles";
    private $table_cierre_soles = "lecturas_cierre_soles";
    
    public function __construct($db) {
        $this->conn = $db;
        error_log("🔧 MODELO LECTURA: Instancia creada");
    }
    
    // Diagnosticador: Obtener lecturas para cierre
    public function obtenerLecturasParaCierre($id_usuario) {
        try {
            $query = "
                SELECT 
                    mc.id_maquina_combustible,
                    m.nombre_maquina,
                    mc.cara,
                    c.id_combustible,
                    c.nombre as combustible_nombre,
                    c.tipo_medida as unidad,
                    lag.lectura_galones as lectura_apertura_galones,
                    las.lectura_soles as lectura_apertura_soles
                FROM maquina_combustibles mc
                JOIN maquinas m ON mc.id_maquina = m.id_maquina
                JOIN combustibles c ON mc.id_combustible = c.id_combustible
                JOIN turnos t ON t.id_usuario = :id_usuario AND t.estado = 'abierto'
                LEFT JOIN lecturas_apertura_galones lag ON 
                    lag.id_turno = t.id_turno AND 
                    lag.id_maquina_combustible = mc.id_maquina_combustible
                LEFT JOIN lecturas_apertura_soles las ON 
                    las.id_turno = t.id_turno AND 
                    las.id_maquina_combustible = mc.id_maquina_combustible
                WHERE m.estado = 1 AND c.estado = 1
                AND lag.id_lectura_galones_apertura IS NOT NULL
                ORDER BY m.nombre_maquina, mc.cara, c.nombre
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_usuario", $id_usuario);
            $stmt->execute();
            
            $lecturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📊 LECTURAS PARA CIERRE: " . count($lecturas) . " registros encontrados");
            
            return $lecturas;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR LECTURAS CIERRE: " . $e->getMessage());
            return [];
        }
    }
    
    // Diagnosticador: Verificar si tiene lecturas de apertura
    public function tieneLecturasApertura($id_turno) {
        try {
            $query = "SELECT COUNT(*) as count 
                     FROM lecturas_apertura_galones 
                     WHERE id_turno = :id_turno";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_turno", $id_turno);
            $stmt->execute();
            
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            return $resultado['count'] > 0;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR VERIFICAR LECTURAS APERTURA: " . $e->getMessage());
            return false;
        }
    }
}
?>