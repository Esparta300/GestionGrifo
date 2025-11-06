<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error del Servidor - Sistema Gasolinera</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            color: white;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        
        .error-container {
            background: rgba(255, 255, 255, 0.1);
            padding: 3rem;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            width: 90%;
        }
        
        .error-code {
            font-size: 8rem;
            font-weight: bold;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .error-title {
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        
        .error-message {
            font-size: 1.1rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }
        
        .error-details {
            background: rgba(0, 0, 0, 0.2);
            padding: 1rem;
            border-radius: 8px;
            margin: 1.5rem 0;
            font-family: monospace;
            font-size: 0.9rem;
            text-align: left;
            max-height: 150px;
            overflow-y: auto;
        }
        
        .error-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 2rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        
        .animation {
            font-size: 4rem;
            margin-bottom: 1rem;
            animation: shake 0.5s infinite;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .contact-info {
            margin-top: 1.5rem;
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        @media (max-width: 768px) {
            .error-code {
                font-size: 6rem;
            }
            
            .error-title {
                font-size: 1.5rem;
            }
            
            .error-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 200px;
            }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="animation">🚨</div>
        <div class="error-code">500</div>
        <div class="error-title">Error del Servidor</div>
        <div class="error-message">
            Ha ocurrido un error interno en el servidor. Nuestro equipo técnico ha sido notificado.
        </div>
        
        <?php if (isset($_SESSION['debug']) && $_SESSION['debug']): ?>
        <div class="error-details">
            <strong>Detalles del Error:</strong><br>
            <?php 
            if (isset($error_message)) {
                echo htmlspecialchars($error_message);
            } else {
                echo "Información no disponible";
            }
            ?>
        </div>
        <?php endif; ?>
        
        <div class="error-actions">
            <a href="/proyecto_gasolinera/public/index.php" class="btn btn-primary">🏠 Ir al Inicio</a>
            <button onclick="location.reload()" class="btn btn-secondary">🔄 Reintentar</button>
            <button onclick="history.back()" class="btn btn-secondary">↩️ Volver Atrás</button>
        </div>
        
        <div class="contact-info">
            Si el problema persiste, contacte al administrador del sistema.
        </div>
    </div>

    <script>
        console.error('Error 500: Error interno del servidor');
        
        // Intentar recargar después de 5 segundos
        setTimeout(() => {
            location.reload();
        }, 5000);
        
        // Reportar error automáticamente (simulado)
        setTimeout(() => {
            console.log('Error reportado automáticamente al equipo técnico');
        }, 2000);
    </script>
</body>
</html>