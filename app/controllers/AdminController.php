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
    
    // CORREGIDO: Gestión de usuarios con nueva estructura
    public function gestionarUsuarios($action, $data = null) {
        try {
            error_log("👥 GESTIÓN USUARIOS: Acción - " . $action);
            
            switch ($action) {
                case 'listar':
                    // CORREGIDO: Consulta uniendo usuarios con datos_user
                    $query = "
                        SELECT u.*, du.usuario, du.rol, du.id_datos_user 
                        FROM usuarios u 
                        JOIN datos_user du ON u.id_contrasena = du.id_datos_user
                    ";
                    $stmt = $this->db->prepare($query);
                    $stmt->execute();
                    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    error_log("📋 LISTADO USUARIOS: " . count($usuarios) . " usuarios obtenidos");
                    return ['success' => true, 'data' => $usuarios];
                    
                case 'crear':
                    return $this->crearUsuario($data);
                    
                case 'editar':
                    return $this->editarUsuario($data);
                    
                case 'eliminar':
                    return $this->eliminarUsuario($data['id_usuario']);
                    
                case 'cambiar_estado':
                    return $this->cambiarEstadoUsuario($data['id_usuario'], $data['estado']);
                    
                default:
                    error_log("❌ ACCIÓN USUARIO DESCONOCIDA: " . $action);
                    return ['success' => false, 'message' => 'Acción no válida'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR GESTIÓN USUARIOS: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno del sistema'];
        }
    }
    
    // CORREGIDO: Crear usuario con nueva estructura
    private function crearUsuario($data) {
        try {
            error_log("➕ CREANDO USUARIO: " . $data['nombre_user']);
            
            // Verificar celular único
            $query_celular = "SELECT id_usuario FROM usuarios WHERE celular = :celular";
            $stmt_celular = $this->db->prepare($query_celular);
            $stmt_celular->bindParam(":celular", $data['celular']);
            $stmt_celular->execute();
            
            if ($stmt_celular->fetch()) {
                error_log("❌ CELULAR DUPLICADO: " . $data['celular']);
                return ['success' => false, 'message' => 'El celular ya está registrado'];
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
            
            // Crear en usuarios
            $query_usuario = "
                INSERT INTO usuarios (nombre_user, apellido, celular, estado, id_contrasena) 
                VALUES (:nombre_user, :apellido, :celular, :estado, :id_contrasena)
            ";
            $stmt_usuario = $this->db->prepare($query_usuario);
            $stmt_usuario->bindParam(":nombre_user", $data['nombre_user']);
            $stmt_usuario->bindParam(":apellido", $data['apellido']);
            $stmt_usuario->bindParam(":celular", $data['celular']);
            $estado = isset($data['estado']) ? $data['estado'] : true;
            $stmt_usuario->bindParam(":estado", $estado, PDO::PARAM_BOOL);
            $stmt_usuario->bindParam(":id_contrasena", $id_datos_user);
            
            if ($stmt_usuario->execute()) {
                error_log("✅ USUARIO CREADO EXITOSAMENTE: ID " . $this->db->lastInsertId());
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
    
    // CORREGIDO: Editar usuario con nueva estructura
    private function editarUsuario($data) {
        try {
            error_log("✏️ EDITANDO USUARIO: ID " . $data['id_usuario']);
            
            // Actualizar tabla usuarios
            $query_usuario = "
                UPDATE usuarios 
                SET nombre_user = :nombre_user, apellido = :apellido, celular = :celular, estado = :estado 
                WHERE id_usuario = :id_usuario
            ";
            $stmt_usuario = $this->db->prepare($query_usuario);
            $stmt_usuario->bindParam(":nombre_user", $data['nombre_user']);
            $stmt_usuario->bindParam(":apellido", $data['apellido']);
            $stmt_usuario->bindParam(":celular", $data['celular']);
            $stmt_usuario->bindParam(":estado", $data['estado'], PDO::PARAM_BOOL);
            $stmt_usuario->bindParam(":id_usuario", $data['id_usuario']);
            
            if ($stmt_usuario->execute()) {
                // Actualizar rol en datos_user
                if (isset($data['rol'])) {
                    $query_rol = "UPDATE datos_user SET rol = :rol WHERE id_datos_user = :id_datos_user";
                    $stmt_rol = $this->db->prepare($query_rol);
                    $stmt_rol->bindParam(":rol", $data['rol']);
                    $stmt_rol->bindParam(":id_datos_user", $data['id_datos_user']);
                    $stmt_rol->execute();
                }
                
                error_log("✅ USUARIO ACTUALIZADO: ID " . $data['id_usuario']);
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
    
    // CORREGIDO: Eliminar usuario
    private function eliminarUsuario($id_usuario) {
        try {
            error_log("🗑️ ELIMINANDO USUARIO: ID " . $id_usuario);
            
            // Primero obtener id_contrasena para eliminar de datos_user
            $query_get = "SELECT id_contrasena FROM usuarios WHERE id_usuario = :id_usuario";
            $stmt_get = $this->db->prepare($query_get);
            $stmt_get->bindParam(":id_usuario", $id_usuario);
            $stmt_get->execute();
            $usuario = $stmt_get->fetch(PDO::FETCH_ASSOC);
            
            if (!$usuario) {
                error_log("❌ USUARIO NO ENCONTRADO: ID " . $id_usuario);
                return ['success' => false, 'message' => 'Usuario no encontrado'];
            }
            
            $id_contrasena = $usuario['id_contrasena'];
            
            // Eliminar de usuarios
            $query_delete = "DELETE FROM usuarios WHERE id_usuario = :id_usuario";
            $stmt_delete = $this->db->prepare($query_delete);
            $stmt_delete->bindParam(":id_usuario", $id_usuario);
            
            if ($stmt_delete->execute()) {
                // Eliminar de datos_user
                $query_datos = "DELETE FROM datos_user WHERE id_datos_user = :id_datos_user";
                $stmt_datos = $this->db->prepare($query_datos);
                $stmt_datos->bindParam(":id_datos_user", $id_contrasena);
                $stmt_datos->execute();
                
                error_log("✅ USUARIO ELIMINADO: ID " . $id_usuario);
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
    
    // CORREGIDO: Cambiar estado de usuario
    private function cambiarEstadoUsuario($id_usuario, $estado) {
        try {
            error_log("🔄 CAMBIANDO ESTADO USUARIO: ID " . $id_usuario . " - Estado: " . ($estado ? 'Activo' : 'Inactivo'));
            
            $query = "UPDATE usuarios SET estado = :estado WHERE id_usuario = :id_usuario";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":estado", $estado, PDO::PARAM_BOOL);
            $stmt->bindParam(":id_usuario", $id_usuario);
            
            if ($stmt->execute()) {
                error_log("✅ ESTADO USUARIO ACTUALIZADO: ID " . $id_usuario);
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
    
    // CORREGIDO: Gestión de combustibles con nueva estructura
    public function gestionarCombustibles($action, $data = null) {
        try {
            error_log("⛽ GESTIÓN COMBUSTIBLES: Acción - " . $action);
            
            switch ($action) {
                case 'listar':
                    $query = "SELECT * FROM combustibles WHERE estado = 1";
                    $stmt = $this->db->prepare($query);
                    $stmt->execute();
                    $combustibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    error_log("📋 LISTADO COMBUSTIBLES: " . count($combustibles) . " combustibles obtenidos");
                    return ['success' => true, 'data' => $combustibles];
                    
                case 'crear':
                    return $this->crearCombustible($data);
                    
                case 'editar':
                    return $this->editarCombustible($data);
                    
                case 'eliminar':
                    return $this->eliminarCombustible($data['id_combustible']);
                    
                case 'obtener':
                    return $this->obtenerCombustible($data['id_combustible']);
                    
                case 'cambiar_precio':
                    return $this->cambiarPrecioCombustible($data);
                    
                default:
                    error_log("❌ ACCIÓN COMBUSTIBLE DESCONOCIDA: " . $action);
                    return ['success' => false, 'message' => 'Acción no válida'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR GESTIÓN COMBUSTIBLES: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno del sistema'];
        }
    }
    
    // CORREGIDO: Crear combustible con nueva estructura
    private function crearCombustible($data) {
        try {
            error_log("➕ CREANDO COMBUSTIBLE: " . $data['nombre']);
            
            // Crear combustible directamente (precio incluido en la tabla)
            $query = "
                INSERT INTO combustibles (nombre, octanaje, tipo_medida, precio_actual, estado) 
                VALUES (:nombre, :octanaje, :tipo_medida, :precio_actual, :estado)
            ";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":nombre", $data['nombre']);
            $stmt->bindParam(":octanaje", $data['octanaje']);
            $stmt->bindParam(":tipo_medida", $data['tipo_medida']);
            $stmt->bindParam(":precio_actual", $data['precio_actual']);
            $estado = true;
            $stmt->bindParam(":estado", $estado, PDO::PARAM_BOOL);
            
            if ($stmt->execute()) {
                $id_combustible = $this->db->lastInsertId();
                
                // Registrar en historial de precios
                $this->registrarHistorialPrecio($id_combustible, $data['precio_actual'], $data['id_usuario_cambio']);
                
                error_log("✅ COMBUSTIBLE CREADO EXITOSAMENTE: ID " . $id_combustible);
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
    
    // CORREGIDO: Editar combustible
    private function editarCombustible($data) {
        try {
            error_log("✏️ EDITANDO COMBUSTIBLE: ID " . $data['id_combustible']);
            
            $query = "
                UPDATE combustibles 
                SET nombre = :nombre, octanaje = :octanaje, tipo_medida = :tipo_medida 
                WHERE id_combustible = :id_combustible
            ";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":nombre", $data['nombre']);
            $stmt->bindParam(":octanaje", $data['octanaje']);
            $stmt->bindParam(":tipo_medida", $data['tipo_medida']);
            $stmt->bindParam(":id_combustible", $data['id_combustible']);
            
            if ($stmt->execute()) {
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
    
    // CORREGIDO: Cambiar precio de combustible
    private function cambiarPrecioCombustible($data) {
        try {
            error_log("💰 CAMBIANDO PRECIO COMBUSTIBLE: ID " . $data['id_combustible'] . " - Precio: " . $data['nuevo_precio']);
            
            // Actualizar precio actual
            $query_update = "UPDATE combustibles SET precio_actual = :precio WHERE id_combustible = :id_combustible";
            $stmt_update = $this->db->prepare($query_update);
            $stmt_update->bindParam(":precio", $data['nuevo_precio']);
            $stmt_update->bindParam(":id_combustible", $data['id_combustible']);
            
            if ($stmt_update->execute()) {
                // Registrar en historial
                $this->registrarHistorialPrecio($data['id_combustible'], $data['nuevo_precio'], $data['id_usuario_cambio']);
                
                error_log("✅ PRECIO ACTUALIZADO: ID " . $data['id_combustible']);
                return ['success' => true, 'message' => 'Precio actualizado exitosamente'];
            } else {
                error_log("❌ ERROR ACTUALIZAR PRECIO");
                return ['success' => false, 'message' => 'Error al actualizar precio'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR CAMBIAR PRECIO: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al cambiar precio'];
        }
    }
    
    // Registrar en historial de precios
    private function registrarHistorialPrecio($id_combustible, $precio, $id_usuario_cambio) {
        try {
            $query = "
                INSERT INTO historial_precios (id_combustible, precio, id_usuario_cambio) 
                VALUES (:id_combustible, :precio, :id_usuario_cambio)
            ";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":id_combustible", $id_combustible);
            $stmt->bindParam(":precio", $precio);
            $stmt->bindParam(":id_usuario_cambio", $id_usuario_cambio);
            $stmt->execute();
            
            error_log("📝 HISTORIAL PRECIO REGISTRADO: Combustible ID " . $id_combustible);
            
        } catch (Exception $e) {
            error_log("❌ ERROR REGISTRAR HISTORIAL PRECIO: " . $e->getMessage());
        }
    }
    
    // CORREGIDO: Obtener combustible por ID
    private function obtenerCombustible($id_combustible) {
        try {
            $query = "SELECT * FROM combustibles WHERE id_combustible = :id_combustible";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":id_combustible", $id_combustible);
            $stmt->execute();
            $combustible = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return ['success' => true, 'data' => $combustible];
            
        } catch (Exception $e) {
            error_log("❌ ERROR OBTENER COMBUSTIBLE: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al obtener combustible'];
        }
    }
    
    // CORREGIDO: Eliminar combustible (cambiar estado)
    private function eliminarCombustible($id_combustible) {
        try {
            error_log("🗑️ ELIMINANDO COMBUSTIBLE: ID " . $id_combustible);
            
            $query = "UPDATE combustibles SET estado = 0 WHERE id_combustible = :id_combustible";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(":id_combustible", $id_combustible);
            
            if ($stmt->execute()) {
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
    
    // CORREGIDO: Obtener estadísticas con nueva estructura
    public function obtenerEstadisticas() {
        try {
            error_log("📊 OBTENIENDO ESTADÍSTICAS DASHBOARD");
            
            $estadisticas = [];
            
            // Total de usuarios activos
            $query_usuarios = "SELECT COUNT(*) as total FROM usuarios WHERE estado = 1";
            $stmt_usuarios = $this->db->prepare($query_usuarios);
            $stmt_usuarios->execute();
            $estadisticas['total_usuarios'] = $stmt_usuarios->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Total de combustibles activos
            $query_combustibles = "SELECT COUNT(*) as total FROM combustibles WHERE estado = 1";
            $stmt_combustibles = $this->db->prepare($query_combustibles);
            $stmt_combustibles->execute();
            $estadisticas['total_combustibles'] = $stmt_combustibles->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Turnos abiertos hoy
            $query_turnos = "
                SELECT COUNT(*) as total 
                FROM turnos 
                WHERE fecha = CURDATE() 
                AND estado = 'abierto'
            ";
            $stmt_turnos = $this->db->prepare($query_turnos);
            $stmt_turnos->execute();
            $estadisticas['turnos_abiertos'] = $stmt_turnos->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Ventas del día (estimado desde turnos cerrados)
            $query_ventas = "
                SELECT COALESCE(SUM(ct.total_caja), 0) as total 
                FROM caja_turno ct 
                JOIN turnos t ON ct.id_turno = t.id_turno 
                WHERE t.fecha = CURDATE()
            ";
            $stmt_ventas = $this->db->prepare($query_ventas);
            $stmt_ventas->execute();
            $estadisticas['ventas_dia'] = $stmt_ventas->fetch(PDO::FETCH_ASSOC)['total'];
            
            error_log("✅ ESTADÍSTICAS OBTENIDAS: " . json_encode($estadisticas));
            
            return ['success' => true, 'data' => $estadisticas];
            
        } catch (Exception $e) {
            error_log("❌ ERROR OBTENER ESTADÍSTICAS: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al obtener estadísticas'];
        }
    }
}

// CORREGIDO: Procesar solicitudes AJAX para admin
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
        case 'cambiar_precio_combustible':
            $response = $adminController->gestionarCombustibles('cambiar_precio', $_POST);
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