<?php
// Verificar si la sesión está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Si el usuario no está logueado, redirigirlo al login
if (empty($_SESSION['user_id'])) {
    header("Location: /login");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Gasolinera</title>
    <link rel="stylesheet" href="../../../public/css/user.css">
    <script src="../../../public/js/user.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
<header class="header">
    <div class="header-content">
        <div class="logo">
            <h2>⛽ Gasolinera App</h2>
        </div>
        
        <nav class="nav">
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-home"></i> Inicio
            </a>
            <a href="abrir_turno.php" class="nav-link">
                <i class="fas fa-play-circle"></i> Abrir Turno
            </a>
            <a href="cerrar_turno.php" class="nav-link">
                <i class="fas fa-stop-circle"></i> Cerrar Turno
            </a>
            <a href="ver_historial.php" class="nav-link">
                <i class="fas fa-history"></i> Historial
            </a>
            <span class="user-info">
                <i class="fas fa-user"></i> 
                <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Usuario'); ?>
                <a href="../../controllers/AuthController.php?action=logout" class="logout" onclick="return confirm('¿Deseas cerrar sesión?');">
                    <i class="fas fa-sign-out-alt"></i> Salir
                </a>

            </span>
        </nav>
    </div>
</header> 