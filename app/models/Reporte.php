<?php
class Reporte {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
        error_log("🔧 MODELO REPORTE: Instancia creada");
    }
    
    // Diagnosticador: Generar reporte de turno
    public function generarReporteTurno($id_user, $fecha, $turno) {
        try {
            $query = "
                SELECT 
                    u.nombre_user,
                    r.fecha,
                    r.turno,
                    r.hora_cierre,
                    r.observaciones,
                    rc.total_efectivo,
                    rc.total_yape,
                    rc.total_general,
                    tg.total_galones,
                    tg.total_transformado as total_calculado,
                    (tg.total_transformado - rc.total_general) as diferencia
                FROM reportes_turno r
                JOIN usuario u ON r.id_user = u.id_user
                JOIN resumen_caja_diaria rc ON r.id_resumen_caja = rc.id_resumen
                JOIN total_galones tg ON r.id_total_galones = tg.id_total
                WHERE r.id_user = :id_user 
                AND r.fecha = :fecha 
                AND r.turno = :turno
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id_user", $id_user);
            $stmt->bindParam(":fecha", $fecha);
            $stmt->bindParam(":turno", $turno);
            $stmt->execute();
            
            $reporte = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($reporte) {
                error_log("📄 REPORTE GENERADO: Usuario ID " . $id_user . " - " . $fecha . " - " . $turno);
            } else {
                error_log("⚠️ REPORTE NO ENCONTRADO: Usuario ID " . $id_user . " - " . $fecha . " - " . $turno);
            }
            
            return $reporte;
            
        } catch (PDOException $e) {
            error_log("❌ ERROR GENERAR REPORTE: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Obtener reportes por rango de fechas
    public function obtenerReportesPorFecha($fecha_inicio, $fecha_fin) {
        try {
            $query = "
                SELECT 
                    r.*,
                    u.nombre_user,
                    rc.total_efectivo,
                    rc.total_yape,
                    rc.total_general
                FROM reportes_turno r
                JOIN usuario u ON r.id_user = u.id_user
                JOIN resumen_caja_diaria rc ON r.id_resumen_caja = rc.id_resumen
                WHERE r.fecha BETWEEN :fecha_inicio AND :fecha_fin
                ORDER BY r.fecha DESC, r.turno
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
    
    // Diagnosticador: Generar reporte diario
    public function generarReporteDiario($fecha) {
        try {
            $query = "
                SELECT 
                    r.turno,
                    u.nombre_user,
                    rc.total_efectivo,
                    rc.total_yape,
                    rc.total_general,
                    tg.total_galones,
                    tg.total_transformado,
                    (tg.total_transformado - rc.total_general) as diferencia
                FROM reportes_turno r
                JOIN usuario u ON r.id_user = u.id_user
                JOIN resumen_caja_diaria rc ON r.id_resumen_caja = rc.id_resumen
                JOIN total_galones tg ON r.id_total_galones = tg.id_total
                WHERE r.fecha = :fecha
                ORDER BY 
                    CASE r.turno 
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
    
    // Diagnosticador: Exportar a CSV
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
}
?>