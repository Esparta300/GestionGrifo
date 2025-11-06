
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cerrar Turno - Sistema Gasolinera</title>
    <link rel="stylesheet" href="../../../public/css/user.css">
</head>
<body>
    <?php include '../includes/user/header_user.php'; ?>
    
    <div class="container">
        <div class="form-header">
            <h2>🔴 Cerrar Turno</h2>
            <p>Complete los datos para cerrar su turno</p>
        </div>
        
        <?php if (empty($lecturas)): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-triangle"></i>
                No tienes un turno abierto para cerrar.
            </div>
            <div class="form-actions">
                <a href="dashboard.php" class="btn-primary">Volver al Inicio</a>
            </div>
        <?php else: ?>
            <form id="formCerrarTurno" class="turno-form">
                <div class="form-section">
                    <h3>💰 Montos Recaudados</h3>
                    
                    <div class="form-group">
                        <label>Efectivo Recibido (S/.):</label>
                        <input type="number" step="0.01" name="efectivo" required min="0" placeholder="0.00">
                    </div>
                    
                    <div class="form-group">
                        <label>Yape Recibido (S/.):</label>
                        <input type="number" step="0.01" name="yape" required min="0" placeholder="0.00">
                    </div>
                    
                    <div class="form-group">
                        <label>Observaciones:</label>
                        <textarea name="observaciones" rows="3" placeholder="Observaciones del turno..."></textarea>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>📊 Lecturas Finales</h3>
                    
                    <?php foreach ($lecturas as $lect): ?>
                    <div class="lectura-group">
                        <label><?php echo htmlspecialchars($lect['combus_nombre']); ?> (<?php echo $lect['unidad']; ?>):</label>
                        <div class="lectura-info">
                            <span class="lectura-label">Apertura: <?php echo $lect['lectura_apertura']; ?></span>
                        </div>
                        <input type="number" step="0.01" 
                               name="lecturas[<?php echo $lect['id_combustible']; ?>][lectura_final]" 
                               required min="<?php echo $lect['lectura_apertura']; ?>" 
                               placeholder="Ingrese lectura final">
                        <input type="hidden" name="lecturas[<?php echo $lect['id_combustible']; ?>][id_combustible]" 
                               value="<?php echo $lect['id_combustible']; ?>">
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <input type="hidden" name="turno" value="<?php echo $lecturas[0]['turno'] ?? 'mañana'; ?>">
                
                <div class="form-actions">
                    <button type="submit" class="btn-secondary">
                        <i class="fas fa-stop-circle"></i>
                        Cerrar Turno
                    </button>
                    <a href="dashboard.php" class="btn-cancel">Cancelar</a>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script>
    document.getElementById('formCerrarTurno')?.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('turno_action', 'cerrar_turno');
        
        // Mostrar loading
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cerrando turno...';
        submitBtn.disabled = true;
        
        fetch('../../controllers/TurnoController.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.reporte) {
                    // Mostrar reporte en ventana emergente
                    const reporte = data.reporte;
                    let reporteHTML = `
                        <div class="reporte-final" style="padding: 20px; font-family: Arial, sans-serif;">
                            <h3 style="color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px;">📋 Reporte del Turno</h3>
                            <div style="margin-bottom: 15px;">
                                <p><strong>Fecha:</strong> ${reporte.fecha}</p>
                                <p><strong>Turno:</strong> ${reporte.turno}</p>
                            </div>
                            
                            <h4 style="color: #34495e; margin-bottom: 10px;">⛽ Consumos:</h4>
                    `;
                    
                    reporte.consumos.forEach(consumo => {
                        reporteHTML += `<p style="margin: 5px 0;">${consumo.combus_nombre}: ${consumo.consumo} ${consumo.unidad} = S/ ${consumo.total_soles}</p>`;
                    });
                    
                    reporteHTML += `
                            <h4 style="color: #34495e; margin: 15px 0 10px 0;">💰 Caja:</h4>
                            <p><strong>Efectivo:</strong> S/ ${reporte.caja.total_efectivo}</p>
                            <p><strong>Yape:</strong> S/ ${reporte.caja.total_yape}</p>
                            <p><strong>Total Declarado:</strong> S/ ${reporte.caja.total_general}</p>
                            <p><strong>Total Calculado:</strong> S/ ${reporte.total_calculado}</p>
                            <p style="font-weight: bold; color: ${reporte.diferencia == 0 ? '#27ae60' : '#e74c3c'}">
                                <strong>Diferencia:</strong> S/ ${reporte.diferencia}
                            </p>
                        </div>
                    `;
                    
                    if (confirm('✅ Turno cerrado exitosamente. ¿Ver reporte detallado?')) {
                        const nuevaVentana = window.open('', '_blank', 'width=600,height=700');
                        nuevaVentana.document.write(`
                            <html>
                                <head>
                                    <title>Reporte de Turno</title>
                                    <style>
                                        body { font-family: Arial, sans-serif; margin: 20px; }
                                        .reporte-final { max-width: 500px; margin: 0 auto; }
                                    </style>
                                </head>
                                <body>${reporteHTML}</body>
                            </html>
                        `);
                    }
                }
                
                window.location.href = 'dashboard.php';
            } else {
                alert('❌ Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('❌ Error al cerrar turno');
        })
        .finally(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    });
    </script>
</body>
</html>