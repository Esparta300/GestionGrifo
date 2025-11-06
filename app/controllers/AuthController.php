
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Usuario.php';

class AuthController {
    private $db;
    private $usuario;
    
    public function __construct() {
        error_log("🔧 AUTH CONTROLLER: Inicializando controlador de autenticación");
        $database = new Database();
        $this->db = $database->getConnection();
        $this->usuario = new Usuario($this->db);
    }
    
    // Diagnosticador: Procesar login con nombre y contraseña
    public function login() {
        try {
            error_log("🔐 PROCESANDO LOGIN: Iniciando autenticación");
            
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                error_log("⚠️ MÉTODO NO PERMITIDO: Se esperaba POST");
                return ['success' => false, 'message' => 'Método no permitido'];
            }
            
            $nombre = trim($_POST['nombre']);
            $password = $_POST['password'];
            
            error_log("📧 DATOS LOGIN: Nombre: " . $nombre);
            
            if (empty($nombre) || empty($password)) {
                error_log("❌ DATOS VACÍOS: Nombre o contraseña vacíos");
                return ['success' => false, 'message' => 'Nombre y contraseña son requeridos'];
            }
            
            // Buscar usuario por nombre
            $usuario = $this->usuario->buscarPorNombre($nombre);
            
            if (!$usuario) {
                error_log("❌ USUARIO NO ENCONTRADO: " . $nombre);
                return ['success' => false, 'message' => 'Usuario no encontrado'];
            }
            
            // Verificar contraseña (en producción usar password_verify)
            if ($password !== $usuario['contrasena']) {
                error_log("❌ CONTRASEÑA INCORRECTA: Para usuario " . $nombre);
                return ['success' => false, 'message' => 'Contraseña incorrecta'];
            }
            
            // Verificar estado
            if (!$usuario['estado']) {
                error_log("❌ USUARIO INACTIVO: " . $nombre);
                return ['success' => false, 'message' => 'Usuario inactivo'];
            }
            
            // Crear sesión
            $_SESSION['user_id'] = $usuario['id_usuario'];
            $_SESSION['user_name'] = $usuario['nombre_user'];
            $_SESSION['user_apellido'] = $usuario['apellido'];
            $_SESSION['user_celular'] = $usuario['celular'];
            $_SESSION['user_role'] = $usuario['rol'];
            $_SESSION['logged_in'] = true;
            
            error_log("✅ LOGIN EXITOSO: Usuario " . $nombre . " - Rol: " . $usuario['rol']);
            
            // Determinar redirección según el rol
            $redirectUrl = '';
            switch ($usuario['rol']) {
                case 'usuario':
                    $redirectUrl = '../../../app/views/user/dashboard.php';
                    break;
                case 'admin':
                    $redirectUrl = '../../../app/views/admin/dashboard.php';
                    break;
                default:
                    error_log("⚠️ ROL DESCONOCIDO: " . $usuario['rol'] . " para usuario " . $nombre);
                    return [
                        'success' => false, 
                        'message' => 'Rol de usuario desconocido. Contacte al administrador.'
                    ];
            }
            
            return [
                'success' => true, 
                'message' => 'Login exitoso', 
                'role' => $usuario['rol'],
                'redirect' => $redirectUrl
            ];
            
        } catch (Exception $e) {
            error_log("❌ ERROR CRÍTICO LOGIN: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno del sistema: ' . $e->getMessage()];
        }
    }
    
    // Diagnosticador: Procesar registro
    public function register() {
        try {
            error_log("📝 PROCESANDO REGISTRO: Iniciando registro de usuario");
            
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                error_log("⚠️ MÉTODO NO PERMITIDO: Se esperaba POST");
                return ['success' => false, 'message' => 'Método no permitido'];
            }
            
            $nombre = trim($_POST['nombre']);
            $apellido = trim($_POST['apellido']);
            $celular = trim($_POST['celular']);
            $password = $_POST['password'];
            $confirm_password = $_POST['confirm_password'];
            $rol = $_POST['rol'] ?? 'usuario';
            
            error_log("📋 DATOS REGISTRO: Nombre: " . $nombre . " - Apellido: " . $apellido . " - Celular: " . $celular . " - Rol: " . $rol);
            
            // Validaciones
            if (empty($nombre) || empty($apellido) || empty($celular) || empty($password)) {
                error_log("❌ DATOS VACÍOS: Campos requeridos faltantes");
                return ['success' => false, 'message' => 'Todos los campos son requeridos'];
            }
            
            if ($password !== $confirm_password) {
                error_log("❌ CONTRASEÑAS NO COINCIDEN");
                return ['success' => false, 'message' => 'Las contraseñas no coinciden'];
            }
            
            if (strlen($password) < 6) {
                error_log("❌ CONTRASEÑA DEMASIADO CORTA");
                return ['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres'];
            }
            
            // Verificar si el celular ya existe
            $usuarioExistente = $this->usuario->buscarPorCelular($celular);
            if ($usuarioExistente) {
                error_log("❌ CELULAR YA REGISTRADO: " . $celular);
                return ['success' => false, 'message' => 'El celular ya está registrado'];
            }
            
            // Crear en datos_user primero
            $query_datos = "INSERT INTO datos_user (usuario, contrasena, rol) VALUES (:usuario, :contrasena, :rol)";
            $stmt_datos = $this->db->prepare($query_datos);
            $stmt_datos->bindParam(":usuario", $nombre);
            $stmt_datos->bindParam(":contrasena", $password);
            $stmt_datos->bindParam(":rol", $rol);
            
            if (!$stmt_datos->execute()) {
                error_log("❌ ERROR CREAR DATOS_USER");
                return ['success' => false, 'message' => 'Error al crear credenciales de usuario'];
            }
            
            $id_datos_user = $this->db->lastInsertId();
            
            // Crear en usuario
            $this->usuario->nombre_user = $nombre;
            $this->usuario->apellido = $apellido;
            $this->usuario->celular = $celular;
            $this->usuario->estado = true;
            $this->usuario->id_contrasena = $id_datos_user;
            
            if ($this->usuario->crear()) {
                error_log("✅ REGISTRO EXITOSO: Usuario " . $nombre . " " . $apellido . " creado con ID " . $this->usuario->id_usuario);
                return ['success' => true, 'message' => 'Usuario registrado exitosamente'];
            } else {
                error_log("❌ ERROR CREAR USUARIO");
                return ['success' => false, 'message' => 'Error al crear usuario'];
            }
            
        } catch (Exception $e) {
            error_log("❌ ERROR CRÍTICO REGISTRO: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno del sistema'];
        }
    }
    
    // Diagnosticador: Cerrar sesión
    public function logout() {
        try {
            error_log("🚪 PROCESANDO LOGOUT: Usuario " . ($_SESSION['user_name'] ?? 'Desconocido'));
            
            session_destroy();
            session_start();
            session_regenerate_id(true);
            
            error_log("✅ LOGOUT EXITOSO");
            
            return ['success' => true, 'message' => 'Sesión cerrada exitosamente'];
            
        } catch (Exception $e) {
            error_log("❌ ERROR LOGOUT: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al cerrar sesión'];
        }
    }
    
    // Diagnosticador: Verificar autenticación
    public static function checkAuth($required_role = null) {
        try {
            if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
                error_log("🔒 USUARIO NO AUTENTICADO: Redirigiendo a login");
                return false;
            }
            
            if ($required_role && $_SESSION['user_role'] !== $required_role) {
                error_log("🚫 PERMISO DENEGADO: Usuario " . $_SESSION['user_name'] . " intentó acceder a recurso de " . $required_role);
                return false;
            }
            
            error_log("🔓 USUARIO AUTENTICADO: " . $_SESSION['user_name'] . " - Rol: " . $_SESSION['user_role']);
            return true;
            
        } catch (Exception $e) {
            error_log("❌ ERROR VERIFICAR AUTENTICACIÓN: " . $e->getMessage());
            return false;
        }
    }
    
    // Diagnosticador: Obtener datos de usuario actual
    public static function getCurrentUser() {
        try {
            if (!self::checkAuth()) {
                return null;
            }
            
            return [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'],
                'apellido' => $_SESSION['user_apellido'],
                'celular' => $_SESSION['user_celular'],
                'role' => $_SESSION['user_role']
            ];
            
        } catch (Exception $e) {
            error_log("❌ ERROR OBTENER USUARIO ACTUAL: " . $e->getMessage());
            return null;
        }
    }
}

// Diagnosticador: Procesar solicitudes AJAX
if (isset($_POST['action'])) {
    error_log("🔄 SOLICITUD AUTH RECIBIDA: " . $_POST['action']);
    
    $authController = new AuthController();
    $response = [];
    
    switch ($_POST['action']) {
        case 'login':
            $response = $authController->login();
            break;
        case 'register':
            $response = $authController->register();
            break;
        case 'logout':
            $response = $authController->logout();
            break;
        default:
            error_log("❌ ACCIÓN DESCONOCIDA: " . $_POST['action']);
            $response = ['success' => false, 'message' => 'Acción no válida'];
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>