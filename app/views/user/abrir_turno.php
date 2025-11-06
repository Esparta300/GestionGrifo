<?php
// ===========================================================
// 🔍 abrir_turno.php — Apertura de turno con resumen previo
// ===========================================================

error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start();

try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    require_once __DIR__ . '/../../controllers/AuthController.php';
    require_once __DIR__ . '/../../controllers/TurnoController.php';

    if (!AuthController::checkAuth('usuario')) {
        header('Location: ../auth/login.php');
        exit;
    }

    $user = AuthController::getCurrentUser();
    if (!$user || empty($user['id'])) {
        throw new Exception("No se pudo obtener el usuario actual.");
    }

    $turnoController = new TurnoController();
    $estado = $turnoController->obtenerEstadoTurno($user['id']);
    $combustibles = $estado['combustibles'] ?? [];

} catch (Throwable $e) {
    echo "<pre style='background:#300;color:#fff;padding:20px;border-radius:8px;'>";
    echo "🚨 <b>Error detectado:</b> " . htmlspecialchars($e->getMessage()) . "\n";
    echo "📄 Archivo: " . $e->getFile() . "\n";
    echo "📍 Línea: " . $e->getLine() . "\n";
    echo "</pre>";
    ob_end_flush();
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Abrir Turno - Sistema Gasolinera</title>
    <link rel="stylesheet" href="../../../public/css/user.css">
    <style>
        .modal {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.6);
            display: flex; justify-content: center; align-items: center;
        }
        .modal-content {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
        }
        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }
        table.resumen {
            border-collapse: collapse;
            width: 100%;
            margin-top: 10px;
        }
        table.resumen th, table.resumen td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: center;
        }
        table.resumen th {
            background: #f5f5f5;
        }
    </style>
</head>
<body>
    <?php include '../includes/user/header_user.php'; ?>

    <div class="container">
        <div class="form-header">
            <h2>🟢 Abrir Turno</h2>
            <p>Complete los datos para abrir su turno</p>
        </div>

        <form id="formAbrirTurno" class="turno-form">
            <div class="form-section">
                <h3>Información del Turno</h3>

                <div class="form-group">
                    <label for="fecha">Fecha:</label>
                    <input type="date" id="fecha" name="fecha" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="turno">Turno:</label>
                    <select id="turno" name="turno" required>
                        <option value="mañana">Mañana</option>
                        <option value="tarde">Tarde</option>
                        <option value="noche">Noche</option>
                    </select>
                </div>
            </div>

            <div class="form-section">
                <h3>📊 Lecturas Iniciales</h3>

                <?php foreach ($combustibles as $comb): ?>
                <div class="lectura-group">
                    <label><b><?php echo htmlspecialchars($comb['combus_nombre']); ?></b> (<?php echo $comb['tipo']; ?>)</label>
                    <input type="number" step="0.01"
                           name="lecturas[<?php echo $comb['id_combustible']; ?>][lectura_inicial]"
                           required min="0" placeholder="Lectura inicial en <?php echo $comb['tipo']; ?>">
                    <input type="number" step="0.01"
                           name="lecturas[<?php echo $comb['id_combustible']; ?>][lectura_soles]"
                           required min="0" placeholder="Monto inicial en soles">
                    <input type="hidden"
                           name="lecturas[<?php echo $comb['id_combustible']; ?>][id_combustible]"
                           value="<?php echo $comb['id_combustible']; ?>">
                </div>
                <?php endforeach; ?>
            </div>

            <div class="form-actions">
                <button type="button" id="btnMostrarResumen" class="btn-primary">
                    <i class="fas fa-play-circle"></i> Revisar y abrir turno
                </button>
                <a href="dashboard.php" class="btn-cancel">Cancelar</a>
            </div>
        </form>
    </div>

    <!-- 🧾 Modal de resumen -->
    <div id="resumenModal" class="modal" style="display:none;">
        <div class="modal-content">
            <h3>Confirmar Apertura de Turno</h3>
            <div id="resumenContenido"></div>
            <div class="modal-actions">
                <button id="btnConfirmar" class="btn-primary">Confirmar</button>
                <button id="btnCancelarModal" class="btn-cancel">Cancelar</button>
            </div>
        </div>
    </div>

<script>
const form = document.getElementById('formAbrirTurno');
const modal = document.getElementById('resumenModal');
const resumenContenido = document.getElementById('resumenContenido');

document.getElementById('btnMostrarResumen').addEventListener('click', () => {
    const formData = new FormData(form);
    let html = `<p><b>Fecha:</b> ${formData.get('fecha')}</p>`;
    html += `<p><b>Turno:</b> ${formData.get('turno')}</p>`;
    html += "<table class='resumen'><tr><th>Combustible</th><th>Lectura</th><th>Soles</th></tr>";

    let totalSoles = 0;

    <?php foreach ($combustibles as $comb): ?>
        const lectura = formData.get("lecturas[<?php echo $comb['id_combustible']; ?>][lectura_inicial]");
        const soles = parseFloat(formData.get("lecturas[<?php echo $comb['id_combustible']; ?>][lectura_soles]")) || 0;
        totalSoles += soles;
        html += `<tr><td><?php echo $comb['combus_nombre']; ?></td><td>${lectura || 0}</td><td>S/. ${soles.toFixed(2)}</td></tr>`;
    <?php endforeach; ?>

    html += `<tr><th colspan='2'>TOTAL</th><th>S/. ${totalSoles.toFixed(2)}</th></tr>`;
    html += "</table>";
    resumenContenido.innerHTML = html;
    modal.style.display = 'flex';
});

document.getElementById('btnCancelarModal').addEventListener('click', () => modal.style.display = 'none');

document.getElementById('btnConfirmar').addEventListener('click', () => {
    const formData = new FormData(form);
    formData.append('turno_action', 'abrir_turno');
    formData.append('id_user', '<?php echo $user['id']; ?>');

    const btn = document.getElementById('btnConfirmar');
    const original = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
    btn.disabled = true;

    fetch('../../controllers/TurnoController.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            alert('✅ Turno abierto correctamente.');
            window.location.href = 'dashboard.php';
        } else {
            alert('❌ Error: ' + d.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('⚠️ Error al abrir turno.');
    })
    .finally(() => {
        btn.innerHTML = original;
        btn.disabled = false;
        modal.style.display = 'none';
    });
});
</script>
</body>
</html>
