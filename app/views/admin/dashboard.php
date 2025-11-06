<?php
// =============================================================================
// DASHBOARD ADMIN - SISTEMA GASOLINERA
// =============================================================================

declare(strict_types=1);
session_start();

// -----------------------------------------------------------------------------
// VERIFICACIÓN DE SESIÓN Y ROL
// -----------------------------------------------------------------------------
if (empty($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../../?page=login');
    exit;
}

// -----------------------------------------------------------------------------


// -----------------------------------------------------------------------------
// FUNCIÓN DE ERROR ESTÉTICO
// -----------------------------------------------------------------------------
function mostrarErrorGasolinera(string $mensaje): void {
    echo "<!DOCTYPE html>
    <html lang='es'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Error - Panel Admin</title>
        <style>
            body {
                font-family: 'Segoe UI', sans-serif;
                background: linear-gradient(135deg, #2b5876, #4e4376);
                color: #fff;
                margin: 0;
                padding: 0;
                height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .error-box {
                background: rgba(255,255,255,0.1);
                padding: 2rem;
                border-radius: 15px;
                text-align: center;
                backdrop-filter: blur(10px);
                box-shadow: 0 8px 30px rgba(0,0,0,0.3);
                width: 90%;
                max-width: 600px;
            }
            h1 { font-size: 1.8rem; margin-bottom: 1rem; }
            p { margin-bottom: 1rem; }
            a {
                color: #fff;
                text-decoration: none;
                font-weight: bold;
                display: inline-block;
                margin-top: 1rem;
                background: rgba(255,255,255,0.2);
                padding: 0.5rem 1rem;
                border-radius: 10px;
                transition: background 0.2s;
            }
            a:hover { background: rgba(255,255,255,0.4); }
        </style>
    </head>
    <body>
        <div class='error-box'>
            <h1>⛽ Error en el Panel de Administración</h1>
            <p>$mensaje</p>
            <a href='/index.php?page=login'>🔐 Volver al inicio</a>

        </div>
    </body>
    </html>";
    exit;
}

// -----------------------------------------------------------------------------
// MANEJO DE EXCEPCIONES GLOBALES
// -----------------------------------------------------------------------------
set_exception_handler(function(Throwable $e) {
    error_log("❌ ERROR EN DASHBOARD ADMIN: " . $e->getMessage());
    mostrarErrorGasolinera("Error al cargar el panel: " . htmlspecialchars($e->getMessage()));
});
// -----------------------------------------------------------------------------
// CONFIGURACIÓN DE ENTORNO Y RUTAS BASE
// -----------------------------------------------------------------------------
define('ROOT_PATH', $_SERVER['DOCUMENT_ROOT']);
define('APP_PATH', ROOT_PATH . '/app');

// -----------------------------------------------------------------------------
// CARGA DE DEPENDENCIAS
// -----------------------------------------------------------------------------
$archivos = [
    APP_PATH . '/config/database.php',
    APP_PATH . '/controllers/AuthController.php',
    APP_PATH . '/controllers/AdminController.php'
];

foreach ($archivos as $archivo) {
    if (!file_exists($archivo)) {
        mostrarErrorGasolinera("Archivo requerido no encontrado: <strong>" . $archivo . "</strong>");
    }
    require_once $archivo;
}

// -----------------------------------------------------------------------------
// CONEXIÓN A BASE DE DATOS E INICIALIZACIÓN DE CONTROLADORES
// -----------------------------------------------------------------------------
$database = new Database();
$db = $database->getConnection();

$adminController = new AdminController($db);

// -----------------------------------------------------------------------------
// OBTENCIÓN DE ESTADÍSTICAS
// -----------------------------------------------------------------------------
try {
    $estadisticas = $adminController->obtenerEstadisticas();
} catch (Exception $e) {
    error_log("⚠️ Error al obtener estadísticas: " . $e->getMessage());
    mostrarErrorGasolinera("No se pudieron cargar las estadísticas del sistema.");
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistema Gasolinera</title>
    <link rel="stylesheet" href="../../../public/css/admin.css">
</head>
<body>
    <?php include '../includes/admin/header_admin.php'; ?>
    
    <div class="dashboard-container">
        <h1>👨‍💼 Panel de Administración</h1>
        <p>Bienvenido, <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
        
        <!-- Estadísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>👥 Usuarios Activos</h3>
                <div class="stat-number"><?php echo $estadisticas['data']['total_usuarios'] ?? 0; ?></div>
            </div>
            
            <div class="stat-card">
                <h3>⛽ Combustibles</h3>
                <div class="stat-number"><?php echo $estadisticas['data']['total_combustibles'] ?? 0; ?></div>
            </div>
            
            <div class="stat-card">
                <h3>🟢 Turnos Abiertos</h3>
                <div class="stat-number"><?php echo $estadisticas['data']['turnos_abiertos'] ?? 0; ?></div>
            </div>
            
            <div class="stat-card">
                <h3>💰 Ventas Hoy</h3>
                <div class="stat-number">S/ <?php echo number_format($estadisticas['data']['ventas_hoy'] ?? 0, 2); ?></div>
            </div>
        </div>

        <!-- Acciones Rápidas -->
        <div class="quick-actions">
            <h2>Acciones Rápidas</h2>
            <div class="actions-grid">
                <a href="usuarios.php" class="action-card">
                    <h3>👥 Gestionar Usuarios</h3>
                    <p>Crear, editar y eliminar usuarios del sistema</p>
                </a>
                
                <a href="combustibles.php" class="action-card">
                    <h3>⛽ Gestionar Combustibles</h3>
                    <p>Administrar tipos de combustible y precios</p>
                </a>
                
                <a href="reportes.php" class="action-card">
                    <h3>📊 Ver Reportes</h3>
                    <p>Generar reportes y exportar datos</p>
                </a>
            </div>
        </div>

        <!-- Turnos Recientes -->
        <div class="recent-section">
            <h2>📋 Turnos Recientes</h2>
            <div id="turnosRecientes">
                <div class="loading">Cargando turnos recientes...</div>
            </div>
        </div>
    </div>

    <script>
    // Cargar turnos recientes
    document.addEventListener('DOMContentLoaded', function() {
        cargarTurnosRecientes();
    });

    function cargarTurnosRecientes() {
        const formData = new FormData();
        formData.append('reporte_action', 'generar_reporte');
        formData.append('fecha_inicio', '<?php echo date('Y-m-d'); ?>');
        formData.append('fecha_fin', '<?php echo date('Y-m-d'); ?>');
        formData.append('tipo_reporte', 'diario');
        
        fetch('../../controllers/ReporteController.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data.length > 0) {
                mostrarTurnosRecientes(data.data);
            } else {
                document.getElementById('turnosRecientes').innerHTML = 
                    '<div class="alert info">No hay turnos hoy.</div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('turnosRecientes').innerHTML = 
                '<div class="alert error">Error al cargar turnos.</div>';
        });
    }

    function mostrarTurnosRecientes(turnos) {
        let html = '<div class="table-container"><table class="data-table">';
        html += '<thead><tr><th>Usuario</th><th>Turno</th><th>Efectivo</th><th>Yape</th><th>Total</th><th>Diferencia</th></tr></thead><tbody>';
        
        turnos.forEach(turno => {
            const diferenciaClass = turno.diferencia != 0 ? 'difference-warning' : 'difference-ok';
            html += `
                <tr>
                    <td>${turno.nombre_user}</td>
                    <td>${turno.turno}</td>
                    <td>S/ ${parseFloat(turno.total_efectivo).toFixed(2)}</td>
                    <td>S/ ${parseFloat(turno.total_yape).toFixed(2)}</td>
                    <td>S/ ${parseFloat(turno.total_general).toFixed(2)}</td>
                    <td class="${diferenciaClass}">S/ ${parseFloat(turno.diferencia).toFixed(2)}</td>
                </tr>
            `;
        });
        
        html += '</tbody></table></div>';
        document.getElementById('turnosRecientes').innerHTML = html;
    }
    </script>
</body>
</html>