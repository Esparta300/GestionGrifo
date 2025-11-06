<?php
require_once '../config/database.php';
require_once '../models/Reporte.php';
require_once '../models/Usuario.php';
require_once '../models/Combustible.php';

class ReporteController {
    private $db;
    private $reporte;
    private $usuario;
    private $combustible;
    
    public function __construct() {
        error_log("🔧 REPORTE CONTROLLER: Inicializando controlador de reportes");
        $database = new Database();
        $this->db = $database->getConnection();
        $this->reporte = new Reporte($this->db);
        $this->usuario = new Usuario($this->db);
        $this->combustible = new Combustible($this->db);
    }
    
    // Diagnosticador: Generar reporte por rango de fechas
    public function generarReporteFechas($fecha_inicio, $fecha_fin, $tipo_reporte = 'diario') {
        try {
            error_log("📅 GENERANDO REPORTE POR FECHAS: " . $fecha_inicio . " a " . $fecha_fin . " - Tipo: " . $tipo_reporte);
            
            // Validar fechas
            if (empty($fecha_inicio) || empty($fecha_fin)) {
                error_log("❌ FECHAS VACÍAS");
                return ['success' => false, 'message' => 'Las fechas son requeridas'];
            }
            
            if ($fecha_inicio > $fecha_fin) {
                error_log("❌ FECHAS INVÁLIDAS: Fecha inicio mayor que fecha fin");
                return ['success' => false, 'message' => 'La fecha inicio no puede ser mayor que la fecha fin'];
            }
            
            $reportes = [];
            
            switch ($tipo_reporte) {
                case 'diario':
                    $reportes = $this->generarReporteDiarioRango($fecha_inicio, $fecha_fin);
                    break;
                case 'usuario':
                    $reportes = $this->generarReporteUsuarioRango($fecha_inicio, $fecha_fin);
                    break;
                case 'combustible':
                    $reportes = $this->generarReporteCombustibleRango($fecha_inicio, $fecha_fin);
                    break;
                default:
                    error_log("❌ TIPO REPORTE DESCONOCIDO: " . $tipo_reporte);
                    return ['success' => false, 'message' => 'Tipo de reporte no válido'];
            }
            
            error_log("📊 REPORTE GENERADO: " . count($reportes) . " registros");
            
            return [
                'success' => true, 
                'data' => $reportes,
                'fecha_inicio' => $fecha_inicio,
                'fecha_fin' => $fecha_fin,
                'tipo_reporte' => $tipo_reporte
            ];
            
        } catch (Exception $e) {
            error_log("❌ ERROR GENERAR REPORTE FECHAS: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al generar reporte'];
        }
    }
    
    // Diagnosticador: Generar reporte diario por rango
    private function generarReporteDiarioRango($fecha_inicio, $fecha_fin) {
        try {
            $query = "
                SELECT 
                    rc.fecha,
                    rc.turno,
                    u.nombre_user,
                    rc.total_efectivo,
                    rc.total_yape,
                    rc.total_general,
                    tg.total_galones,
                    tg.total_transformado,
                    (tg.total_transformado - rc.total_general) as diferencia,
                    rc.observaciones
                FROM resumen_caja_diaria rc
                JOIN usuario u ON rc.id_user = u.id_user
                LEFT JOIN total_galones tg ON rc.fecha = tg.fecha
                WHERE rc.fecha BETWEEN :fecha_inicio AND :fecha_fin
                ORDER BY rc.fecha DESC, 
                         CASE rc.turno 
                             WHEN 'mañana' THEN 1 
                             WHEN 'tarde' THEN 2 
                             WHEN 'noche' THEN 3 
                         END
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt->bindParam(":fecha_fin", $fecha_fin);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("❌ ERROR REPORTE DIARIO RANGO: " . $e->getMessage());
            return [];
        }
    }
    
    // Diagnosticador: Generar reporte por usuario
    private function generarReporteUsuarioRango($fecha_inicio, $fecha_fin) {
        try {
            $query = "
                SELECT 
                    u.nombre_user,
                    COUNT(rc.id_resumen) as total_turnos,
                    SUM(rc.total_efectivo) as total_efectivo,
                    SUM(rc.total_yape) as total_yape,
                    SUM(rc.total_general) as total_general,
                    AVG(tg.total_transformado - rc.total_general) as promedio_diferencia
                FROM resumen_caja_diaria rc
                JOIN usuario u ON rc.id_user = u.id_user
                LEFT JOIN total_galones tg ON rc.fecha = tg.fecha
                WHERE rc.fecha BETWEEN :fecha_inicio AND :fecha_fin
                GROUP BY u.id_user, u.nombre_user
                ORDER BY total_general DESC
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt->bindParam(":fecha_fin", $fecha_fin);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("❌ ERROR REPORTE USUARIO RANGO: " . $e->getMessage());
            return [];
        }
    }
    
    // Diagnosticador: Generar reporte por combustible
    private function generarReporteCombustibleRango($fecha_inicio, $fecha_fin) {
        try {
            $query = "
                SELECT 
                    c.combus_nombre,
                    c.tipo as unidad,
                    SUM(stg.sub_total_galones) as total_galones,
                    SUM(stg.sub_total_transformado_soles) as total_soles,
                    AVG(p.precio) as precio_promedio
                FROM sub_total_galones stg
                JOIN combustibles c ON stg.id_combustible = c.id_combustible
                JOIN precio_combustible p ON c.id_precio = p.id_precio
                WHERE stg.fecha BETWEEN :fecha_inicio AND :fecha_fin
                GROUP BY c.id_combustible, c.combus_nombre, c.tipo
                ORDER BY total_soles DESC
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt->bindParam(":fecha_fin", $fecha_fin);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("❌ ERROR REPORTE COMBUSTIBLE RANGO: " . $e->getMessage());
            return [];
        }
    }
    
    // Diagnosticador: Exportar reporte a CSV
    public function exportarCSV($datos, $nombre_archivo) {
        try {
            error_log("💾 SOLICITUD EXPORTAR CSV: " . $nombre_archivo);
            
            if (empty($datos)) {
                error_log("❌ DATOS VACÍOS PARA EXPORTAR");
                return ['success' => false, 'message' => 'No hay datos para exportar'];
            }
            
            $ruta_archivo = $this->reporte->exportarCSV($datos, $nombre_archivo);
            
            if ($ruta_archivo) {
                error_log("✅ CSV EXPORTADO EXITOSAMENTE: " . $ruta_archivo);
                return [
                    'success' => true, 
                    'message' => 'Reporte exportado exitosamente',
                    'archivo' => $ruta_archivo
                ];
            } else {
                error_log("❌ ERROR EXPORTAR CSV");
                return ['success' => false, 'message' => 'Error al exportar reporte'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR CRÍTICO EXPORTAR CSV: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno al exportar'];
        }
    }
    
    // Diagnosticador: Exportar reporte a PDF
    public function exportarPDF($datos, $nombre_archivo, $tipo_reporte) {
        try {
            error_log("📄 SOLICITUD EXPORTAR PDF: " . $nombre_archivo . " - Tipo: " . $tipo_reporte);
            
            if (empty($datos)) {
                error_log("❌ DATOS VACÍOS PARA EXPORTAR PDF");
                return ['success' => false, 'message' => 'No hay datos para exportar'];
            }
            
            // En un entorno real, aquí integrarías una librería como TCPDF o Dompdf
            // Por ahora simulamos la exportación
            
            $ruta_archivo = "../storage/reportes_pdf/" . $nombre_archivo . ".pdf";
            
            // Crear directorio si no existe
            if (!file_exists(dirname($ruta_archivo))) {
                mkdir(dirname($ruta_archivo), 0777, true);
            }
            
            // Simular creación de PDF (en producción usar librería PDF)
            $contenido = "Reporte: " . $tipo_reporte . "\n";
            $contenido .= "Generado: " . date('Y-m-d H:i:s') . "\n\n";
            
            if (!empty($datos)) {
                $contenido .= implode(", ", array_keys($datos[0])) . "\n";
                foreach ($datos as $fila) {
                    $contenido .= implode(", ", $fila) . "\n";
                }
            }
            
            file_put_contents($ruta_archivo, $contenido);
            
            error_log("✅ PDF SIMULADO EXPORTADO: " . $ruta_archivo);
            
            return [
                'success' => true, 
                'message' => 'Reporte PDF generado exitosamente',
                'archivo' => $ruta_archivo
            ];
            
        } catch (Exception $e) {
            error_log("❌ ERROR EXPORTAR PDF: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al generar PDF'];
        }
    }
    
    // Diagnosticador: Obtener resumen ejecutivo
    public function obtenerResumenEjecutivo($fecha_inicio = null, $fecha_fin = null) {
        try {
            error_log("📈 SOLICITUD RESUMEN EJECUTIVO");
            
            if ($fecha_inicio === null) {
                $fecha_inicio = date('Y-m-01'); // Primer día del mes
            }
            if ($fecha_fin === null) {
                $fecha_fin = date('Y-m-d'); // Hoy
            }
            
            $resumen = [];
            
            // Total de ventas
            $query_ventas = "
                SELECT 
                    SUM(total_efectivo) as total_efectivo,
                    SUM(total_yape) as total_yape,
                    SUM(total_general) as total_general
                FROM resumen_caja_diaria
                WHERE fecha BETWEEN :fecha_inicio AND :fecha_fin
            ";
            
            $stmt_ventas = $this->db->prepare($query_ventas);
            $stmt_ventas->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt_ventas->bindParam(":fecha_fin", $fecha_fin);
            $stmt_ventas->execute();
            $resumen['ventas'] = $stmt_ventas->fetch(PDO::FETCH_ASSOC);
            
            // Total de combustibles vendidos
            $query_combustibles = "
                SELECT 
                    SUM(total_galones) as total_galones,
                    SUM(total_transformado) as total_soles
                FROM total_galones
                WHERE fecha BETWEEN :fecha_inicio AND :fecha_fin
            ";
            
            $stmt_combustibles = $this->db->prepare($query_combustibles);
            $stmt_combustibles->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt_combustibles->bindParam(":fecha_fin", $fecha_fin);
            $stmt_combustibles->execute();
            $resumen['combustibles'] = $stmt_combustibles->fetch(PDO::FETCH_ASSOC);
            
            // Promedio de diferencia
            $query_diferencia = "
                SELECT 
                    AVG(tg.total_transformado - rc.total_general) as promedio_diferencia
                FROM resumen_caja_diaria rc
                JOIN total_galones tg ON rc.fecha = tg.fecha
                WHERE rc.fecha BETWEEN :fecha_inicio AND :fecha_fin
            ";
            
            $stmt_diferencia = $this->db->prepare($query_diferencia);
            $stmt_diferencia->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt_diferencia->bindParam(":fecha_fin", $fecha_fin);
            $stmt_diferencia->execute();
            $resumen['diferencia'] = $stmt_diferencia->fetch(PDO::FETCH_ASSOC);
            
            // Turnos por usuario
            $query_turnos = "
                SELECT 
                    u.nombre_user,
                    COUNT(rc.id_resumen) as total_turnos,
                    SUM(rc.total_general) as total_ventas
                FROM resumen_caja_diaria rc
                JOIN usuario u ON rc.id_user = u.id_user
                WHERE rc.fecha BETWEEN :fecha_inicio AND :fecha_fin
                GROUP BY u.id_user, u.nombre_user
                ORDER BY total_ventas DESC
            ";
            
            $stmt_turnos = $this->db->prepare($query_turnos);
            $stmt_turnos->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt_turnos->bindParam(":fecha_fin", $fecha_fin);
            $stmt_turnos->execute();
            $resumen['turnos_usuarios'] = $stmt_turnos->fetchAll(PDO::FETCH_ASSOC);
            
            error_log("📊 RESUMEN EJECUTIVO GENERADO: Período " . $fecha_inicio . " a " . $fecha_fin);
            
            return ['success' => true, 'data' => $resumen];
            
        } catch (Exception $e) {
            error_log("❌ ERROR RESUMEN EJECUTIVO: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al generar resumen ejecutivo'];
        }
    }
}

// Diagnosticador: Procesar solicitudes AJAX para reportes
if (isset($_POST['reporte_action'])) {
    error_log("🔄 SOLICITUD REPORTE RECIBIDA: " . $_POST['reporte_action']);
    
    // Verificar autenticación
    if (!AuthController::checkAuth()) {
        error_log("🚫 USUARIO NO AUTENTICADO: Intento de acceso a ReporteController");
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'No autenticado']);
        exit;
    }
    
    $reporteController = new ReporteController();
    $response = [];
    
    switch ($_POST['reporte_action']) {
        case 'generar_reporte':
            $fecha_inicio = $_POST['fecha_inicio'] ?? date('Y-m-01');
            $fecha_fin = $_POST['fecha_fin'] ?? date('Y-m-d');
            $tipo_reporte = $_POST['tipo_reporte'] ?? 'diario';
            $response = $reporteController->generarReporteFechas($fecha_inicio, $fecha_fin, $tipo_reporte);
            break;
        case 'exportar_csv':
            $datos = json_decode($_POST['datos'], true);
            $nombre_archivo = $_POST['nombre_archivo'] ?? 'reporte_' . date('Y-m-d');
            $response = $reporteController->exportarCSV($datos, $nombre_archivo);
            break;
        case 'exportar_pdf':
            $datos = json_decode($_POST['datos'], true);
            $nombre_archivo = $_POST['nombre_archivo'] ?? 'reporte_' . date('Y-m-d');
            $tipo_reporte = $_POST['tipo_reporte'] ?? 'diario';
            $response = $reporteController->exportarPDF($datos, $nombre_archivo, $tipo_reporte);
            break;
        case 'resumen_ejecutivo':
            $fecha_inicio = $_POST['fecha_inicio'] ?? null;
            $fecha_fin = $_POST['fecha_fin'] ?? null;
            $response = $reporteController->obtenerResumenEjecutivo($fecha_inicio, $fecha_fin);
            break;
        default:
            error_log("❌ ACCIÓN REPORTE DESCONOCIDA: " . $_POST['reporte_action']);
            $response = ['success' => false, 'message' => 'Acción no válida'];
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>