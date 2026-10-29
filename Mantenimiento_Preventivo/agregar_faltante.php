<?php
session_start();
date_default_timezone_set('America/Mazatlan');
include("../db.php");

if (!isset($_SESSION['nomina'])) {
    header("Location: ../index.php");
    exit();
}

// 🔒 Validación de Seguridad
$admins_autorizados = ['3767', '0000']; 
if (!in_array($_SESSION['nomina'], $admins_autorizados)) {
    die("Acceso denegado. Tu nómina no tiene permisos para agregar registros faltantes.");
}

$id_tarea = $_GET['id_tarea'] ?? 0;

// Traemos los datos de la actividad a la que le vamos a inyectar el faltante
$sql = "SELECT * FROM tareas_catalogo WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->execute([$id_tarea]);
$tarea = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tarea) {
    die("Error: Tarea no encontrada en el catálogo.");
}

// LÓGICA DE INSERCIÓN DEL FALTANTE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = $_POST['resultado'];
    $obs = $_POST['observaciones'];
    $fecha_ej = $_POST['fecha_ejecucion']; // La fecha en la que "se les olvidó" registrar
    
    // RECALCULAR PRÓXIMA FECHA BASADA EN ESA FECHA DEL PASADO
    $modificador = "";
    switch ($tarea['frecuencia_nombre']) {
        case 'Semanal': $modificador = "+1 week"; break;
        case 'Mensual': $modificador = "+1 month"; break;
        case 'Trimestral': $modificador = "+3 months"; break;
        case 'Semestral': $modificador = "+6 months"; break;
        case 'Anual': $modificador = "+1 year"; break;
        default: $modificador = "+0 days"; break;
    }
    
    // Sumamos la frecuencia para calcular cuándo volvería a tocar
    $fecha_vencimiento = date('Y-m-d', strtotime($fecha_ej . " " . $modificador));

    $sql_insert = "INSERT INTO ejecucion_mantenimiento 
                   (id_tarea, caldera, fecha_ejecucion, fecha_vencimiento, resultado, responsable_nomina, observaciones) 
                   VALUES (?, ?, ?, ?, ?, ?, ?)";
    $ins = $db->prepare($sql_insert);
    $ins->execute([$id_tarea, $tarea['equipo'], $fecha_ej, $fecha_vencimiento, $resultado, $_SESSION['nomina'], $obs]);

    echo "<!DOCTYPE html><html><head><script src='../alertas.js'></script></head><body style='background:#f4f7f6;'>";
    echo "<script>
            window.onload = function() {
                exito('Registro faltante inyectado correctamente en el historial.');
                setTimeout(() => { window.location.href = 'historial.php?c=" . urlencode($tarea['equipo']) . "'; }, 2000);
            }
          </script></body></html>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Añadir Mantenimiento Faltante</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f7f6; padding: 20px; }
        .card { background: white; max-width: 600px; margin: 40px auto; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-top: 5px solid #2196f3; }
        h2 { color: #333; margin-top: 0; border-bottom: 2px solid #eee; padding-bottom: 10px;}
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: bold; margin-bottom: 8px; color: #555; }
        input[type="date"], select, textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-family: inherit; font-size: 14px; box-sizing: border-box; }
        .info-box { background: #e3f2fd; border-left: 4px solid #1976d2; padding: 15px; border-radius: 4px; margin-bottom: 20px; font-size: 13px; color: #0d47a1; }
        .btn-guardar { background: #2196f3; color: white; padding: 12px; width: 100%; border: none; border-radius: 6px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.2s; }
        .btn-guardar:hover { background: #1976d2; }
        .btn-cancelar { display: block; text-align: center; margin-top: 15px; color: #777; text-decoration: none; font-weight: bold; }
        .btn-cancelar:hover { color: #333; }
    </style>
</head>
<body>

    <div class="card">
        <h2>Añadir Registro Faltante</h2>
        <p style="color: #666; font-size:13px; margin-top:0;">Este módulo te permite registrar un mantenimiento que no se capturó en su momento.</p>
        
        <div class="info-box">
            <strong>Equipo:</strong> <?= htmlspecialchars($tarea['equipo']) ?><br>
            <strong>Frecuencia:</strong> <?= htmlspecialchars($tarea['frecuencia_nombre']) ?><br>
            <strong>Actividad:</strong> <?= htmlspecialchars($tarea['actividad']) ?>
        </div>

        <form method="POST">
            <div class="form-group">
                <label>¿En qué fecha se debió registrar?</label>
                <input type="date" name="fecha_ejecucion" value="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="form-group">
                <label>Resultado de esa fecha:</label>
                <select name="resultado" required>
                    <option value="OK">OK (Aprobado)</option>
                    <option value="FALLA">FALLA</option>
                    <option value="REV">REVISIÓN</option>
                </select>
            </div>

            <div class="form-group">
                <label>Observaciones (Opcional):</label>
                <textarea name="observaciones" rows="4" placeholder="Ej: Registro ingresado por sistema debido a omisión en turno..."></textarea>
            </div>

            <button type="submit" class="btn-guardar">Guardar Registro en el Historial</button>
            <a href="historial.php?c=<?= urlencode($tarea['equipo']) ?>" class="btn-cancelar">Cancelar</a>
        </form>
    </div>

</body>
</html>