<?php
require_once __DIR__ . '/../config/database.php';

require_once '../models/Usuario.php';
require_once '../models/Combustible.php';
require_once '../models/Reporte.php';

class AdminController {
    private $db;
    private $usuario;
    private $combustible;
    private $reporte;
    
    public function __construct() {
        error_log("🔧 ADMIN CONTROLLER: Inicializando controlador de administración");
        $database = new Database();
        $this->db = $database->getConnection();
        $this->usuario = new Usuario($this->db);
        $this->combustible = new Combustible($this->db);
        $this->reporte = new Reporte($this->db);
    }
    
    // Diagnosticador: Gestión de usuarios
    public function gestionarUsuarios($action, $data = null) {
        try {
            error_log("👥 GESTIÓN USUARIOS: Acción - " . $action);
            
            switch ($action) {
                case 'listar':
                    $usuarios = $this->usuario->leer();
                    error_log("📋 LISTADO USUARIOS: " . count($usuarios) . " usuarios obtenidos");
                    return ['success' => true, 'data' => $usuarios];
                    
                case 'crear':
                    return $this->crearUsuario($data);
                    
                case 'editar':
                    return $this->editarUsuario($data);
                    
                case 'eliminar':
                    return $this->eliminarUsuario($data['id_user']);
                    
                case 'cambiar_estado':
                    return $this->cambiarEstadoUsuario($data['id_user'], $data['estado']);
                    
                default:
                    error_log("❌ ACCIÓN USUARIO DESCONOCIDA: " . $action);
                    return ['success' => false, 'message' => 'Acción no válida'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR GESTIÓN USUARIOS: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno del sistema'];
        }
    }
    
    // Diagnosticador: Crear usuario
    private function crearUsuario($data) {
        try {
            error_log("➕ CREANDO USUARIO: " . $data['email_user']);
            
            // Verificar email único
            $usuarioExistente = $this->usuario->buscarPorEmail($data['email_user']);
            if ($usuarioExistente) {
                error_log("❌ EMAIL DUPLICADO: " . $data['email_user']);
                return ['success' => false, 'message' => 'El email ya está registrado'];
            }
            
            // Crear en datos_user
            $query_datos = "INSERT INTO datos_user (usuario, contrasena, rol) VALUES (:usuario, :contrasena, :rol)";
            $stmt_datos = $this->db->prepare($query_datos);
            $stmt_datos->bindParam(":usuario", $data['nombre_user']);
            $stmt_datos->bindParam(":contrasena", $data['contrasena']);
            $stmt_datos->bindParam(":rol", $data['rol']);
            
            if (!$stmt_datos->execute()) {
                error_log("❌ ERROR CREAR DATOS_USER");
                return ['success' => false, 'message' => 'Error al crear credenciales'];
            }
            
            $id_datos_user = $this->db->lastInsertId();
            
            // Crear usuario
            $this->usuario->nombre_user = $data['nombre_user'];
            $this->usuario->email_user = $data['email_user'];
            $this->usuario->estado = $data['estado'] ?? true;
            $this->usuario->id_contrasena = $id_datos_user;
            
            if ($this->usuario->crear()) {
                error_log("✅ USUARIO CREADO EXITOSAMENTE: ID " . $this->usuario->id_user);
                return ['success' => true, 'message' => 'Usuario creado exitosamente'];
            } else {
                error_log("❌ ERROR CREAR USUARIO");
                return ['success' => false, 'message' => 'Error al crear usuario'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR CREAR USUARIO: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al crear usuario'];
        }
    }
    
    // Diagnosticador: Editar usuario
    private function editarUsuario($data) {
        try {
            error_log("✏️ EDITANDO USUARIO: ID " . $data['id_user']);
            
            $this->usuario->id_user = $data['id_user'];
            $this->usuario->nombre_user = $data['nombre_user'];
            $this->usuario->email_user = $data['email_user'];
            $this->usuario->estado = $data['estado'];
            
            if ($this->usuario->actualizar()) {
                // Actualizar rol en datos_user si es necesario
                if (isset($data['rol'])) {
                    $query_rol = "UPDATE datos_user SET rol = :rol WHERE id_datos_user = :id_datos_user";
                    $stmt_rol = $this->db->prepare($query_rol);
                    $stmt_rol->bindParam(":rol", $data['rol']);
                    $stmt_rol->bindParam(":id_datos_user", $data['id_datos_user']);
                    $stmt_rol->execute();
                }
                
                error_log("✅ USUARIO ACTUALIZADO: ID " . $data['id_user']);
                return ['success' => true, 'message' => 'Usuario actualizado exitosamente'];
            } else {
                error_log("❌ ERROR ACTUALIZAR USUARIO");
                return ['success' => false, 'message' => 'Error al actualizar usuario'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR EDITAR USUARIO: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al editar usuario'];
        }
    }
    
    // Diagnosticador: Eliminar usuario
    private function eliminarUsuario($id_user) {
        try {
            error_log("🗑️ ELIMINANDO USUARIO: ID " . $id_user);
            
            $this->usuario->id_user = $id_user;
            
            if ($this->usuario->eliminar()) {
                error_log("✅ USUARIO ELIMINADO: ID " . $id_user);
                return ['success' => true, 'message' => 'Usuario eliminado exitosamente'];
            } else {
                error_log("❌ ERROR ELIMINAR USUARIO");
                return ['success' => false, 'message' => 'Error al eliminar usuario'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR ELIMINAR USUARIO: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al eliminar usuario'];
        }
    }
    
    // Diagnosticador: Cambiar estado de usuario
    private function cambiarEstadoUsuario($id_user, $estado) {
        try {
            error_log("🔄 CAMBIANDO ESTADO USUARIO: ID " . $id_user . " - Estado: " . ($estado ? 'Activo' : 'Inactivo'));
            
            $query = "UPDATE usuario SET estado = :estado WHERE id_user = :id_user";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":estado", $estado, PDO::PARAM_BOOL);
            $stmt->bindParam(":id_user", $id_user);
            
            if ($stmt->execute()) {
                error_log("✅ ESTADO USUARIO ACTUALIZADO: ID " . $id_user);
                return ['success' => true, 'message' => 'Estado actualizado exitosamente'];
            } else {
                error_log("❌ ERROR CAMBIAR ESTADO USUARIO");
                return ['success' => false, 'message' => 'Error al cambiar estado'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR CAMBIAR ESTADO: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al cambiar estado'];
        }
    }
    
    // Diagnosticador: Gestión de combustibles
    public function gestionarCombustibles($action, $data = null) {
        try {
            error_log("⛽ GESTIÓN COMBUSTIBLES: Acción - " . $action);
            
            switch ($action) {
                case 'listar':
                    $combustibles = $this->combustible->leer();
                    error_log("📋 LISTADO COMBUSTIBLES: " . count($combustibles) . " combustibles obtenidos");
                    return ['success' => true, 'data' => $combustibles];
                    
                case 'crear':
                    return $this->crearCombustible($data);
                    
                case 'editar':
                    return $this->editarCombustible($data);
                    
                case 'eliminar':
                    return $this->eliminarCombustible($data['id_combustible']);
                    
                case 'obtener':
                    $combustible = $this->combustible->obtenerPorId($data['id_combustible']);
                    return ['success' => true, 'data' => $combustible];
                    
                default:
                    error_log("❌ ACCIÓN COMBUSTIBLE DESCONOCIDA: " . $action);
                    return ['success' => false, 'message' => 'Acción no válida'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR GESTIÓN COMBUSTIBLES: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno del sistema'];
        }
    }
    
    // Diagnosticador: Crear combustible
    private function crearCombustible($data) {
        try {
            error_log("➕ CREANDO COMBUSTIBLE: " . $data['combus_nombre']);
            
            // Primero crear precio
            $query_precio = "INSERT INTO precio_combustible (precio) VALUES (:precio)";
            $stmt_precio = $this->db->prepare($query_precio);
            $stmt_precio->bindParam(":precio", $data['precio_actual']);
            
            if (!$stmt_precio->execute()) {
                error_log("❌ ERROR CREAR PRECIO");
                return ['success' => false, 'message' => 'Error al crear precio'];
            }
            
            $id_precio = $this->db->lastInsertId();
            
            // Crear combustible
            $this->combustible->combus_nombre = $data['combus_nombre'];
            $this->combustible->octanaje = $data['octanaje'];
            $this->combustible->tipo = $data['tipo'];
            $this->combustible->id_precio = $id_precio;
            
            if ($this->combustible->crear()) {
                error_log("✅ COMBUSTIBLE CREADO EXITOSAMENTE: ID " . $this->combustible->id_combustible);
                return ['success' => true, 'message' => 'Combustible creado exitosamente'];
            } else {
                error_log("❌ ERROR CREAR COMBUSTIBLE");
                return ['success' => false, 'message' => 'Error al crear combustible'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR CREAR COMBUSTIBLE: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al crear combustible'];
        }
    }
    
    // Diagnosticador: Editar combustible
    private function editarCombustible($data) {
        try {
            error_log("✏️ EDITANDO COMBUSTIBLE: ID " . $data['id_combustible']);
            
            $this->combustible->id_combustible = $data['id_combustible'];
            $this->combustible->combus_nombre = $data['combus_nombre'];
            $this->combustible->octanaje = $data['octanaje'];
            $this->combustible->tipo = $data['tipo'];
            $this->combustible->id_precio = $data['id_precio'];
            
            if ($this->combustible->actualizar()) {
                error_log("✅ COMBUSTIBLE ACTUALIZADO: ID " . $data['id_combustible']);
                return ['success' => true, 'message' => 'Combustible actualizado exitosamente'];
            } else {
                error_log("❌ ERROR ACTUALIZAR COMBUSTIBLE");
                return ['success' => false, 'message' => 'Error al actualizar combustible'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR EDITAR COMBUSTIBLE: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al editar combustible'];
        }
    }
    
    // Diagnosticador: Eliminar combustible
    private function eliminarCombustible($id_combustible) {
        try {
            error_log("🗑️ ELIMINANDO COMBUSTIBLE: ID " . $id_combustible);
            
            $this->combustible->id_combustible = $id_combustible;
            
            if ($this->combustible->eliminar()) {
                error_log("✅ COMBUSTIBLE ELIMINADO: ID " . $id_combustible);
                return ['success' => true, 'message' => 'Combustible eliminado exitosamente'];
            } else {
                error_log("❌ ERROR ELIMINAR COMBUSTIBLE");
                return ['success' => false, 'message' => 'Error al eliminar combustible'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR ELIMINAR COMBUSTIBLE: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al eliminar combustible'];
        }
    }
    
    // Diagnosticador: Obtener estadísticas del dashboard
    public function obtenerEstadisticas() {
        try {
            error_log("📊 OBTENIENDO ESTADÍSTICAS DASHBOARD");
            
            $estadisticas = [];
            
            // Total de usuarios
            $query_usuarios = "SELECT COUNT(*) as total FROM usuario WHERE estado = 1";
            $stmt_usuarios = $this->db->prepare($query_usuarios);
            $stmt_usuarios->execute();
            $estadisticas['total_usuarios'] = $stmt_usuarios->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Total de combustibles
            $query_combustibles = "SELECT COUNT(*) as total FROM combustibles";
            $stmt_combustibles = $this->db->prepare($query_combustibles);
            $stmt_combustibles->execute();
            $estadisticas['total_combustibles'] = $stmt_combustibles->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Turnos abiertos hoy
            $query_turnos = "SELECT COUNT(DISTINCT id_user) as total 
                           FROM apertura_cierre_galones 
                           WHERE fecha = CURDATE() 
                           AND tipo = 'apertura' 
                           AND id_user NOT IN (
                               SELECT DISTINCT id_user 
                               FROM apertura_cierre_galones 
                               WHERE fecha = CURDATE() 
                               AND tipo = 'cierre'
                           )";
            $stmt_turnos = $this->db->prepare($query_turnos);
            $stmt_turnos->execute();
            $estadisticas['turnos_abiertos'] = $stmt_turnos->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Ventas del día
            $query_ventas = "SELECT COALESCE(SUM(total_general), 0) as total 
                           FROM resumen_caja_diaria 
                           WHERE fecha = CURDATE()";
            $stmt_ventas = $this->db->prepare($query_ventas);
            $stmt_ventas->execute();
            $estadisticas['ventas_hoy'] = $stmt_ventas->fetch(PDO::FETCH_ASSOC)['total'];
            
            error_log("📈 ESTADÍSTICAS OBTENIDAS: " . json_encode($estadisticas));
            
            return ['success' => true, 'data' => $estadisticas];
            
        } catch (Exception $e) {
            error_log("❌ ERROR OBTENER ESTADÍSTICAS: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al obtener estadísticas'];
        }
    }
}

// Diagnosticador: Procesar solicitudes AJAX para admin
if (isset($_POST['admin_action'])) {
    error_log("🔄 SOLICITUD ADMIN RECIBIDA: " . $_POST['admin_action']);
    
    // Verificar autenticación y rol
    if (!AuthController::checkAuth('admin')) {
        error_log("🚫 ACCESO DENEGADO: Intento de acceso no autorizado a AdminController");
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        exit;
    }
    
    $adminController = new AdminController();
    $response = [];
    
    switch ($_POST['admin_action']) {
        case 'listar_usuarios':
            $response = $adminController->gestionarUsuarios('listar');
            break;
        case 'crear_usuario':
            $response = $adminController->gestionarUsuarios('crear', $_POST);
            break;
        case 'editar_usuario':
            $response = $adminController->gestionarUsuarios('editar', $_POST);
            break;
        case 'eliminar_usuario':
            $response = $adminController->gestionarUsuarios('eliminar', $_POST);
            break;
        case 'cambiar_estado_usuario':
            $response = $adminController->gestionarUsuarios('cambiar_estado', $_POST);
            break;
        case 'listar_combustibles':
            $response = $adminController->gestionarCombustibles('listar');
            break;
        case 'crear_combustible':
            $response = $adminController->gestionarCombustibles('crear', $_POST);
            break;
        case 'editar_combustible':
            $response = $adminController->gestionarCombustibles('editar', $_POST);
            break;
        case 'eliminar_combustible':
            $response = $adminController->gestionarCombustibles('eliminar', $_POST);
            break;
        case 'obtener_combustible':
            $response = $adminController->gestionarCombustibles('obtener', $_POST);
            break;
        case 'obtener_estadisticas':
            $response = $adminController->obtenerEstadisticas();
            break;
        default:
            error_log("❌ ACCIÓN ADMIN DESCONOCIDA: " . $_POST['admin_action']);
            $response = ['success' => false, 'message' => 'Acción no válida'];
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>