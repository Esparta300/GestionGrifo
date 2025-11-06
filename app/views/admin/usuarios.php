<?php
require_once '../../controllers/AuthController.php';
if (!AuthController::checkAuth('admin')) {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../../config/database.php';
require_once '../../models/Usuario.php';

$database = new Database();
$db = $database->getConnection();
$usuario = new Usuario($db);
$usuarios = $usuario->leer();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Sistema Gasolinera</title>
    <link rel="stylesheet" href="../../../public/css/admin.css">
</head>
<body>
    <?php include '../includes/admin/header_admin.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>👥 Gestión de Usuarios</h1>
            <button class="btn-primary" onclick="mostrarModalCrear()">➕ Nuevo Usuario</button>
        </div>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Fecha Registro</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $user): ?>
                    <tr>
                        <td><?php echo $user['id_user']; ?></td>
                        <td><?php echo htmlspecialchars($user['nombre_user']); ?></td>
                        <td><?php echo htmlspecialchars($user['email_user']); ?></td>
                        <td>
                            <span class="badge <?php echo $user['rol'] === 'admin' ? 'badge-admin' : 'badge-user'; ?>">
                                <?php echo ucfirst($user['rol']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo $user['estado'] ? 'badge-active' : 'badge-inactive'; ?>">
                                <?php echo $user['estado'] ? 'Activo' : 'Inactivo'; ?>
                            </span>
                        </td>
                        <td><?php echo $user['fecha_registro']; ?></td>
                        <td class="actions">
                            <button class="btn-edit" onclick="editarUsuario(<?php echo $user['id_user']; ?>)">✏️</button>
                            <button class="btn-delete" onclick="eliminarUsuario(<?php echo $user['id_user']; ?>)">🗑️</button>
                            <?php if ($user['estado']): ?>
                                <button class="btn-warning" onclick="cambiarEstado(<?php echo $user['id_user']; ?>, 0)">🚫</button>
                            <?php else: ?>
                                <button class="btn-success" onclick="cambiarEstado(<?php echo $user['id_user']; ?>, 1)">✅</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Crear/Editar Usuario -->
    <div id="modalUsuario" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModal()">&times;</span>
            <h3 id="modalTitulo">Crear Usuario</h3>
            <form id="formUsuario">
                <input type="hidden" name="id_user" id="id_user">
                <input type="hidden" name="id_datos_user" id="id_datos_user">
                
                <div class="form-group">
                    <label>Nombre Completo:</label>
                    <input type="text" name="nombre_user" id="nombre_user" required>
                </div>
                
                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" name="email_user" id="email_user" required>
                </div>
                
                <div class="form-group">
                    <label>Contraseña:</label>
                    <input type="password" name="contrasena" id="contrasena">
                    <small>Dejar vacío para no cambiar</small>
                </div>
                
                <div class="form-group">
                    <label>Rol:</label>
                    <select name="rol" id="rol" required>
                        <option value="usuario">Usuario</option>
                        <option value="admin">Administrador</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Estado:</label>
                    <select name="estado" id="estado" required>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Guardar</button>
                    <button type="button" class="btn-cancel" onclick="cerrarModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function mostrarModalCrear() {
        document.getElementById('modalTitulo').textContent = 'Crear Usuario';
        document.getElementById('formUsuario').reset();
        document.getElementById('id_user').value = '';
        document.getElementById('contrasena').required = true;
        document.getElementById('modalUsuario').style.display = 'block';
    }

    function editarUsuario(id) {
        // Buscar usuario en la lista
        const usuarios = <?php echo json_encode($usuarios); ?>;
        const usuario = usuarios.find(u => u.id_user == id);
        
        if (usuario) {
            document.getElementById('modalTitulo').textContent = 'Editar Usuario';
            document.getElementById('id_user').value = usuario.id_user;
            document.getElementById('id_datos_user').value = usuario.id_datos_user;
            document.getElementById('nombre_user').value = usuario.nombre_user;
            document.getElementById('email_user').value = usuario.email_user;
            document.getElementById('rol').value = usuario.rol;
            document.getElementById('estado').value = usuario.estado ? '1' : '0';
            document.getElementById('contrasena').required = false;
            document.getElementById('modalUsuario').style.display = 'block';
        }
    }

    function cerrarModal() {
        document.getElementById('modalUsuario').style.display = 'none';
    }

    function eliminarUsuario(id) {
        if (confirm('¿Estás seguro de eliminar este usuario?')) {
            const formData = new FormData();
            formData.append('admin_action', 'eliminar_usuario');
            formData.append('id_user', id);
            
            fetch('../../controllers/AdminController.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Usuario eliminado exitosamente');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al eliminar usuario');
            });
        }
    }

    function cambiarEstado(id, estado) {
        const formData = new FormData();
        formData.append('admin_action', 'cambiar_estado_usuario');
        formData.append('id_user', id);
        formData.append('estado', estado);
        
        fetch('../../controllers/AdminController.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Estado actualizado exitosamente');
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cambiar estado');
        });
    }

    // Formulario Usuario
    document.getElementById('formUsuario').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const action = document.getElementById('id_user').value ? 'editar_usuario' : 'crear_usuario';
        formData.append('admin_action', action);
        
        fetch('../../controllers/AdminController.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Usuario guardado exitosamente');
                cerrarModal();
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al guardar usuario');
        });
    });
    </script>
</body>
</html>