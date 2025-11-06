<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Turno.php';
require_once __DIR__ . '/../models/Lectura.php';
require_once __DIR__ . '/../models/Combustible.php';
require_once __DIR__ . '/../controllers/AuthController.php';

class TurnoController {
    private $db;
    private $turno;
    private $lectura;
    private $combustible;
    
    public function __construct() {
        error_log("🔧 TURNO CONTROLLER: Inicializando controlador de turnos");
        $database = new Database();
        $this->db = $database->getConnection();
        $this->turno = new Turno($this->db);
        $this->lectura = new Lectura($this->db);
        $this->combustible = new Combustible($this->db);
    }
    
    // Diagnosticador: Abrir turno (CORREGIDO)
    public function abrirTurno($datos) {
        try {
            error_log("🟢 SOLICITUD ABRIR TURNO: Usuario ID " . $datos['id_usuario']);
            
            // Validar datos requeridos
            if (empty($datos['turno']) || empty($datos['fecha']) || empty($datos['lecturas'])) {
                error_log("❌ DATOS INCOMPLETOS: Turno, fecha o lecturas faltantes");
                return ['success' => false, 'message' => 'Datos incompletos para abrir turno'];
            }
            
            // Verificar si ya tiene un turno abierto
            if ($this->turno->tieneTurnoAbierto($datos['id_usuario'])) {
                error_log("❌ TURNO YA ABIERTO: Usuario ID " . $datos['id_usuario'] . " ya tiene un turno abierto");
                return ['success' => false, 'message' => 'Ya tienes un turno abierto'];
            }
            
            // Preparar datos para el modelo
            $datos_turno = [
                'id_usuario' => $datos['id_usuario'],
                'turno' => $datos['turno'],
                'fecha' => $datos['fecha'],
                'observaciones' => $datos['observaciones'] ?? 'Apertura de turno',
                'lecturas' => $datos['lecturas']
            ];
            
            $id_turno = $this->turno->abrirTurno($datos_turno);
            
            if ($id_turno) {
                error_log("✅ TURNO ABIERTO EXITOSAMENTE: ID " . $id_turno);
                return ['success' => true, 'message' => 'Turno abierto exitosamente', 'id_turno' => $id_turno];
            } else {
                error_log("❌ ERROR AL ABRIR TURNO");
                return ['success' => false, 'message' => 'Error al abrir turno'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR CRÍTICO ABRIR TURNO: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno al abrir turno'];
        }
    }
    
    // Diagnosticador: Obtener estado del turno actual (CORREGIDO)
    public function obtenerEstadoTurno($id_usuario) {
        try {
            error_log("🔍 OBTENIENDO ESTADO TURNO: Usuario ID " . $id_usuario);
            
            $tiene_turno_abierto = $this->turno->tieneTurnoAbierto($id_usuario);
            
            if ($tiene_turno_abierto) {
                $lecturas = $this->lectura->obtenerLecturasParaCierre($id_usuario);
                error_log("📋 TURNO ABIERTO ENCONTRADO: " . count($lecturas) . " lecturas para cierre");
                return [
                    'success' => true,
                    'turno_abierto' => true,
                    'lecturas' => $lecturas
                ];
            } else {
                // Obtener máquinas y combustibles activos
                $maquinas_combustibles = $this->obtenerMaquinasCombustiblesActivos();
                error_log("📋 TURNO CERRADO: " . count($maquinas_combustibles) . " combinaciones disponibles para apertura");
                return [
                    'success' => true,
                    'turno_abierto' => false,
                    'maquinas_combustibles' => $maquinas_combustibles
                ];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR OBTENER ESTADO TURNO: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al obtener estado del turno'];
        }
    }
    
    // Diagnosticador: Obtener máquinas y combustibles activos
    private function obtenerMaquinasCombustiblesActivos() {
        try {
            $query = "
                SELECT 
                    mc.id_maquina_combustible,
                    m.id_maquina,
                    m.nombre_maquina,
                    mc.cara,
                    c.id_combustible,
                    c.nombre as combustible_nombre,
                    c.tipo_medida,
                    c.precio_actual
                FROM maquina_combustibles mc
                JOIN maquinas m ON mc.id_maquina = m.id_maquina
                JOIN combustibles c ON mc.id_combustible = c.id_combustible
                WHERE m.estado = 1 AND c.estado = 1
                ORDER BY m.nombre_maquina, mc.cara, c.nombre
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("❌ ERROR OBTENER MAQUINAS COMBUSTIBLES: " . $e->getMessage());
            return [];
        }
    }
}

// Diagnosticador: Procesar solicitudes AJAX para turnos (CORREGIDO)
if (isset($_POST['turno_action'])) {
    error_log("🔄 SOLICITUD TURNO RECIBIDA: " . $_POST['turno_action']);
    
    // Verificar autenticación
    if (!AuthController::checkAuth()) {
        error_log("🚫 USUARIO NO AUTENTICADO: Intento de acceso a TurnoController");
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'No autenticado']);
        exit;
    }
    
    $user = AuthController::getCurrentUser();
    $turnoController = new TurnoController();
    $response = [];
    
    // Agregar ID de usuario a los datos (CORREGIDO: usar id_usuario)
    $_POST['id_usuario'] = $user['id'];
    
// En la parte del AJAX handler, agregar el caso para cerrar_turno:
    switch ($_POST['turno_action']) {
        case 'abrir_turno':
            $response = $turnoController->abrirTurno($_POST);
            break;
        case 'cerrar_turno':
            // CORREGIDO: Agregar método cerrarTurno
            $response = $turnoController->cerrarTurno($_POST);
            break;
        case 'estado_turno':
            $response = $turnoController->obtenerEstadoTurno($user['id']);
            break;
        default:
            error_log("❌ ACCIÓN TURNO DESCONOCIDA: " . $_POST['turno_action']);
            $response = ['success' => false, 'message' => 'Acción no válida'];
        }
    }
?>