document.addEventListener('DOMContentLoaded', function() {
    const registerForm = document.getElementById('registerForm');
    
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch(this.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // REGISTRO EXITOSO - MOSTRAR MENSAJE Y REDIRIGIR
                    if (data.redirect) {
                        // Si viene redirección del servidor
                        window.location.href = data.redirect;
                    } else {
                        // Redirección por defecto
                        window.location.href = '?page=login&success=' + encodeURIComponent(data.message);
                    }
                } else {
                    // Mostrar error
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