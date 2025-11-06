
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - Sistema Gasolinera</title>
    <link rel="stylesheet" href="../../../public/css/user.css">
    <script src="../../../public/js/user.js"></script>
</head>
<body class="dashboard-body">
    <?php require_once __DIR__ . '/../includes/user/header_user.php'; ?>

    
    <div class="dashboard-container">
        <div class="welcome-section">
            <div class="welcome-card">
                <h1>¡Bienvenido, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 👋</h1>
                <p class="welcome-message">
                    Sistema de Control de Turnos - Estación de Combustibles
                </p>
                
                <div class="status-info">
                    <?php if ($tiene_turno_abierto): ?>
                        <div class="status-message active">
                            <i class="fas fa-check-circle"></i>
                            <span>Tienes un turno activo</span>
                        </div>
                    <?php else: ?>
                        <div class="status-message inactive">
                            <i class="fas fa-info-circle"></i>
                            <span>No tienes un turno activo</span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="main-action">
                    <?php if (!$tiene_turno_abierto): ?>
                        <a href="abrir_turno.php" class="btn-primary btn-large">
                            <i class="fas fa-play-circle"></i>
                            Abrir Turno
                        </a>
                    <?php else: ?>
                        <a href="cerrar_turno.php" class="btn-secondary btn-large">
                            <i class="fas fa-stop-circle"></i>
                            Cerrar Turno
                        </a>
                    <?php endif; ?>
                </div>
                
                <div class="quick-info">
                    <div class="info-item">
                        <i class="fas fa-calendar-day"></i>
                        <span><?php echo date('d/m/Y'); ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-clock"></i>
                        <span id="currentTime"><?php echo date('H:i:s'); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Actualizar hora en tiempo real
        function updateTime() {
            const now = new Date();
            document.getElementById('currentTime').textContent = 
                now.getHours().toString().padStart(2, '0') + ':' + 
                now.getMinutes().toString().padStart(2, '0');
        }
        setInterval(updateTime, 60000);
    </script>
</body>
</html>