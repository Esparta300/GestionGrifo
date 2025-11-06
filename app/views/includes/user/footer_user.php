    </main>

    <!-- Footer -->
    <footer class="user-footer">
        <div class="footer-container">
            <div class="footer-info">
                <p>&copy; <?php echo date('Y'); ?> Sistema Gasolinera - Todos los derechos reservados</p>
                <p class="footer-user">Usuario: <?php echo htmlspecialchars($currentUser['name']); ?> | Último acceso: <?php echo date('d/m/Y H:i'); ?></p>
            </div>
            
            <div class="footer-status">
                <span class="status-indicator" id="connectionStatus">
                    <i class="fas fa-circle"></i> Conectado
                </span>
            </div>
        </div>
    </footer>

    <!-- Modal de Confirmación Logout -->
    <div id="logoutModal" class="modal">
        <div class="modal-content">
            <h3>Confirmar Cierre de Sesión</h3>
            <p>¿Estás seguro de que deseas cerrar sesión?</p>
            <div class="modal-actions">
                <button id="confirmLogout" class="btn btn-danger">Sí, Cerrar Sesión</button>
                <button id="cancelLogout" class="btn btn-secondary">Cancelar</button>
            </div>
        </div>
    </div>

    <script src="../../public/js/user.js"></script>
</body>
</html>