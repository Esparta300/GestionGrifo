<?php
require_once '../../controllers/AuthController.php';
if (!AuthController::checkAuth('admin')) {
    header('Location: ../auth/login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Sistema Gasolinera</title>
    <link rel="stylesheet" href="../../../public/css/admin.css">
</head>
<body>
    <?php include '../includes/admin/header_admin.php'; ?>
    
    <div class="container">
        <h1>📊 Reportes del Sistema</h1>
        
        <!-- Filtros -->
        <div class="filters-card">
            <h3>Filtrar Reportes</h3>
            <form id="formFiltros">
                <div class="filter-row">
                    <div class="form-group">
                        <label>Fecha Inicio:</label>
                        <input type="date" name="fecha_inicio" id="fecha_inicio" value="<?php echo date('Y-m-01'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Fecha Fin:</label>
                        <input type="date" name="fecha_fin" id="fecha_fin" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Tipo de Reporte:</label>
                        <select name="tipo_reporte" id="tipo_reporte">
                            <option value="diario">Diario por Turnos</option>
                            <option value="usuario">Por Usuario</option>
                            <option value="combustible">Por Combustible</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn-primary">Generar Reporte</button>
                <button type="button" class="btn-secondary" onclick="exportarPDF()">📄 Exportar PDF</button>
                <button type="button" class="btn-success" onclick="exportarCSV()">📊 Exportar CSV</button>
            </form>
        </div>

        <!-- Resumen Ejecutivo -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>💰 Ventas del Periodo</h3>
                <div class="stat-number" id="totalVentas">S/ 0.00</div>
            </div>
            
            <div class="stat-card">
                <h3>⛽ Combustible Vendido</h3>
                <div class="stat-number" id="totalCombustible">0.00 gal</div>
            </div>
            
            <div class="stat-card">
                <h3>📋 Total Turnos</h3>
                <div class="stat-number" id="totalTurnos">0</div>
            </div>
            
            <div class="stat-card">
                <h3>⚖️ Diferencia Promedio</h3>
                <div class="stat-number" id="diferenciaPromedio">S/ 0.00</div>
            </div>
        </div>

        <!-- Resultados -->
        <div class="results-section">
            <h2>Resultados</h2>
            <div id="resultadosReporte">
                <div class="alert info">Seleccione filtros y genere un reporte.</div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        cargarResumenEjecutivo();
    });

    document.getElementById('formFiltros').addEventListener('submit', function(e) {
        e.preventDefault();
        generarReporte();
    });

    function cargarResumenEjecutivo() {
        const formData = new FormData();
        formData.append('reporte_action', 'resumen_ejecutivo');
        
        fetch('../../controllers/ReporteController.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                actualizarResumenEjecutivo(data.data);
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }

    function actualizarResumenEjecutivo(resumen) {
        document.getElementById('totalVentas').textContent = 
            'S/ ' + parseFloat(resumen.ventas.total_general || 0).toFixed(2);
        document.getElementById('totalCombustible').textContent = 
            parseFloat(resumen.combustibles.total_galones || 0).toFixed(2) + ' gal';
        document.getElementById('totalTurnos').textContent = 
            resumen.turnos_usuarios.reduce((sum, user) => sum + parseInt(user.total_turnos), 0);
        document.getElementById('diferenciaPromedio').textContent = 
            'S/ ' + parseFloat(resumen.diferencia.promedio_diferencia || 0).toFixed(2);
    }

    function generarReporte() {
        const formData = new FormData(document.getElementById('formFiltros'));
        formData.append('reporte_action', 'generar_reporte');
        
        document.getElementById('resultadosReporte').innerHTML = '<div class="loading">Generando reporte...</div>';
        
        fetch('../../controllers/ReporteController.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                mostrarResultadosReporte(data);
            } else {
                document.getElementById('resultadosReporte').innerHTML = 
                    '<div class="alert error">Error: ' + data.message + '</div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('resultadosReporte').innerHTML = 
                '<div class="alert error">Error al generar reporte</div>';
        });
    }

    function mostrarResultadosReporte(data) {
        let html = '';
        
        if (data.data.length === 0) {
            html = '<div class="alert info">No hay datos para el período seleccionado.</div>';
        } else {
            html = `<h3>Reporte ${data.tipo_reporte} - ${data.fecha_inicio} a ${data.fecha_fin}</h3>`;
            html += `<p><strong>Total registros:</strong> ${data.data.length}</p>`;
            
            // Tabla según tipo de reporte
            html += '<div class="table-container"><table class="data-table">';
            
            if (data.tipo_reporte === 'diario') {
                html += `
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Turno</th>
                            <th>Usuario</th>
                            <th>Efectivo</th>
                            <th>Yape</th>
                            <th>Total</th>
                            <th>Galones</th>
                            <th>Diferencia</th>
                        </tr>
                    </thead>
                    <tbody>
                `;
                
                data.data.forEach(item => {
                    const diferenciaClass = item.diferencia != 0 ? 'difference-warning' : 'difference-ok';
                    html += `
                        <tr>
                            <td>${item.fecha}</td>
                            <td>${item.turno}</td>
                            <td>${item.nombre_user}</td>
                            <td>S/ ${parseFloat(item.total_efectivo).toFixed(2)}</td>
                            <td>S/ ${parseFloat(item.total_yape).toFixed(2)}</td>
                            <td>S/ ${parseFloat(item.total_general).toFixed(2)}</td>
                            <td>${parseFloat(item.total_galones).toFixed(2)}</td>
                            <td class="${diferenciaClass}">S/ ${parseFloat(item.diferencia).toFixed(2)}</td>
                        </tr>
                    `;
                });
            } else if (data.tipo_reporte === 'usuario') {
                html += `
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Total Turnos</th>
                            <th>Total Efectivo</th>
                            <th>Total Yape</th>
                            <th>Total General</th>
                            <th>Diferencia Promedio</th>
                        </tr>
                    </thead>
                    <tbody>
                `;
                
                data.data.forEach(item => {
                    html += `
                        <tr>
                            <td>${item.nombre_user}</td>
                            <td>${item.total_turnos}</td>
                            <td>S/ ${parseFloat(item.total_efectivo).toFixed(2)}</td>
                            <td>S/ ${parseFloat(item.total_yape).toFixed(2)}</td>
                            <td>S/ ${parseFloat(item.total_general).toFixed(2)}</td>
                            <td>S/ ${parseFloat(item.promedio_diferencia).toFixed(2)}</td>
                        </tr>
                    `;
                });
            } else if (data.tipo_reporte === 'combustible') {
                html += `
                    <thead>
                        <tr>
                            <th>Combustible</th>
                            <th>Unidad</th>
                            <th>Total Vendido</th>
                            <th>Total Soles</th>
                            <th>Precio Promedio</th>
                        </tr>
                    </thead>
                    <tbody>
                `;
                
                data.data.forEach(item => {
                    html += `
                        <tr>
                            <td>${item.combus_nombre}</td>
                            <td>${item.unidad}</td>
                            <td>${parseFloat(item.total_galones).toFixed(2)}</td>
                            <td>S/ ${parseFloat(item.total_soles).toFixed(2)}</td>
                            <td>S/ ${parseFloat(item.precio_promedio).toFixed(2)}</td>
                        </tr>
                    `;
                });
            }
            
            html += '</tbody></table></div>';
        }
        
        document.getElementById('resultadosReporte').innerHTML = html;
    }

    function exportarPDF() {
        alert('Funcionalidad de exportación PDF en desarrollo...');
        // En implementación real, aquí se llamaría al controlador para generar PDF
    }

    function exportarCSV() {
        const formData = new FormData(document.getElementById('formFiltros'));
        formData.append('reporte_action', 'generar_reporte');
        
        fetch('../../controllers/ReporteController.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Simular exportación CSV
                const csvData = data.data;
                const csvContent = convertToCSV(csvData);
                downloadCSV(csvContent, `reporte_${data.tipo_reporte}_${data.fecha_inicio}_${data.fecha_fin}.csv`);
            } else {
                alert('Error al generar datos para CSV');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al exportar CSV');
        });
    }

    function convertToCSV(data) {
        if (data.length === 0) return '';
        
        const headers = Object.keys(data[0]);
        const csvRows = [headers.join(',')];
        
        data.forEach(row => {
            const values = headers.map(header => {
                const escaped = ('' + row[header]).replace(/"/g, '\\"');
                return `"${escaped}"`;
            });
            csvRows.push(values.join(','));
        });
        
        return csvRows.join('\n');
    }

    function downloadCSV(csvContent, filename) {
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        a.click();
        window.URL.revokeObjectURL(url);
    }
    </script>
</body>
</html>