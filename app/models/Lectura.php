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
    
    // CORREGIDO: Obtener lecturas para cierre con nueva estructura
    public function obtenerLecturasParaCierre($id_usuario) {
        try {
            $query = "
                SELECT 
                    lag.id_lectura_galones_apertura,
                    lag.id_maquina_combustible,
                    lag.lectura_galones as lectura_galones_apertura,
                    las.lectura_soles as lectura_soles_apertura,
                    mc.id_maquina_combustible,
                    m.id_maquina,
                    m.nombre_maquina,
                    mc.cara,
                    c.id_combustible,
                    c.nombre as combustible_nombre,
                    c.tipo_medida,
                    c.precio_actual
                FROM lecturas_apertura_galones lag
                JOIN lecturas_apertura_soles las ON lag.id_turno = las.id_turno 
                    AND lag.id_maquina_combustible = las.id_maquina_combustible
                JOIN maquina_combustibles mc ON lag.id_maquina_combustible = mc.id_maquina_combustible
                JOIN maquinas m ON mc.id_maquina = m.id_maquina
                JOIN combustibles c ON mc.id_combustible = c.id_combustible
                JOIN turnos t ON lag.id_turno = t.id_turno
                WHERE t.id_usuario = :id_usuario
                AND t.fecha = CURDATE()
                AND t.estado = 'abierto'
                AND m.estado = 1 
                AND c.estado = 1
                ORDER BY m.nombre_maquina, mc.cara, c.nombre
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_usuario", $id_usuario);
            $stmt->execute();
            
            $lecturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📊 LECTURAS PARA CIERRE: " . count($lecturas) . " registros encontrados para usuario ID " . $id_usuario);
            
            return $lecturas;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR LECTURAS CIERRE: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Verificar si tiene lecturas de apertura
    public function tieneLecturasApertura($id_turno) {
        try {
            $query = "SELECT COUNT(*) as count 
                     FROM lecturas_apertura_galones 
                     WHERE id_turno = :id_turno";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_turno", $id_turno);
            $stmt->execute();
            
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            $tiene_lecturas = $resultado['count'] > 0;
            
            error_log("🔍 VERIFICAR LECTURAS APERTURA: Turno ID " . $id_turno . " - " . ($tiene_lecturas ? "SÍ" : "NO"));
            
            return $tiene_lecturas;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR VERIFICAR LECTURAS APERTURA: " . $e->getMessage());
            return false;
        }
    }
    
    // CORREGIDO: Registrar lecturas de cierre
    public function registrarLecturasCierre($id_turno, $lecturas, $id_usuario) {
        try {
            $this->conn->beginTransaction();
            
            foreach ($lecturas as $lectura) {
                // Registrar lectura de cierre en galones
                $query_galones = "
                    INSERT INTO lecturas_cierre_galones 
                    (id_turno, id_maquina_combustible, lectura_galones, id_usuario_registro)
                    VALUES (:id_turno, :id_maquina_combustible, :lectura_galones, :id_usuario)
                ";
                
                $stmt_galones = $this->conn->prepare($query_galones);
                $stmt_galones->bindParam(":id_turno", $id_turno);
                $stmt_galones->bindParam(":id_maquina_combustible", $lectura['id_maquina_combustible']);
                $stmt_galones->bindParam(":lectura_galones", $lectura['lectura_galones']);
                $stmt_galones->bindParam(":id_usuario", $id_usuario);
                
                if (!$stmt_galones->execute()) {
                    throw new Exception("Error al registrar lectura de cierre de galones");
                }
                
                // Registrar lectura de cierre en soles
                $query_soles = "
                    INSERT INTO lecturas_cierre_soles 
                    (id_turno, id_maquina_combustible, lectura_soles, id_usuario_registro)
                    VALUES (:id_turno, :id_maquina_combustible, :lectura_soles, :id_usuario)
                ";
                
                $stmt_soles = $this->conn->prepare($query_soles);
                $stmt_soles->bindParam(":id_turno", $id_turno);
                $stmt_soles->bindParam(":id_maquina_combustible", $lectura['id_maquina_combustible']);
                $stmt_soles->bindParam(":lectura_soles", $lectura['lectura_soles']);
                $stmt_soles->bindParam(":id_usuario", $id_usuario);
                
                if (!$stmt_soles->execute()) {
                    throw new Exception("Error al registrar lectura de cierre de soles");
                }
            }
            
            $this->conn->commit();
            error_log("✅ LECTURAS CIERRE REGISTRADAS: " . count($lecturas) . " lecturas para turno ID " . $id_turno);
            return true;
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("❌ ERROR REGISTRAR LECTURAS CIERRE: " . $e->getMessage());
            return false;
        }
    }
    
    // CORREGIDO: Obtener lecturas completas de un turno (apertura + cierre)
    public function obtenerLecturasCompletas($id_turno) {
        try {
            $query = "
                SELECT 
                    mc.id_maquina_combustible,
                    m.nombre_maquina,
                    mc.cara,
                    c.nombre as combustible_nombre,
                    c.tipo_medida,
                    lag.lectura_galones as apertura_galones,
                    lcg.lectura_galones as cierre_galones,
                    (lcg.lectura_galones - lag.lectura_galones) as consumo_galones,
                    las.lectura_soles as apertura_soles,
                    lcs.lectura_soles as cierre_soles,
                    (lcs.lectura_soles - las.lectura_soles) as consumo_soles,
                    c.precio_actual,
                    ((lcg.lectura_galones - lag.lectura_galones) * c.precio_actual) as soles_convertidos
                FROM maquina_combustibles mc
                JOIN maquinas m ON mc.id_maquina = m.id_maquina
                JOIN combustibles c ON mc.id_combustible = c.id_combustible
                LEFT JOIN lecturas_apertura_galones lag ON 
                    lag.id_turno = :id_turno AND 
                    lag.id_maquina_combustible = mc.id_maquina_combustible
                LEFT JOIN lecturas_cierre_galones lcg ON 
                    lcg.id_turno = :id_turno AND 
                    lcg.id_maquina_combustible = mc.id_maquina_combustible
                LEFT JOIN lecturas_apertura_soles las ON 
                    las.id_turno = :id_turno AND 
                    las.id_maquina_combustible = mc.id_maquina_combustible
                LEFT JOIN lecturas_cierre_soles lcs ON 
                    lcs.id_turno = :id_turno AND 
                    lcs.id_maquina_combustible = mc.id_maquina_combustible
                WHERE lag.id_lectura_galones_apertura IS NOT NULL
                AND lcg.id_lectura_galones_cierre IS NOT NULL
                ORDER BY m.nombre_maquina, mc.cara, c.nombre
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_turno", $id_turno);
            $stmt->execute();
            
            $lecturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📊 LECTURAS COMPLETAS: " . count($lecturas) . " registros para turno ID " . $id_turno);
            
            return $lecturas;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR LECTURAS COMPLETAS: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Obtener diferencia de lecturas para cálculo
    public function obtenerDiferenciasLecturas($id_turno) {
        try {
            $query = "
                SELECT 
                    lag.id_maquina_combustible,
                    (lcg.lectura_galones - lag.lectura_galones) as diferencia_galones,
                    (lcs.lectura_soles - las.lectura_soles) as diferencia_soles,
                    mc.id_maquina,
                    mc.id_combustible
                FROM lecturas_apertura_galones lag
                JOIN lecturas_cierre_galones lcg ON 
                    lag.id_turno = lcg.id_turno AND 
                    lag.id_maquina_combustible = lcg.id_maquina_combustible
                JOIN lecturas_apertura_soles las ON 
                    lag.id_turno = las.id_turno AND 
                    lag.id_maquina_combustible = las.id_maquina_combustible
                JOIN lecturas_cierre_soles lcs ON 
                    lag.id_turno = lcs.id_turno AND 
                    lag.id_maquina_combustible = lcs.id_maquina_combustible
                JOIN maquina_combustibles mc ON lag.id_maquina_combustible = mc.id_maquina_combustible
                WHERE lag.id_turno = :id_turno
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_turno", $id_turno);
            $stmt->execute();
            
            $diferencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📈 DIFERENCIAS LECTURAS: " . count($diferencias) . " registros para turno ID " . $id_turno);
            
            return $diferencias;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR DIFERENCIAS LECTURAS: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Validar lecturas de cierre
    public function validarLecturasCierre($id_turno, $lecturas_cierre) {
        try {
            // Obtener lecturas de apertura
            $query_apertura = "
                SELECT 
                    lag.id_maquina_combustible,
                    lag.lectura_galones as apertura_galones,
                    las.lectura_soles as apertura_soles
                FROM lecturas_apertura_galones lag
                JOIN lecturas_apertura_soles las ON 
                    lag.id_turno = las.id_turno AND 
                    lag.id_maquina_combustible = las.id_maquina_combustible
                WHERE lag.id_turno = :id_turno
            ";
            
            $stmt_apertura = $this->conn->prepare($query_apertura);
            $stmt_apertura->bindParam(":id_turno", $id_turno);
            $stmt_apertura->execute();
            $lecturas_apertura = $stmt_apertura->fetchAll(PDO::FETCH_ASSOC);
            
            $errores = [];
            
            // Validar que las lecturas de cierre sean mayores o iguales a las de apertura
            foreach ($lecturas_apertura as $apertura) {
                $id_maquina_combustible = $apertura['id_maquina_combustible'];
                
                // Buscar la lectura de cierre correspondiente
                $cierre = array_filter($lecturas_cierre, function($lectura) use ($id_maquina_combustible) {
                    return $lectura['id_maquina_combustible'] == $id_maquina_combustible;
                });
                
                if (empty($cierre)) {
                    $errores[] = "Falta lectura de cierre para máquina-combustible ID: " . $id_maquina_combustible;
                    continue;
                }
                
                $cierre = array_shift($cierre);
                
                // Validar galones
                if ($cierre['lectura_galones'] < $apertura['apertura_galones']) {
                    $errores[] = "Lectura de galones de cierre menor que apertura para ID: " . $id_maquina_combustible;
                }
                
                // Validar soles
                if ($cierre['lectura_soles'] < $apertura['apertura_soles']) {
                    $errores[] = "Lectura de soles de cierre menor que apertura para ID: " . $id_maquina_combustible;
                }
            }
            
            if (!empty($errores)) {
                error_log("❌ VALIDACIÓN LECTURAS CIERRE: " . implode("; ", $errores));
                return ['valido' => false, 'errores' => $errores];
            }
            
            error_log("✅ LECTURAS CIERRE VALIDADAS: Todas las lecturas son válidas para turno ID " . $id_turno);
            return ['valido' => true, 'errores' => []];
            
        } catch (PDOException $e) {
            error_log("❌ ERROR VALIDAR LECTURAS CIERRE: " . $e->getMessage());
            return ['valido' => false, 'errores' => ['Error al validar lecturas: ' . $e->getMessage()]];
        }
    }
    
    // NUEVO: Obtener estadísticas de lecturas por período
    public function obtenerEstadisticasLecturas($fecha_inicio, $fecha_fin) {
        try {
            $query = "
                SELECT 
                    t.fecha,
                    COUNT(DISTINCT t.id_turno) as total_turnos,
                    COUNT(lag.id_lectura_galones_apertura) as total_lecturas_apertura,
                    COUNT(lcg.id_lectura_galones_cierre) as total_lecturas_cierre,
                    AVG(lcg.lectura_galones - lag.lectura_galones) as promedio_consumo_galones,
                    AVG(lcs.lectura_soles - las.lectura_soles) as promedio_consumo_soles
                FROM turnos t
                LEFT JOIN lecturas_apertura_galones lag ON t.id_turno = lag.id_turno
                LEFT JOIN lecturas_cierre_galones lcg ON t.id_turno = lcg.id_turno
                LEFT JOIN lecturas_apertura_soles las ON t.id_turno = las.id_turno
                LEFT JOIN lecturas_cierre_soles lcs ON t.id_turno = lcs.id_turno
                WHERE t.fecha BETWEEN :fecha_inicio AND :fecha_fin
                AND t.estado = 'cerrado'
                GROUP BY t.fecha
                ORDER BY t.fecha DESC
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt->bindParam(":fecha_fin", $fecha_fin);
            $stmt->execute();
            
            $estadisticas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📈 ESTADÍSTICAS LECTURAS: " . count($estadisticas) . " días entre " . $fecha_inicio . " y " . $fecha_fin);
            
            return $estadisticas;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR ESTADÍSTICAS LECTURAS: " . $e->getMessage());
            return [];
        }
    }
}
?>