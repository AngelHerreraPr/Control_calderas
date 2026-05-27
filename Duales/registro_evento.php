<?php
session_start();
if (!isset($_SESSION['nomina'])) {
    header("Location: index.php");
    exit();
}

include("../db.php");

$equipo_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// OBTENER DATOS DEL EQUIPO
$stmt = $db->prepare("SELECT * FROM equipos_duales WHERE id = ?");
$stmt->execute([$equipo_id]);
$equipo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$equipo) {
    header("Location: menu.php");
    exit();
}

// GUARDAR EVENTO
$mensaje = '';
if (isset($_POST['guardar'])) {
    $fecha = date('Y-m-d H:i:s');
    $equipo_a = trim($_POST['equipo_a'] ?? '');
    $equipo_b = trim($_POST['equipo_b'] ?? '');
    $estado_a = trim($_POST['estado_a'] ?? '');
    $estado_b = trim($_POST['estado_b'] ?? '');
    $observaciones = trim($_POST['observaciones'] ?? '');
    
    try {
        $insert = $db->prepare("INSERT INTO historial_duales (equipo_dual_id, equipo_a, equipo_b, estado_a, estado_b, fecha, responsable_nomina, observaciones) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $insert->execute([$equipo_id, $equipo_a, $equipo_b, $estado_a, $estado_b, $fecha, $_SESSION['nomina'], $observaciones]);
        
        // ACTUALIZAR ESTADO ACTUAL EN LA TABLA EQUIPOS_DUALES
        $update = $db->prepare("UPDATE equipos_duales SET estado_a = ?, estado_b = ? WHERE id = ?");
        $update->execute([$estado_a, $estado_b, $equipo_id]);
        
        $mensaje = '<div class="alerta-exito">✓ Evento registrado correctamente</div>';
    } catch (Exception $e) {
        $mensaje = '<div class="alerta-error">✗ Error al guardar: ' . $e->getMessage() . '</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Evento - <?php echo $equipo['nombre_grupo']; ?></title>
    <link rel="stylesheet" href="duales.css">
    <style>
        .formulario-container {
            max-width: 600px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: 600;
            color: #667eea;
            margin-bottom: 8px;
            font-size: 14px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
            font-family: inherit;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .botones {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        button {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            font-size: 14px;
        }

        .btn-guardar {
            background: #667eea;
            color: white;
        }

        .btn-guardar:hover {
            background: #764ba2;
        }

        .btn-cancelar {
            background: #e0e0e0;
            color: #333;
        }

        .btn-cancelar:hover {
            background: #d0d0d0;
        }

        .alerta-exito {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }

        .alerta-error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }

        .datos-equipo {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
        }

        .datos-equipo p {
            margin: 8px 0;
            font-size: 14px;
        }

        h2 {
            color: #667eea;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <span>Operador: <b><?php echo $_SESSION['nomina']; ?></b></span>
        <a href="index.php?logout=1" class="btn-salir">CERRAR SESIÓN</a>
    </div>

    <div class="formulario-container">
        <a href="menu.php" style="color: #667eea; text-decoration: none; margin-bottom: 20px; display: inline-block;">← Volver</a>
        
        <h2>Registrar Evento</h2>

        <div class="datos-equipo">
            <p><strong>Equipo Dual:</strong> <?php echo $equipo['nombre_grupo']; ?></p>
            <p><strong>Equipo A:</strong> <?php echo $equipo['equipo_a']; ?> (Estado: <span class="indicador estado-<?php echo strtolower($equipo['estado_a']); ?>"><?php echo $equipo['estado_a']; ?></span>)</p>
            <p><strong>Equipo B:</strong> <?php echo $equipo['equipo_b']; ?> (Estado: <span class="indicador estado-<?php echo strtolower($equipo['estado_b']); ?>"><?php echo $equipo['estado_b']; ?></span>)</p>
        </div>

        <?php echo $mensaje; ?>

        <form method="POST">
            <div class="form-group">
                <label for="equipo_a">Equipo A (Nombre/Descripción)</label>
                <input type="text" id="equipo_a" name="equipo_a" value="<?php echo $equipo['equipo_a']; ?>" required>
            </div>

            <div class="form-group">
                <label for="estado_a">Estado Equipo A</label>
                <select id="estado_a" name="estado_a" required>
                    <option value="<?php echo $equipo['estado_a']; ?>" selected><?php echo $equipo['estado_a']; ?></option>
                    <option value="Verde">Verde (Operativo)</option>
                    <option value="Amarillo">Amarillo (En revisión)</option>
                    <option value="Rojo">Rojo (No operativo)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="equipo_b">Equipo B (Nombre/Descripción)</label>
                <input type="text" id="equipo_b" name="equipo_b" value="<?php echo $equipo['equipo_b']; ?>" required>
            </div>

            <div class="form-group">
                <label for="estado_b">Estado Equipo B</label>
                <select id="estado_b" name="estado_b" required>
                    <option value="<?php echo $equipo['estado_b']; ?>" selected><?php echo $equipo['estado_b']; ?></option>
                    <option value="Verde">Verde (Operativo)</option>
                    <option value="Amarillo">Amarillo (En revisión)</option>
                    <option value="Rojo">Rojo (No operativo)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="observaciones">Observaciones</label>
                <textarea id="observaciones" name="observaciones" placeholder="Describe cualquier problema, acción realizada o nota importante..."></textarea>
            </div>

            <div class="botones">
                <button type="submit" name="guardar" class="btn-guardar">GUARDAR REGISTRO</button>
                <a href="menu.php" style="flex: 1; padding: 12px; text-decoration: none; text-align: center; background: #e0e0e0; color: #333; border-radius: 6px; font-weight: 600;">CANCELAR</a>
            </div>
        </form>
    </div>
</body>
</html>
