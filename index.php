<?php
// =============================================================================
// CONFIGURACIÓN DE MANEJO DE ERRORES - SISTEMA GASOLINERA
// =============================================================================

// Mostrar errores en desarrollo
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configurar manejo de excepciones no capturadas
set_exception_handler(function($exception) {
    error_log("🚨 EXCEPCIÓN NO CAPTURADA: " . $exception->getMessage());
    http_response_code(500);
    mostrarErrorGasolinera("Error interno del servidor: " . $exception->getMessage());
    exit;
});

// Función para mostrar errores
function mostrarErrorGasolinera($mensaje) {
    echo "<!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Error - Sistema Gasolinera</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                margin: 0;
                padding: 20px;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .error-container {
                background: rgba(255, 255, 255, 0.1);
                padding: 2rem;
                border-radius: 15px;
                backdrop-filter: blur(10px);
                box-shadow: 0 8px 32px rgba(0,0,0,0.3);
                max-width: 600px;
                width: 90%;
            }
            .error-title {
                font-size: 2rem;
                margin-bottom: 1rem;
                text-align: center;
            }
            .error-message {
                background: rgba(0,0,0,0.2);
                padding: 1rem;
                border-radius: 8px;
                margin: 1rem 0;
            }
            .debug-info {
                background: rgba(0,0,0,0.3);
                padding: 1rem;
                border-radius: 8px;
                font-size: 0.9rem;
                margin: 1rem 0;
            }
            a {
                color: #3498db;
                text-decoration: none;
                font-weight: bold;
                margin: 0 10px;
            }
            .actions {
                text-align: center;
                margin-top: 1rem;
            }
        </style>
    </head>
    <body>
        <div class='error-container'>
            <h1 class='error-title'>⛽ Error en el Sistema</h1>
            <div class='error-message'>
                <strong>Descripción:</strong><br>
                " . htmlspecialchars($mensaje) . "
            </div>
            <div class='debug-info'>
                <strong>Información para desarrollo:</strong><br>
                • Archivo: " . ($_SERVER['SCRIPT_FILENAME'] ?? 'N/A') . "<br>
                • URL: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "<br>
                • Hora: " . date('Y-m-d H:i:s') . "
            </div>
            <div class='actions'>
                <a href='?page=login'>🔐 Intentar Login</a>
                <a href='javascript:history.back()'>↩️ Volver</a>
            </div>
        </div>
    </body>
    </html>";
}

// =============================================================================
// INICIALIZACIÓN DE LA APLICACIÓN
// =============================================================================

try {
    session_start();
    
    // Configuración de rutas
    define('ROOT_PATH', __DIR__);
    define('APP_PATH', ROOT_PATH . '/app');
    define('PUBLIC_PATH', ROOT_PATH . '/public');
    
    error_log("🚀 INICIANDO SISTEMA - ROOT_PATH: " . ROOT_PATH);
    
    // Función helper para rutas seguras
    function getAppPath($path) {
        return APP_PATH . '/' . str_replace('/', '/', $path);
    }
    
    // Función para crear estructura si no existe
    function crearEstructuraSiFalta() {
        $estructuras = [
            'app/models/',
            'app/controllers/', 
            'app/config/',
            'app/views/auth/',
            'app/views/user/',
            'app/views/admin/',
            'app/views/error/',
            'app/views/includes/user/',
            'app/views/includes/admin/'
        ];
        
        foreach ($estructuras as $dir) {
            $fullPath = ROOT_PATH . '/' . $dir;
            if (!is_dir($fullPath)) {
                if (mkdir($fullPath, 0755, true)) {
                    error_log("✅ DIRECTORIO CREADO: " . $fullPath);
                }
            }
        }
    }
    
    // Crear estructura si falta
    crearEstructuraSiFalta();

} catch (Exception $e) {
    mostrarErrorGasolinera("❌ Error de inicialización: " . $e->getMessage());
    exit;
}

// =============================================================================
// AUTOCARGADOR DE CLASES FLEXIBLE
// =============================================================================

spl_autoload_register(function($className) {
    $directories = [
        'app/models/',
        'app/controllers/',
        'app/config/'
    ];
    
    $className = str_replace('\\', '/', $className);
    
    foreach ($directories as $directory) {
        $file = ROOT_PATH . '/' . $directory . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
    
    error_log("⚠️ Clase no encontrada: $className");
});

// =============================================================================
// MANEJO DE RUTAS PRINCIPAL
// =============================================================================

try {
    // Determinar qué página mostrar
    $page = $_GET['page'] ?? 'login';
    $page = preg_replace('/[^a-zA-Z0-9_]/', '', $page);
    
    // Páginas permitidas
    $allowed_pages = ['login', 'register'];
    
    if (!in_array($page, $allowed_pages)) {
        $page = 'login';
    }
    
    // Verificar autenticación - redirigir si ya está logueado
    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
        $role = $_SESSION['user_role'] ?? 'user';
        if ($role === 'admin') {
            header("Location: app/views/admin/dashboard.php");
        } else {
            header("Location: app/views/user/dashboard.php");
        }
        exit;
    }
    
    // Cargar página solicitada
    $pageFile = getAppPath("views/auth/{$page}.php");
    
    if (!file_exists($pageFile)) {
        mostrarErrorGasolinera("Página no encontrada: '{$page}.php'");
        exit;
    }
    
    require_once $pageFile;
    
} catch (Exception $e) {
    mostrarErrorGasolinera("Error en el manejo de rutas: " . $e->getMessage());
    exit;
}

error_log("✅ SISTEMA - Ejecución completada para página: $page");
?>