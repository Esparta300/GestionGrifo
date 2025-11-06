<?php
class Reporte {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
        error_log("🔧 MODELO REPORTE: Instancia creada");
    }
    
    // CORREGIDO: Generar reporte de turno con nueva estructura
    public function generarReporteTurno($id_turno) {
        try {
            $query = "
                SELECT 
                    t.id_turno,
                    t.fecha,
                    t.turno,
                    t.estado,
                    t.fecha_apertura,
                    t.fecha_cierre,
                    t.observaciones,
                    u.nombre_user,
                    u.apellido,
                    ct.efectivo,
                    ct.yape,
                    ct.total_caja,
                    tg.total_galones_general,
                    tg.total_soles_maquina_general,
                    tg.total_soles_convertido_general,
                    rt.total_soles_maquinas,
                    rt.total_soles_convertidos,
                    rt.total_caja_declarado,
                    rt.diferencia_soles_maquina,
                    rt.diferencia_soles_convertido,
                    rt.observaciones as observaciones_reporte
                FROM turnos t
                JOIN usuarios u ON t.id_usuario = u.id_usuario
                LEFT JOIN caja_turno ct ON t.id_turno = ct.id_turno
                LEFT JOIN totales_generales tg ON t.id_turno = tg.id_turno
                LEFT JOIN reportes_turno rt ON t.id_turno = rt.id_turno
                WHERE t.id_turno = :id_turno
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_turno", $id_turno);
            $stmt->execute();
            
            $reporte = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($reporte) {
                // Obtener detalles por combustible
                $detalles_combustible = $this->obtenerDetallesCombustibleTurno($id_turno);
                $reporte['detalles_combustible'] = $detalles_combustible;
                
                error_log("📄 REPORTE TURNO GENERADO: ID " . $id_turno);
            } else {
                error_log("⚠️ REPORTE TURNO NO ENCONTRADO: ID " . $id_turno);
            }
            
            return $reporte;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR GENERAR REPORTE TURNO: " . $e->getMessage());
            return false;
        }
    }
    
    // CORREGIDO: Obtener detalles de combustible por turno
    private function obtenerDetallesCombustibleTurno($id_turno) {
        try {
            $query = "
                SELECT 
                    tc.id_combustible,
                    c.nombre as combustible_nombre,
                    c.tipo_medida,
                    c.precio_actual,
                    tc.total_galones,
                    tc.total_soles_maquina,
                    tc.total_soles_convertido
                FROM totales_combustible tc
                JOIN combustibles c ON tc.id_combustible = c.id_combustible
                WHERE tc.id_turno = :id_turno
                ORDER BY c.nombre
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_turno", $id_turno);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("❌ ERROR DETALLES COMBUSTIBLE: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Obtener reportes por rango de fechas con nueva estructura
    public function obtenerReportesPorFecha($fecha_inicio, $fecha_fin) {
        try {
            $query = "
                SELECT 
                    t.id_turno,
                    t.fecha,
                    t.turno,
                    t.estado,
                    u.nombre_user,
                    u.apellido,
                    ct.efectivo,
                    ct.yape,
                    ct.total_caja,
                    tg.total_galones_general,
                    tg.total_soles_maquina_general,
                    rt.diferencia_soles_maquina,
                    rt.diferencia_soles_convertido,
                    t.observaciones
                FROM turnos t
                JOIN usuarios u ON t.id_usuario = u.id_usuario
                LEFT JOIN caja_turno ct ON t.id_turno = ct.id_turno
                LEFT JOIN totales_generales tg ON t.id_turno = tg.id_turno
                LEFT JOIN reportes_turno rt ON t.id_turno = rt.id_turno
                WHERE t.fecha BETWEEN :fecha_inicio AND :fecha_fin
                AND t.estado = 'cerrado'
                ORDER BY t.fecha DESC, 
                         CASE t.turno 
                             WHEN 'mañana' THEN 1 
                             WHEN 'tarde' THEN 2 
                             WHEN 'noche' THEN 3 
                         END
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt->bindParam(":fecha_fin", $fecha_fin);
            $stmt->execute();
            
            $reportes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📊 REPORTES POR FECHA: " . count($reportes) . " reportes entre " . $fecha_inicio . " y " . $fecha_fin);
            
            return $reportes;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR REPORTES POR FECHA: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Generar reporte diario con nueva estructura
    public function generarReporteDiario($fecha) {
        try {
            $query = "
                SELECT 
                    t.id_turno,
                    t.turno,
                    u.nombre_user,
                    u.apellido,
                    ct.efectivo,
                    ct.yape,
                    ct.total_caja,
                    tg.total_galones_general,
                    tg.total_soles_maquina_general,
                    tg.total_soles_convertido_general,
                    (tg.total_soles_maquina_general - ct.total_caja) as diferencia_maquina,
                    (tg.total_soles_convertido_general - ct.total_caja) as diferencia_convertido,
                    t.observaciones
                FROM turnos t
                JOIN usuarios u ON t.id_usuario = u.id_usuario
                LEFT JOIN caja_turno ct ON t.id_turno = ct.id_turno
                LEFT JOIN totales_generales tg ON t.id_turno = tg.id_turno
                WHERE t.fecha = :fecha
                AND t.estado = 'cerrado'
                ORDER BY 
                    CASE t.turno 
                        WHEN 'mañana' THEN 1 
                        WHEN 'tarde' THEN 2 
                        WHEN 'noche' THEN 3 
                    END
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":fecha", $fecha);
            $stmt->execute();
            
            $reportes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("📅 REPORTE DIARIO: " . count($reportes) . " turnos para la fecha " . $fecha);
            
            return $reportes;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR REPORTE DIARIO: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Obtener reporte de combustibles por fecha
    public function obtenerReporteCombustibles($fecha_inicio, $fecha_fin) {
        try {
            $query = "
                SELECT 
                    c.nombre as combustible_nombre,
                    c.tipo_medida,
                    c.precio_actual,
                    SUM(tc.total_galones) as total_galones,
                    SUM(tc.total_soles_maquina) as total_soles_maquina,
                    SUM(tc.total_soles_convertido) as total_soles_convertido,
                    AVG(c.precio_actual) as precio_promedio
                FROM totales_combustible tc
                JOIN combustibles c ON tc.id_combustible = c.id_combustible
                JOIN turnos t ON tc.id_turno = t.id_turno
                WHERE t.fecha BETWEEN :fecha_inicio AND :fecha_fin
                AND t.estado = 'cerrado'
                GROUP BY c.id_combustible, c.nombre, c.tipo_medida
                ORDER BY total_soles_maquina DESC
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt->bindParam(":fecha_fin", $fecha_fin);
            $stmt->execute();
            
            $combustibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("⛽ REPORTE COMBUSTIBLES: " . count($combustibles) . " combustibles entre " . $fecha_inicio . " y " . $fecha_fin);
            
            return $combustibles;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR REPORTE COMBUSTIBLES: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Obtener reporte de usuarios por fecha
    public function obtenerReporteUsuarios($fecha_inicio, $fecha_fin) {
        try {
            $query = "
                SELECT 
                    u.id_usuario,
                    u.nombre_user,
                    u.apellido,
                    COUNT(t.id_turno) as total_turnos,
                    SUM(ct.efectivo) as total_efectivo,
                    SUM(ct.yape) as total_yape,
                    SUM(ct.total_caja) as total_caja,
                    AVG(tg.total_soles_maquina_general - ct.total_caja) as promedio_diferencia_maquina,
                    AVG(tg.total_soles_convertido_general - ct.total_caja) as promedio_diferencia_convertido
                FROM turnos t
                JOIN usuarios u ON t.id_usuario = u.id_usuario
                LEFT JOIN caja_turno ct ON t.id_turno = ct.id_turno
                LEFT JOIN totales_generales tg ON t.id_turno = tg.id_turno
                WHERE t.fecha BETWEEN :fecha_inicio AND :fecha_fin
                AND t.estado = 'cerrado'
                GROUP BY u.id_usuario, u.nombre_user, u.apellido
                ORDER BY total_caja DESC
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt->bindParam(":fecha_fin", $fecha_fin);
            $stmt->execute();
            
            $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("👥 REPORTE USUARIOS: " . count($usuarios) . " usuarios entre " . $fecha_inicio . " y " . $fecha_fin);
            
            return $usuarios;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR REPORTE USUARIOS: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Obtener resumen ejecutivo
    public function obtenerResumenEjecutivo($fecha_inicio, $fecha_fin) {
        try {
            $resumen = [];
            
            // Total de ventas
            $query_ventas = "
                SELECT 
                    SUM(ct.efectivo) as total_efectivo,
                    SUM(ct.yape) as total_yape,
                    SUM(ct.total_caja) as total_caja,
                    COUNT(t.id_turno) as total_turnos
                FROM caja_turno ct
                JOIN turnos t ON ct.id_turno = t.id_turno
                WHERE t.fecha BETWEEN :fecha_inicio AND :fecha_fin
                AND t.estado = 'cerrado'
            ";
            
            $stmt_ventas = $this->conn->prepare($query_ventas);
            $stmt_ventas->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt_ventas->bindParam(":fecha_fin", $fecha_fin);
            $stmt_ventas->execute();
            $resumen['ventas'] = $stmt_ventas->fetch(PDO::FETCH_ASSOC);
            
            // Total de combustibles
            $query_combustibles = "
                SELECT 
                    SUM(tg.total_galones_general) as total_galones,
                    SUM(tg.total_soles_maquina_general) as total_soles_maquina,
                    SUM(tg.total_soles_convertido_general) as total_soles_convertido
                FROM totales_generales tg
                JOIN turnos t ON tg.id_turno = t.id_turno
                WHERE t.fecha BETWEEN :fecha_inicio AND :fecha_fin
                AND t.estado = 'cerrado'
            ";
            
            $stmt_combustibles = $this->conn->prepare($query_combustibles);
            $stmt_combustibles->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt_combustibles->bindParam(":fecha_fin", $fecha_fin);
            $stmt_combustibles->execute();
            $resumen['combustibles'] = $stmt_combustibles->fetch(PDO::FETCH_ASSOC);
            
            // Diferencias promedio
            $query_diferencias = "
                SELECT 
                    AVG(rt.diferencia_soles_maquina) as promedio_diferencia_maquina,
                    AVG(rt.diferencia_soles_convertido) as promedio_diferencia_convertido
                FROM reportes_turno rt
                JOIN turnos t ON rt.id_turno = t.id_turno
                WHERE t.fecha BETWEEN :fecha_inicio AND :fecha_fin
                AND t.estado = 'cerrado'
            ";
            
            $stmt_diferencias = $this->conn->prepare($query_diferencias);
            $stmt_diferencias->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt_diferencias->bindParam(":fecha_fin", $fecha_fin);
            $stmt_diferencias->execute();
            $resumen['diferencias'] = $stmt_diferencias->fetch(PDO::FETCH_ASSOC);
            
            error_log("📈 RESUMEN EJECUTIVO: Período " . $fecha_inicio . " a " . $fecha_fin);
            
            return $resumen;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR RESUMEN EJECUTIVO: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Exportar a CSV (método mantenido igual)
    public function exportarCSV($datos, $nombre_archivo) {
        try {
            $ruta_archivo = "../storage/reportes_csv/" . $nombre_archivo . ".csv";
            
            // Crear directorio si no existe
            if (!file_exists(dirname($ruta_archivo))) {
                mkdir(dirname($ruta_archivo), 0777, true);
            }
            
            $archivo = fopen($ruta_archivo, 'w');
            
            // Escribir encabezados
            if (!empty($datos)) {
                fputcsv($archivo, array_keys($datos[0]));
                
                // Escribir datos
                foreach ($datos as $fila) {
                    fputcsv($archivo, $fila);
                }
            }
            
            fclose($archivo);
            
            error_log("💾 CSV EXPORTADO: " . $ruta_archivo . " - " . count($datos) . " registros");
            return $ruta_archivo;
            
        } catch (Exception $e) {
            error_log("❌ ERROR EXPORTAR CSV: " . $e->getMessage());
            return false;
        }
    }
    
    // NUEVO: Crear reporte de turno al cerrar
    public function crearReporteTurno($id_turno, $datos) {
        try {
            $query = "
                INSERT INTO reportes_turno (
                    id_turno, 
                    total_soles_maquinas, 
                    total_soles_convertidos, 
                    total_caja_declarado, 
                    diferencia_soles_maquina, 
                    diferencia_soles_convertido, 
                    observaciones,
                    id_usuario_generacion
                ) VALUES (
                    :id_turno, 
                    :total_soles_maquinas, 
                    :total_soles_convertidos, 
                    :total_caja_declarado, 
                    :diferencia_soles_maquina, 
                    :diferencia_soles_convertido, 
                    :observaciones,
                    :id_usuario_generacion
                )
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_turno", $id_turno);
            $stmt->bindParam(":total_soles_maquinas", $datos['total_soles_maquinas']);
            $stmt->bindParam(":total_soles_convertidos", $datos['total_soles_convertidos']);
            $stmt->bindParam(":total_caja_declarado", $datos['total_caja_declarado']);
            $stmt->bindParam(":diferencia_soles_maquina", $datos['diferencia_soles_maquina']);
            $stmt->bindParam(":diferencia_soles_convertido", $datos['diferencia_soles_convertido']);
            $stmt->bindParam(":observaciones", $datos['observaciones']);
            $stmt->bindParam(":id_usuario_generacion", $datos['id_usuario_generacion']);
            
            if ($stmt->execute()) {
                error_log("✅ REPORTE TURNO CREADO: ID " . $id_turno);
                return true;
            } else {
                error_log("❌ ERROR CREAR REPORTE TURNO");
                return false;
            }
            
        } catch (PDOException $e) {
            error_log("❌ ERROR CREAR REPORTE TURNO: " . $e->getMessage());
            return false;
        }
    }
}
?>