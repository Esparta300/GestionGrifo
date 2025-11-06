
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial - Sistema Gasolinera</title>
    <link rel="stylesheet" href="../../../public/css/user.css">
    <script src="../../../public/js/user.js"></script>
</head>
<body>
    <?php include '../includes/user/header_user.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h2>📊 Mi Historial de Turnos</h2>
            <p>Revisa el historial de todos tus turnos anteriores</p>
        </div>
        
        <?php if (empty($historial)): ?>
            <div class="alert info">
                <i class="fas fa-info-circle"></i>
                No hay turnos registrados en tu historial.
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="historial-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Turno</th>
                            <th>Efectivo</th>
                            <th>Yape</th>
                            <th>Total</th>
                            <th>Diferencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historial as $turno): ?>
                        <tr>
                            <td><?php echo $turno['fecha']; ?></td>
                            <td><?php echo ucfirst($turno['turno']); ?></td>
                            <td>S/ <?php echo number_format($turno['total_efectivo'], 2); ?></td>
                            <td>S/ <?php echo number_format($turno['total_yape'], 2); ?></td>
                            <td>S/ <?php echo number_format($turno['total_general'], 2); ?></td>
                            <td class="<?php echo $turno['diferencia'] != 0 ? 'difference-warning' : 'difference-ok'; ?>">
                                S/ <?php echo number_format($turno['diferencia'], 2); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="resumen-section">
                <h3>📈 Resumen General</h3>
                <div class="resumen-grid">
                    <?php
                    $total_efectivo = array_sum(array_column($historial, 'total_efectivo'));
                    $total_yape = array_sum(array_column($historial, 'total_yape'));
                    $total_general = array_sum(array_column($historial, 'total_general'));
                    ?>
                    <div class="resumen-item">
                        <span class="resumen-label">Total Efectivo:</span>
                        <span class="resumen-value">S/ <?php echo number_format($total_efectivo, 2); ?></span>
                    </div>
                    <div class="resumen-item">
                        <span class="resumen-label">Total Yape:</span>
                        <span class="resumen-value">S/ <?php echo number_format($total_yape, 2); ?></span>
                    </div>
                    <div class="resumen-item">
                        <span class="resumen-label">Total General:</span>
                        <span class="resumen-value">S/ <?php echo number_format($total_general, 2); ?></span>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="form-actions">
            <a href="dashboard.php" class="btn-primary">Volver al Inicio</a>
        </div>
    </div>
</body>
</html>