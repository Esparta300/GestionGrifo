<?php
class Turno {
    private $conn;
    private $table_name = "turnos";
    
    public function __construct($db) {
        $this->conn = $db;
        error_log("🔧 MODELO TURNO: Instancia creada");
    }
    
    // Diagnosticador: Abrir turno
    public function abrirTurno($datos_turno) {
        try {
            $this->conn->beginTransaction();
            
            // 1. Crear el turno
            $query_turno = "INSERT INTO turnos 
                           (id_usuario, turno, fecha, estado, observaciones) 
                           VALUES (:id_usuario, :turno, :fecha, 'abierto', :observaciones)";
            
            $stmt_turno = $this->conn->prepare($query_turno);
            $stmt_turno->bindParam(":id_usuario", $datos_turno['id_usuario']);
            $stmt_turno->bindParam(":turno", $datos_turno['turno']);
            $stmt_turno->bindParam(":fecha", $datos_turno['fecha']);
            $stmt_turno->bindParam(":observaciones", $datos_turno['observaciones']);
            
            if (!$stmt_turno->execute()) {
                throw new Exception("Error al crear el turno");
            }
            
            $id_turno = $this->conn->lastInsertId();
            
            // 2. Registrar lecturas de apertura
            foreach ($datos_turno['lecturas'] as $lectura) {
                // Obtener id_maquina_combustible
                $id_maquina_combustible = $this->obtenerMaquinaCombustible(
                    $lectura['id_maquina'], 
                    $lectura['cara'], 
                    $lectura['id_combustible']
                );
                
                if (!$id_maquina_combustible) {
                    throw new Exception("No se encontró la combinación máquina-cara-combustible");
                }
                
                // Insertar lectura galones
                $query_galones = "INSERT INTO lecturas_apertura_galones 
                                 (id_turno, id_maquina_combustible, lectura_galones, id_usuario_registro)
                                 VALUES (:id_turno, :id_maquina_combustible, :lectura_galones, :id_usuario)";
                
                $stmt_galones = $this->conn->prepare($query_galones);
                $stmt_galones->bindParam(":id_turno", $id_turno);
                $stmt_galones->bindParam(":id_maquina_combustible", $id_maquina_combustible);
                $stmt_galones->bindParam(":lectura_galones", $lectura['lectura_galones']);
                $stmt_galones->bindParam(":id_usuario", $datos_turno['id_usuario']);
                
                if (!$stmt_galones->execute()) {
                    throw new Exception("Error al registrar lectura de galones");
                }
                
                // Insertar lectura soles
                $query_soles = "INSERT INTO lecturas_apertura_soles 
                               (id_turno, id_maquina_combustible, lectura_soles, id_usuario_registro)
                               VALUES (:id_turno, :id_maquina_combustible, :lectura_soles, :id_usuario)";
                
                $stmt_soles = $this->conn->prepare($query_soles);
                $stmt_soles->bindParam(":id_turno", $id_turno);
                $stmt_soles->bindParam(":id_maquina_combustible", $id_maquina_combustible);
                $stmt_soles->bindParam(":lectura_soles", $lectura['lectura_soles']);
                $stmt_soles->bindParam(":id_usuario", $datos_turno['id_usuario']);
                
                if (!$stmt_soles->execute()) {
                    throw new Exception("Error al registrar lectura de soles");
                }
            }
            
            $this->conn->commit();
            error_log("✅ TURNO ABIERTO: ID " . $id_turno . " - Usuario ID " . $datos_turno['id_usuario']);
            return $id_turno;
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("❌ ERROR ABRIR TURNO: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Cerrar turno
    public function cerrarTurno($datos_cierre) {
        try {
            $this->conn->beginTransaction();
            
            // 1. Obtener el turno abierto
            $turno_abierto = $this->obtenerTurnoAbierto($datos_cierre['id_usuario']);
            if (!$turno_abierto) {
                throw new Exception("No hay turno abierto para cerrar");
            }
            
            $id_turno = $turno_abierto['id_turno'];
            
            // 2. Registrar lecturas de cierre
            foreach ($datos_cierre['lecturas'] as $lectura) {
                // Insertar lectura galones cierre
                $query_galones = "INSERT INTO lecturas_cierre_galones 
                                 (id_turno, id_maquina_combustible, lectura_galones, id_usuario_registro)
                                 VALUES (:id_turno, :id_maquina_combustible, :lectura_galones, :id_usuario)";
                
                $stmt_galones = $this->conn->prepare($query_galones);
                $stmt_galones->bindParam(":id_turno", $id_turno);
                $stmt_galones->bindParam(":id_maquina_combustible", $lectura['id_maquina_combustible']);
                $stmt_galones->bindParam(":lectura_galones", $lectura['lectura_galones']);
                $stmt_galones->bindParam(":id_usuario", $datos_cierre['id_usuario']);
                
                if (!$stmt_galones->execute()) {
                    throw new Exception("Error al registrar lectura final de galones");
                }
                
                // Insertar lectura soles cierre
                $query_soles = "INSERT INTO lecturas_cierre_soles 
                               (id_turno, id_maquina_combustible, lectura_soles, id_usuario_registro)
                               VALUES (:id_turno, :id_maquina_combustible, :lectura_soles, :id_usuario)";
                
                $stmt_soles = $this->conn->prepare($query_soles);
                $stmt_soles->bindParam(":id_turno", $id_turno);
                $stmt_soles->bindParam(":id_maquina_combustible", $lectura['id_maquina_combustible']);
                $stmt_soles->bindParam(":lectura_soles", $lectura['lectura_soles']);
                $stmt_soles->bindParam(":id_usuario", $datos_cierre['id_usuario']);
                
                if (!$stmt_soles->execute()) {
                    throw new Exception("Error al registrar lectura final de soles");
                }
            }
            
            // 3. Registrar caja
            $query_caja = "INSERT INTO caja_turno 
                          (id_turno, efectivo, yape, id_usuario_registro)
                          VALUES (:id_turno, :efectivo, :yape, :id_usuario)";
            
            $stmt_caja = $this->conn->prepare($query_caja);
            $stmt_caja->bindParam(":id_turno", $id_turno);
            $stmt_caja->bindParam(":efectivo", $datos_cierre['efectivo']);
            $stmt_caja->bindParam(":yape", $datos_cierre['yape']);
            $stmt_caja->bindParam(":id_usuario", $datos_cierre['id_usuario']);
            
            if (!$stmt_caja->execute()) {
                throw new Exception("Error al registrar caja");
            }
            
            // 4. Actualizar estado del turno
            $query_update = "UPDATE turnos SET estado = 'cerrado', fecha_cierre = NOW() 
                            WHERE id_turno = :id_turno";
            
            $stmt_update = $this->conn->prepare($query_update);
            $stmt_update->bindParam(":id_turno", $id_turno);
            
            if (!$stmt_update->execute()) {
                throw new Exception("Error al cerrar el turno");
            }
            
            // 5. Ejecutar procedimiento de cálculos
            $this->ejecutarCalculosTurno($id_turno, $datos_cierre['id_usuario']);
            
            $this->conn->commit();
            error_log("✅ TURNO CERRADO: ID " . $id_turno . " - Usuario ID " . $datos_cierre['id_usuario']);
            return $id_turno;
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("❌ ERROR CERRAR TURNO: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Verificar turno abierto
    public function tieneTurnoAbierto($id_usuario) {
        try {
            $query = "SELECT COUNT(*) as count 
                     FROM turnos 
                     WHERE id_usuario = :id_usuario 
                     AND fecha = CURDATE() 
                     AND estado = 'abierto'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_usuario", $id_usuario);
            $stmt->execute();
            
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            $tiene_turno = $resultado['count'] > 0;
            
            error_log("🔍 VERIFICAR TURNO ABIERTO: Usuario ID " . $id_usuario . " - " . ($tiene_turno ? "SÍ" : "NO"));
            
            return $tiene_turno;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR VERIFICAR TURNO: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Obtener turno abierto
    public function obtenerTurnoAbierto($id_usuario) {
        try {
            $query = "SELECT * FROM turnos 
                     WHERE id_usuario = :id_usuario 
                     AND fecha = CURDATE() 
                     AND estado = 'abierto' 
                     LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_usuario", $id_usuario);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("❌ ERROR OBTENER TURNO ABIERTO: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Obtener id_maquina_combustible
    private function obtenerMaquinaCombustible($id_maquina, $cara, $id_combustible) {
        try {
            $query = "SELECT id_maquina_combustible FROM maquina_combustibles 
                     WHERE id_maquina = :id_maquina 
                     AND cara = :cara 
                     AND id_combustible = :id_combustible 
                     LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_maquina", $id_maquina);
            $stmt->bindParam(":cara", $cara);
            $stmt->bindParam(":id_combustible", $id_combustible);
            $stmt->execute();
            
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            return $resultado ? $resultado['id_maquina_combustible'] : false;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR OBTENER MAQUINA COMBUSTIBLE: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Ejecutar cálculos del turno
    private function ejecutarCalculosTurno($id_turno, $id_usuario) {
        try {
            $query = "CALL CalcularTotalesTurno(:id_turno, :id_usuario)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_turno", $id_turno);
            $stmt->bindParam(":id_usuario", $id_usuario);
            $stmt->execute();
            
            error_log("📊 CÁLCULOS EJECUTADOS: Turno ID " . $id_turno);
            return true;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR EJECUTAR CÁLCULOS: " . $e->getMessage());
            throw new Exception("Error en cálculos automáticos");
        }
    }
}
?>