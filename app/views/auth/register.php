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
    <title>Registro - Sistema Gasolinera</title>
    <link rel="stylesheet" href="../../public/css/register.css">
</head>
<body>
    <div class="background-overlay"></div>

    <div class="register-container">
        <div class="left-panel">
            <h1>Únete al Sistema de Gasolinera</h1>
            <p>Regístrate para acceder al panel y gestionar tus operaciones de manera eficiente.</p>
        </div>

        <div class="right-panel">
            <h2>📝 Crear Cuenta</h2>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert error"><?php echo htmlspecialchars($_GET['error']); ?></div>
            <?php endif; ?>
            
            <?php if (isset($_GET['success'])): ?>
                <div class="alert success"><?php echo htmlspecialchars($_GET['success']); ?></div>
            <?php endif; ?>

            <form id="registerForm" method="POST">
                <input type="hidden" name="action" value="register">
                
                <div class="form-group">
                    <label>Nombre:</label>
                    <input type="text" name="nombre" required placeholder="Tu nombre">
                </div>
                
                <div class="form-group">
                    <label>Apellido:</label>
                    <input type="text" name="apellido" required placeholder="Tu apellido">
                </div>
                
                <div class="form-group">
                    <label>Celular:</label>
                    <input type="tel" name="celular" required placeholder="Número de celular">
                </div>
                
                <div class="form-group">
                    <label>Contraseña:</label>
                    <input type="password" name="password" required minlength="6" placeholder="Mínimo 6 caracteres">
                </div>
                
                <div class="form-group">
                    <label>Confirmar Contraseña:</label>
                    <input type="password" name="confirm_password" required placeholder="Repite tu contraseña">
                </div>
                
                <button type="submit">Registrarse</button>
            </form>

            <p class="login-link">¿Ya tienes cuenta? 
                <a href="?page=login">Inicia sesión aquí</a>
            </p>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const registerForm = document.getElementById('registerForm');
        
        if (registerForm) {
            registerForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                
                fetch('../../app/controllers/AuthController.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = '?page=login&success=' + encodeURIComponent(data.message);
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error de conexión');
                });
            });
        }
    });
    </script>
</body>
</html>