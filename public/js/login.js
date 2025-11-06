document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(loginForm);
            formData.append('action', 'login');
            
            // Mostrar loading
            const submitBtn = loginForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Ingresando...';
            submitBtn.disabled = true;
            
            fetch('../../app/controllers/AuthController.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                // Verificar si la respuesta es una redirección
                if (response.redirected) {
                    window.location.href = response.url;
                    return;
                }
                return response.json();
            })
            .then(data => {
                if (data) {
                    if (data.success) {
                        // Redirigir según el rol
                        if (data.redirect) {
                            window.location.href = data.redirect;
                        } else {
                            const redirectUrl = data.role === 'admin' 
                                ? '../../app/views/admin/dashboard.php' 
                                : '../../app/views/user/dashboard.php';
                            window.location.href = redirectUrl;
                        }
                    } else {
                        alert('Error: ' + data.message);
                        submitBtn.textContent = originalText;
                        submitBtn.disabled = false;
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al conectar con el servidor. Verifica la consola para más detalles.');
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            });
        });
    }
});