<?php
class Turno {
    private $conn;
    private $table_name = "turnos";
    
    public function __construct($db) {
        $this->conn = $db;
        error_log("🔧 MODELO TURNO: Instancia creada");
    }
    
    // CORREGIDO: Abrir turno con nueva estructura
    public function abrirTurno($datos_turno) {
        try {
            $this->conn->beginTransaction();
            
            // 1. Verificar si ya tiene turno abierto hoy
            if ($this->tieneTurnoAbierto($datos_turno['id_usuario'])) {
                throw new Exception("Ya tienes un turno abierto hoy");
            }
            
            // 2. Crear el turno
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
            
            // 3. Registrar lecturas de apertura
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
                
                // Insertar lectura galones apertura
                $query_galones = "INSERT INTO lecturas_apertura_galones 
                                 (id_turno, id_maquina_combustible, lectura_galones, id_usuario_registro)
                                 VALUES (:id_turno, :id_maquina_combustible, :lectura_galones, :id_usuario)";
                
                $stmt_galones = $this->conn->prepare($query_galones);
                $stmt_galones->bindParam(":id_turno", $id_turno);
                $stmt_galones->bindParam(":id_maquina_combustible", $id_maquina_combustible);
                $stmt_galones->bindParam(":lectura_galones", $lectura['lectura_galones']);
                $stmt_galones->bindParam(":id_usuario", $datos_turno['id_usuario']);
                
                if (!$stmt_galones->execute()) {
                    throw new Exception("Error al registrar lectura de galones apertura");
                }
                
                // Insertar lectura soles apertura
                $query_soles = "INSERT INTO lecturas_apertura_soles 
                               (id_turno, id_maquina_combustible, lectura_soles, id_usuario_registro)
                               VALUES (:id_turno, :id_maquina_combustible, :lectura_soles, :id_usuario)";
                
                $stmt_soles = $this->conn->prepare($query_soles);
                $stmt_soles->bindParam(":id_turno", $id_turno);
                $stmt_soles->bindParam(":id_maquina_combustible", $id_maquina_combustible);
                $stmt_soles->bindParam(":lectura_soles", $lectura['lectura_soles']);
                $stmt_soles->bindParam(":id_usuario", $datos_turno['id_usuario']);
                
                if (!$stmt_soles->execute()) {
                    throw new Exception("Error al registrar lectura de soles apertura");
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
    
    // CORREGIDO: Cerrar turno con nueva estructura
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
                    throw new Exception("Error al registrar lectura de cierre de galones");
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
                    throw new Exception("Error al registrar lectura de cierre de soles");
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
                throw new Exception("Error al registrar caja del turno");
            }
            
            // 4. Actualizar estado del turno
            $query_update = "UPDATE turnos SET estado = 'cerrado', fecha_cierre = NOW() 
                            WHERE id_turno = :id_turno";
            
            $stmt_update = $this->conn->prepare($query_update);
            $stmt_update->bindParam(":id_turno", $id_turno);
            
            if (!$stmt_update->execute()) {
                throw new Exception("Error al actualizar estado del turno");
            }
            
            // 5. Ejecutar procedimiento de cálculos automáticos
            $this->ejecutarCalculosTurno($id_turno, $datos_cierre['id_usuario']);
            
            // 6. Generar reporte del turno
            $this->generarReporteTurno($id_turno, $datos_cierre);
            
            $this->conn->commit();
            error_log("✅ TURNO CERRADO: ID " . $id_turno . " - Usuario ID " . $datos_cierre['id_usuario']);
            return $id_turno;
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("❌ ERROR CERRAR TURNO: " . $e->getMessage());
            return false;
        }
    }
    
    // CORREGIDO: Verificar turno abierto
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
    
    // CORREGIDO: Obtener turno abierto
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
    
    // CORREGIDO: Obtener lecturas para cierre
    public function obtenerLecturasParaCierre($id_usuario) {
        try {
            $query = "
                SELECT 
                    lag.id_lectura_galones_apertura,
                    lag.id_maquina_combustible,
                    lag.lectura_galones as lectura_galones_apertura,
                    las.lectura_soles as lectura_soles_apertura,
                    mc.id_maquina_combustible,
                    m.nombre_maquina,
                    mc.cara,
                    c.nombre as combustible_nombre,
                    c.tipo_medida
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
                ORDER BY m.nombre_maquina, mc.cara, c.nombre
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_usuario", $id_usuario);
            $stmt->execute();
            
            $lecturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📋 LECTURAS PARA CIERRE: " . count($lecturas) . " registros para usuario ID " . $id_usuario);
            
            return $lecturas;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR OBTENER LECTURAS CIERRE: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Obtener id_maquina_combustible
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
    
    // CORREGIDO: Ejecutar cálculos del turno
    private function ejecutarCalculosTurno($id_turno, $id_usuario) {
        try {
            // 1. Calcular subtotales (por máquina, cara y combustible)
            $this->calcularSubtotales($id_turno, $id_usuario);
            
            // 2. Calcular totales por máquina y combustible
            $this->calcularTotalesMaquinaCombustible($id_turno, $id_usuario);
            
            // 3. Calcular totales por máquina
            $this->calcularTotalesMaquina($id_turno, $id_usuario);
            
            // 4. Calcular totales por combustible
            $this->calcularTotalesCombustible($id_turno, $id_usuario);
            
            // 5. Calcular totales generales
            $this->calcularTotalesGenerales($id_turno, $id_usuario);
            
            error_log("📊 CÁLCULOS EJECUTADOS: Turno ID " . $id_turno);
            return true;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR EJECUTAR CÁLCULOS: " . $e->getMessage());
            throw new Exception("Error en cálculos automáticos");
        }
    }
    
    // NUEVO: Calcular subtotales
    private function calcularSubtotales($id_turno, $id_usuario) {
        try {
            // Calcular subtotales en galones
            $query_galones = "
                INSERT INTO subtotales_galones (id_turno, id_maquina_combustible, consumo_galones, id_usuario_calculo)
                SELECT 
                    lag.id_turno,
                    lag.id_maquina_combustible,
                    (lcg.lectura_galones - lag.lectura_galones) as consumo_galones,
                    :id_usuario
                FROM lecturas_apertura_galones lag
                JOIN lecturas_cierre_galones lcg ON lag.id_turno = lcg.id_turno 
                    AND lag.id_maquina_combustible = lcg.id_maquina_combustible
                WHERE lag.id_turno = :id_turno
            ";
            
            $stmt_galones = $this->conn->prepare($query_galones);
            $stmt_galones->bindParam(":id_turno", $id_turno);
            $stmt_galones->bindParam(":id_usuario", $id_usuario);
            $stmt_galones->execute();
            
            // Calcular subtotales en soles
            $query_soles = "
                INSERT INTO subtotales_soles (id_turno, id_maquina_combustible, consumo_soles, id_usuario_calculo)
                SELECT 
                    las.id_turno,
                    las.id_maquina_combustible,
                    (lcs.lectura_soles - las.lectura_soles) as consumo_soles,
                    :id_usuario
                FROM lecturas_apertura_soles las
                JOIN lecturas_cierre_soles lcs ON las.id_turno = lcs.id_turno 
                    AND las.id_maquina_combustible = lcs.id_maquina_combustible
                WHERE las.id_turno = :id_turno
            ";
            
            $stmt_soles = $this->conn->prepare($query_soles);
            $stmt_soles->bindParam(":id_turno", $id_turno);
            $stmt_soles->bindParam(":id_usuario", $id_usuario);
            $stmt_soles->execute();
            
            error_log("📈 SUBTOTALES CALCULADOS: Turno ID " . $id_turno);
            
        } catch (PDOException $e) {
            error_log("❌ ERROR CALCULAR SUBTOTALES: " . $e->getMessage());
            throw new Exception("Error al calcular subtotales");
        }
    }
    
    // NUEVO: Calcular totales por máquina y combustible
    private function calcularTotalesMaquinaCombustible($id_turno, $id_usuario) {
        try {
            $query = "
                INSERT INTO totales_maquina_combustible 
                (id_turno, id_maquina, id_combustible, total_galones, total_soles_maquina, total_soles_convertido, id_usuario_calculo)
                SELECT 
                    sg.id_turno,
                    mc.id_maquina,
                    mc.id_combustible,
                    SUM(sg.consumo_galones) as total_galones,
                    SUM(ss.consumo_soles) as total_soles_maquina,
                    SUM(sg.consumo_galones * c.precio_actual) as total_soles_convertido,
                    :id_usuario
                FROM subtotales_galones sg
                JOIN subtotales_soles ss ON sg.id_turno = ss.id_turno 
                    AND sg.id_maquina_combustible = ss.id_maquina_combustible
                JOIN maquina_combustibles mc ON sg.id_maquina_combustible = mc.id_maquina_combustible
                JOIN combustibles c ON mc.id_combustible = c.id_combustible
                WHERE sg.id_turno = :id_turno
                GROUP BY sg.id_turno, mc.id_maquina, mc.id_combustible
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_turno", $id_turno);
            $stmt->bindParam(":id_usuario", $id_usuario);
            $stmt->execute();
            
            error_log("🏭 TOTALES MAQUINA-COMBUSTIBLE CALCULADOS: Turno ID " . $id_turno);
            
        } catch (PDOException $e) {
            error_log("❌ ERROR CALCULAR TOTALES MAQUINA-COMBUSTIBLE: " . $e->getMessage());
            throw new Exception("Error al calcular totales por máquina y combustible");
        }
    }
    
    // NUEVO: Calcular totales por máquina
    private function calcularTotalesMaquina($id_turno, $id_usuario) {
        try {
            $query = "
                INSERT INTO totales_maquina 
                (id_turno, id_maquina, total_galones, total_soles_maquina, total_soles_convertido, id_usuario_calculo)
                SELECT 
                    id_turno,
                    id_maquina,
                    SUM(total_galones) as total_galones,
                    SUM(total_soles_maquina) as total_soles_maquina,
                    SUM(total_soles_convertido) as total_soles_convertido,
                    :id_usuario
                FROM totales_maquina_combustible
                WHERE id_turno = :id_turno
                GROUP BY id_turno, id_maquina
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_turno", $id_turno);
            $stmt->bindParam(":id_usuario", $id_usuario);
            $stmt->execute();
            
            error_log("🏭 TOTALES MAQUINA CALCULADOS: Turno ID " . $id_turno);
            
        } catch (PDOException $e) {
            error_log("❌ ERROR CALCULAR TOTALES MAQUINA: " . $e->getMessage());
            throw new Exception("Error al calcular totales por máquina");
        }
    }
    
    // NUEVO: Calcular totales por combustible
    private function calcularTotalesCombustible($id_turno, $id_usuario) {
        try {
            $query = "
                INSERT INTO totales_combustible 
                (id_turno, id_combustible, total_galones, total_soles_maquina, total_soles_convertido, id_usuario_calculo)
                SELECT 
                    id_turno,
                    id_combustible,
                    SUM(total_galones) as total_galones,
                    SUM(total_soles_maquina) as total_soles_maquina,
                    SUM(total_soles_convertido) as total_soles_convertido,
                    :id_usuario
                FROM totales_maquina_combustible
                WHERE id_turno = :id_turno
                GROUP BY id_turno, id_combustible
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_turno", $id_turno);
            $stmt->bindParam(":id_usuario", $id_usuario);
            $stmt->execute();
            
            error_log("⛽ TOTALES COMBUSTIBLE CALCULADOS: Turno ID " . $id_turno);
            
        } catch (PDOException $e) {
            error_log("❌ ERROR CALCULAR TOTALES COMBUSTIBLE: " . $e->getMessage());
            throw new Exception("Error al calcular totales por combustible");
        }
    }
    
    // NUEVO: Calcular totales generales
    private function calcularTotalesGenerales($id_turno, $id_usuario) {
        try {
            $query = "
                INSERT INTO totales_generales 
                (id_turno, total_galones_general, total_soles_maquina_general, total_soles_convertido_general, id_usuario_calculo)
                SELECT 
                    id_turno,
                    SUM(total_galones) as total_galones_general,
                    SUM(total_soles_maquina) as total_soles_maquina_general,
                    SUM(total_soles_convertido) as total_soles_convertido_general,
                    :id_usuario
                FROM totales_maquina
                WHERE id_turno = :id_turno
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_turno", $id_turno);
            $stmt->bindParam(":id_usuario", $id_usuario);
            $stmt->execute();
            
            error_log("📊 TOTALES GENERALES CALCULADOS: Turno ID " . $id_turno);
            
        } catch (PDOException $e) {
            error_log("❌ ERROR CALCULAR TOTALES GENERALES: " . $e->getMessage());
            throw new Exception("Error al calcular totales generales");
        }
    }
    
    // NUEVO: Generar reporte del turno
    private function generarReporteTurno($id_turno, $datos_cierre) {
        try {
            // Obtener totales generales
            $query_totales = "SELECT * FROM totales_generales WHERE id_turno = :id_turno";
            $stmt_totales = $this->conn->prepare($query_totales);
            $stmt_totales->bindParam(":id_turno", $id_turno);
            $stmt_totales->execute();
            $totales = $stmt_totales->fetch(PDO::FETCH_ASSOC);
            
            if (!$totales) {
                throw new Exception("No se encontraron totales para el turno");
            }
            
            // Obtener total caja
            $query_caja = "SELECT total_caja FROM caja_turno WHERE id_turno = :id_turno";
            $stmt_caja = $this->conn->prepare($query_caja);
            $stmt_caja->bindParam(":id_turno", $id_turno);
            $stmt_caja->execute();
            $caja = $stmt_caja->fetch(PDO::FETCH_ASSOC);
            
            // Calcular diferencias
            $diferencia_maquina = $totales['total_soles_maquina_general'] - $caja['total_caja'];
            $diferencia_convertido = $totales['total_soles_convertido_general'] - $caja['total_caja'];
            
            // Insertar reporte
            $query_reporte = "
                INSERT INTO reportes_turno 
                (id_turno, total_soles_maquinas, total_soles_convertidos, total_caja_declarado, 
                 diferencia_soles_maquina, diferencia_soles_convertido, observaciones, id_usuario_generacion)
                VALUES 
                (:id_turno, :total_soles_maquinas, :total_soles_convertidos, :total_caja_declarado,
                 :diferencia_soles_maquina, :diferencia_soles_convertido, :observaciones, :id_usuario)
            ";
            
            $stmt_reporte = $this->conn->prepare($query_reporte);
            $stmt_reporte->bindParam(":id_turno", $id_turno);
            $stmt_reporte->bindParam(":total_soles_maquinas", $totales['total_soles_maquina_general']);
            $stmt_reporte->bindParam(":total_soles_convertidos", $totales['total_soles_convertido_general']);
            $stmt_reporte->bindParam(":total_caja_declarado", $caja['total_caja']);
            $stmt_reporte->bindParam(":diferencia_soles_maquina", $diferencia_maquina);
            $stmt_reporte->bindParam(":diferencia_soles_convertido", $diferencia_convertido);
            $stmt_reporte->bindParam(":observaciones", $datos_cierre['observaciones']);
            $stmt_reporte->bindParam(":id_usuario", $datos_cierre['id_usuario']);
            
            if (!$stmt_reporte->execute()) {
                throw new Exception("Error al generar reporte del turno");
            }
            
            error_log("📄 REPORTE TURNO GENERADO: ID " . $id_turno);
            
        } catch (PDOException $e) {
            error_log("❌ ERROR GENERAR REPORTE TURNO: " . $e->getMessage());
            throw new Exception("Error al generar reporte del turno");
        }
    }
}
?>