<?php
require_once '../../controllers/AuthController.php';
if (!AuthController::checkAuth('admin')) {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../../config/database.php';
require_once '../../models/Combustible.php';

$database = new Database();
$db = $database->getConnection();
$combustible = new Combustible($db);
$combustibles = $combustible->leer();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Combustibles - Sistema Gasolinera</title>
    <link rel="stylesheet" href="../../../public/css/admin.css">
</head>
<body>
    <?php include '../includes/admin/header_admin.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>⛽ Gestión de Combustibles</h1>
            <button class="btn-primary" onclick="mostrarModalCrear()">➕ Nuevo Combustible</button>
        </div>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Octanaje</th>
                        <th>Tipo</th>
                        <th>Precio Actual</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($combustibles as $comb): ?>
                    <tr>
                        <td><?php echo $comb['id_combustible']; ?></td>
                        <td><?php echo htmlspecialchars($comb['combus_nombre']); ?></td>
                        <td><?php echo $comb['octanaje']; ?></td>
                        <td>
                            <span class="badge badge-info">
                                <?php echo ucfirst($comb['tipo']); ?>
                            </span>
                        </td>
                        <td>S/ <?php echo number_format($comb['precio_actual'] ?? 0, 2); ?></td>
                        <td class="actions">
                            <button class="btn-edit" onclick="editarCombustible(<?php echo $comb['id_combustible']; ?>)">✏️</button>
                            <button class="btn-delete" onclick="eliminarCombustible(<?php echo $comb['id_combustible']; ?>)">🗑️</button>
                            <button class="btn-info" onclick="verHistorialPrecios(<?php echo $comb['id_combustible']; ?>)">📊</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Combustible -->
    <div id="modalCombustible" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModalCombustible()">&times;</span>
            <h3 id="modalTituloCombustible">Crear Combustible</h3>
            <form id="formCombustible">
                <input type="hidden" name="id_combustible" id="id_combustible">
                <input type="hidden" name="id_precio" id="id_precio">
                
                <div class="form-group">
                    <label>Nombre:</label>
                    <select name="combus_nombre" id="combus_nombre" required>
                        <option value="Diesel">Diesel</option>
                        <option value="Gasolina Regular">Gasolina Regular</option>
                        <option value="Gasolina Plus">Gasolina Plus</option>
                        <option value="Gasolina Premium">Gasolina Premium</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Octanaje:</label>
                    <input type="number" name="octanaje" id="octanaje" required min="0">
                </div>
                
                <div class="form-group">
                    <label>Tipo:</label>
                    <select name="tipo" id="tipo" required>
                        <option value="galones">Galones</option>
                        <option value="litros">Litros</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Precio Actual (S/.):</label>
                    <input type="number" step="0.01" name="precio_actual" id="precio_actual" required min="0">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Guardar</button>
                    <button type="button" class="btn-cancel" onclick="cerrarModalCombustible()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Historial Precios -->
    <div id="modalHistorialPrecios" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModalHistorial()">&times;</span>
            <h3>Historial de Precios</h3>
            <div id="historialPreciosContent">
                <div class="loading">Cargando historial...</div>
            </div>
        </div>
    </div>

    <script>
    function mostrarModalCrear() {
        document.getElementById('modalTituloCombustible').textContent = 'Crear Combustible';
        document.getElementById('formCombustible').reset();
        document.getElementById('id_combustible').value = '';
        document.getElementById('modalCombustible').style.display = 'block';
    }

    function editarCombustible(id) {
        const combustibles = <?php echo json_encode($combustibles); ?>;
        const combustible = combustibles.find(c => c.id_combustible == id);
        
        if (combustible) {
            document.getElementById('modalTituloCombustible').textContent = 'Editar Combustible';
            document.getElementById('id_combustible').value = combustible.id_combustible;
            document.getElementById('id_precio').value = combustible.id_precio;
            document.getElementById('combus_nombre').value = combustible.combus_nombre;
            document.getElementById('octanaje').value = combustible.octanaje;
            document.getElementById('tipo').value = combustible.tipo;
            document.getElementById('precio_actual').value = combustible.precio_actual;
            document.getElementById('modalCombustible').style.display = 'block';
        }
    }

    function cerrarModalCombustible() {
        document.getElementById('modalCombustible').style.display = 'none';
    }

    function cerrarModalHistorial() {
        document.getElementById('modalHistorialPrecios').style.display = 'none';
    }

    function eliminarCombustible(id) {
        if (confirm('¿Estás seguro de eliminar este combustible?')) {
            const formData = new FormData();
            formData.append('admin_action', 'eliminar_combustible');
            formData.append('id_combustible', id);
            
            fetch('../../controllers/AdminController.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Combustible eliminado exitosamente');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al eliminar combustible');
            });
        }
    }

    function verHistorialPrecios(id) {
        const formData = new FormData();
        formData.append('admin_action', 'obtener_combustible');
        formData.append('id_combustible', id);
        
        fetch('../../controllers/AdminController.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                mostrarHistorialPrecios(data.data);
            } else {
                alert('Error al cargar historial');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar historial');
        });
    }

    function mostrarHistorialPrecios(combustible) {
        let html = `<h4>${combustible.combus_nombre}</h4>`;
        html += `<p>Precio actual: S/ ${parseFloat(combustible.precio_actual).toFixed(2)}</p>`;
        html += '<p><em>Funcionalidad de historial completo en desarrollo...</em></p>';
        
        document.getElementById('historialPreciosContent').innerHTML = html;
        document.getElementById('modalHistorialPrecios').style.display = 'block';
    }

    // Formulario Combustible
    document.getElementById('formCombustible').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const action = document.getElementById('id_combustible').value ? 'editar_combustible' : 'crear_combustible';
        formData.append('admin_action', action);
        
        fetch('../../controllers/AdminController.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Combustible guardado exitosamente');
                cerrarModalCombustible();
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al guardar combustible');
        });
    });
    </script>
</body>
</html>