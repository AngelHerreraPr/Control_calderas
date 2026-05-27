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

// OBTENER HISTORIAL
$historial = $db->prepare("SELECT * FROM historial_duales WHERE equipo_dual_id = ? ORDER BY fecha DESC");
$historial->execute([$equipo_id]);
$registros = $historial->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial - <?php echo $equipo['nombre_grupo']; ?></title>
    <link rel="stylesheet" href="duales.css">
    <style>
        .historial-container {
            max-width: 1000px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .historial-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 15px;
        }

        h2 {
            margin: 0;
            color: #667eea;
        }

        .tarjeta-registro {
            border-left: 4px solid #667eea;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-radius: 6px;
            transition: box-shadow 0.3s;
        }

        .tarjeta-registro:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .registro-fecha {
            font-weight: 600;
            color: #667eea;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .registro-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 10px;
        }

        .registro-item {
            font-size: 13px;
        }

        .registro-item strong {
            color: #667eea;
            display: block;
            margin-bottom: 3px;
        }

        .registro-observaciones {
            background: white;
            padding: 10px;
            border-radius: 4px;
            font-size: 13px;
            margin-top: 10px;
            font-style: italic;
            color: #555;
            border-left: 2px solid #764ba2;
        }

        .registro-responsable {
            font-size: 12px;
            color: #999;
            margin-top: 10px;
            text-align: right;
        }

        .sin-registros {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .btn-volver {
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-volver:hover {
            background: #764ba2;
        }

        @media (max-width: 768px) {
            .registro-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <span>Operador: <b><?php echo $_SESSION['nomina']; ?></b></span>
        <a href="index.php?logout=1" class="btn-salir">CERRAR SESIÓN</a>
    </div>

    <div class="historial-container">
        <div class="historial-header">
            <div>
                <h2>Historial - <?php echo $equipo['nombre_grupo']; ?></h2>
                <p style="margin: 8px 0; color: #666; font-size: 13px;">
                    Equipo A: <strong><?php echo $equipo['equipo_a']; ?></strong> | 
                    Equipo B: <strong><?php echo $equipo['equipo_b']; ?></strong>
                </p>
            </div>
            <a href="menu.php" class="btn-volver">← Volver</a>
        </div>

        <?php if (count($registros) > 0): ?>
            <?php foreach ($registros as $reg): ?>
                <div class="tarjeta-registro">
                    <div class="registro-fecha">
                        📅 <?php echo date('d/m/Y H:i', strtotime($reg['fecha'])); ?>
                    </div>
                    
                    <div class="registro-grid">
                        <div class="registro-item">
                            <strong>Equipo A</strong>
                            <?php echo $reg['equipo_a']; ?>
                            <br>
                            <span class="indicador estado-<?php echo strtolower($reg['estado_a']); ?>">
                                <?php echo $reg['estado_a']; ?>
                            </span>
                        </div>
                        <div class="registro-item">
                            <strong>Equipo B</strong>
                            <?php echo $reg['equipo_b']; ?>
                            <br>
                            <span class="indicador estado-<?php echo strtolower($reg['estado_b']); ?>">
                                <?php echo $reg['estado_b']; ?>
                            </span>
                        </div>
                    </div>

                    <?php if (!empty($reg['observaciones'])): ?>
                        <div class="registro-observaciones">
                            💬 <?php echo nl2br(htmlspecialchars($reg['observaciones'])); ?>
                        </div>
                    <?php endif; ?>

                    <div class="registro-responsable">
                        Registrado por: <strong><?php echo $reg['responsable_nomina']; ?></strong>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="sin-registros">
                <p>📭 No hay registros de historial para este equipo</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
