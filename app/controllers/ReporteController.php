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
    
    // CORREGIDO: Generar reporte por rango de fechas con nueva estructura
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
                case 'turnos':
                    $reportes = $this->generarReporteTurnosRango($fecha_inicio, $fecha_fin);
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
    
    // CORREGIDO: Generar reporte diario por rango con nueva estructura
    private function generarReporteDiarioRango($fecha_inicio, $fecha_fin) {
        try {
            $query = "
                SELECT 
                    t.fecha,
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
                    rt.observaciones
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
    
    // CORREGIDO: Generar reporte por usuario con nueva estructura
    private function generarReporteUsuarioRango($fecha_inicio, $fecha_fin) {
        try {
            $query = "
                SELECT 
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
    
    // CORREGIDO: Generar reporte por combustible con nueva estructura
    private function generarReporteCombustibleRango($fecha_inicio, $fecha_fin) {
        try {
            $query = "
                SELECT 
                    c.nombre as combustible_nombre,
                    c.tipo_medida as unidad,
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
    
    // NUEVO: Generar reporte de turnos
    private function generarReporteTurnosRango($fecha_inicio, $fecha_fin) {
        try {
            $query = "
                SELECT 
                    t.id_turno,
                    t.fecha,
                    t.turno,
                    u.nombre_user,
                    u.apellido,
                    t.estado,
                    t.fecha_apertura,
                    t.fecha_cierre,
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
                ORDER BY t.fecha DESC, t.fecha_apertura DESC
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt->bindParam(":fecha_fin", $fecha_fin);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("❌ ERROR REPORTE TURNOS RANGO: " . $e->getMessage());
            return [];
        }
    }
    
    // CORREGIDO: Obtener resumen ejecutivo con nueva estructura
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
                    SUM(ct.efectivo) as total_efectivo,
                    SUM(ct.yape) as total_yape,
                    SUM(ct.total_caja) as total_caja
                FROM caja_turno ct
                JOIN turnos t ON ct.id_turno = t.id_turno
                WHERE t.fecha BETWEEN :fecha_inicio AND :fecha_fin
                AND t.estado = 'cerrado'
            ";
            
            $stmt_ventas = $this->db->prepare($query_ventas);
            $stmt_ventas->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt_ventas->bindParam(":fecha_fin", $fecha_fin);
            $stmt_ventas->execute();
            $resumen['ventas'] = $stmt_ventas->fetch(PDO::FETCH_ASSOC);
            
            // Total de combustibles vendidos
            $query_combustibles = "
                SELECT 
                    SUM(tg.total_galones_general) as total_galones,
                    SUM(tg.total_soles_convertido_general) as total_soles_convertido
                FROM totales_generales tg
                JOIN turnos t ON tg.id_turno = t.id_turno
                WHERE t.fecha BETWEEN :fecha_inicio AND :fecha_fin
                AND t.estado = 'cerrado'
            ";
            
            $stmt_combustibles = $this->db->prepare($query_combustibles);
            $stmt_combustibles->bindParam(":fecha_inicio", $fecha_inicio);
            $stmt_combustibles->bindParam(":fecha_fin", $fecha_fin);
            $stmt_combustibles->execute();
            $resumen['combustibles'] = $stmt_combustibles->fetch(PDO::FETCH_ASSOC);
            
            // Promedio de diferencia
            $query_diferencia = "
                SELECT 
                    AVG(rt.diferencia_soles_maquina) as promedio_diferencia_maquina,
                    AVG(rt.diferencia_soles_convertido) as promedio_diferencia_convertido
                FROM reportes_turno rt
                JOIN turnos t ON rt.id_turno = t.id_turno
                WHERE t.fecha BETWEEN :fecha_inicio AND :fecha_fin
                AND t.estado = 'cerrado'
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
                    u.apellido,
                    COUNT(t.id_turno) as total_turnos,
                    SUM(ct.total_caja) as total_ventas
                FROM turnos t
                JOIN usuarios u ON t.id_usuario = u.id_usuario
                LEFT JOIN caja_turno ct ON t.id_turno = ct.id_turno
                WHERE t.fecha BETWEEN :fecha_inicio AND :fecha_fin
                AND t.estado = 'cerrado'
                GROUP BY u.id_usuario, u.nombre_user, u.apellido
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
    
    // Los métodos exportarCSV y exportarPDF se mantienen igual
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
}

// CORREGIDO: Procesar solicitudes AJAX para reportes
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