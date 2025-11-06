<?php
// Este archivo se incluye en todas las páginas del administrador
?>
<header class="header">
    <div class="header-content">
        <div class="logo">
            <h2>⛽ Gasolinera App - Admin</h2>
        </div>
        
        <nav class="nav">
            <a href="dashboard.php">🏠 Dashboard</a>
            <a href="usuarios.php">👥 Usuarios</a>
            <a href="combustibles.php">⛽ Combustibles</a>
            <a href="reportes.php">📊 Reportes</a>
            <span class="user-info">
                👨‍💼 <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                <a href="../../controllers/AuthController.php?action=logout" class="logout">🚪 Salir</a>
            </span>
        </nav>
    </div>
</header>