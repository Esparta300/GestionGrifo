<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    header('Location: ' . ($_SESSION['user_role'] === 'admin' ? '../admin/dashboard.php' : '../user/dashboard.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema Gasolinera</title>
    <link rel="stylesheet" href="../../public/css/login.css">
</head>
<body>
    <div class="background-overlay"></div>

    <div class="login-container">
        <div class="left-panel">
            <h1>Bienvenido de nuevo</h1>
            <p>Inicia sesión para continuar con tu gestión en el Sistema de Gasolinera.</p>
        </div>

        <div class="right-panel">
            <h2>Iniciar Sesión</h2>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert error"><?php echo htmlspecialchars($_GET['error']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_GET['success'])): ?>
                <div class="alert success"><?php echo htmlspecialchars($_GET['success']); ?></div>
            <?php endif; ?>
            
            <form id="loginForm">
                <div class="form-group">
                    <label>Nombre de Usuario</label>
                    <input type="text" name="nombre" required placeholder="Ingresa tu nombre">
                </div>

                <div class="form-group">
                    <label>Contraseña</label>
                    <input type="password" name="password" required placeholder="Ingresa tu contraseña">
                </div>

                <button type="submit">Ingresar</button>
            </form>

            <p class="register-link">
                ¿No tienes cuenta? <a href="?page=register">Regístrate aquí</a>
            </p>
        </div>
    </div>

    <script src="../../public/js/login.js"></script>
</body>
</html>