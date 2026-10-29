<?php
session_start();
include("../db.php");

// 1. Recibir el ID del equipo desde el botón "Historial"
$id_equipo = isset($_GET['id_equipo']) ? intval($_GET['id_equipo']) : 0;

try {
    // 2. Obtener el nombre del equipo y a qué área pertenece
    $stmtEq = $db->prepare("SELECT nombre_grupo, area_id FROM equipos_duales WHERE id = ?");
    $stmtEq->execute([$id_equipo]);
    $equipo = $stmtEq->fetch(PDO::FETCH_ASSOC);

    // SI EL EQUIPO NO EXISTE O EL ID ES 0, MOSTRAMOS UN ERROR AMIGABLE
    if (!$equipo) {
        echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'><title>Error</title>";
        echo "<style>body { font-family: sans-serif; background: #eef2f5; text-align: center; padding: 50px; } .caja { background: white; padding: 30px; border-radius: 10px; display: inline-block; box-shadow: 0 4px 15px rgba(0,0,0,0.1); } </style></head><body>";
        echo "<div class='caja'><h2>⚠️ Equipo no encontrado</h2>";
        echo "<p>El sistema intentó buscar el equipo con el <strong>ID: " . htmlspecialchars($id_equipo) . "</strong> pero no existe en la base de datos o no se envió el número.</p>";
        echo "<br><a href='index.php' style='background:#19355C; color:white; padding:10px 20px; text-decoration:none; border-radius:5px; font-weight:bold;'>⬅️ Volver al Menú Principal</a></div>";
        echo "</body></html>";
        exit;
    }

    $nombre_equipo = $equipo['nombre_grupo'];
    $id_area = $equipo['area_id'];

    // 3. Obtener el historial completo ordenado por la fecha de registro
    $sql = "SELECT * FROM historial_duales WHERE equipo_dual_id = ? ORDER BY fecha_registro DESC";
    $stmtHistorial = $db->prepare($sql);
    $stmtHistorial->execute([$id_equipo]);
    $historial = $stmtHistorial->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    die("Error en la BD: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial - <?= htmlspecialchars($nombre_equipo) ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #eef2f5; padding: 30px; }
        .container { width: 100%; max-width: 1200px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .header-area { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #19355C; padding-bottom: 15px; margin-bottom: 25px; }
        h2 { color: #19355C; font-size: 24px; text-transform: uppercase; margin: 0; }
        .btn-regresar { background: #19355C; color: white; text-decoration: none; padding: 10px 20px; border-radius: 6px; font-weight: bold; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background-color: #19355C; color: white; padding: 14px; text-align: center; text-transform: uppercase; font-size: 13px; }
        td { padding: 14px; border-bottom: 1px solid #ddd; text-align: center; font-size: 14px; }
        tr:hover { background-color: #f8f9fa; }

        .badge { padding: 6px 12px; border-radius: 12px; font-size: 12px; font-weight: bold; color: white; display: inline-block;}
        .operativo, .verde { background-color: #28a745; }
        .revisión, .amarillo { background-color: #ffc107; color: #333; }
        .falla, .rojo { background-color: #dc3545; }
        
        .btn-foto { background: #007bff; color: white; text-decoration: none; padding: 5px 10px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .btn-foto:hover { background: #0056b3; }

        /* --- ESTILOS DEL VISOR DE FOTOS (MODAL) --- */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            padding-top: 50px;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            margin: auto;
            display: block;
            max-width: 90%;
            max-height: 80vh;
            border-radius: 10px;
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.8);
            animation: zoom 0.3s ease-in-out;
        }

        #caption {
            margin: auto;
            display: block;
            width: 80%;
            max-width: 700px;
            text-align: center;
            color: #fff;
            padding: 15px 0;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        @keyframes zoom {
            from {
                transform: scale(0.5);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .close-modal {
            position: absolute;
            top: 20px;
            right: 40px;
            color: #f1f1f1;
            font-size: 40px;
            font-weight: bold;
            transition: 0.3s;
            cursor: pointer;
        }

        .close-modal:hover,
        .close-modal:focus {
            color: #ff4d4d;
            text-decoration: none;
        }
    </style>
    <script src="../alertas.js"></script>
</head>
<body>

<div class="container">
    <div class="header-area">
        <h2>Trazabilidad: <?= htmlspecialchars($nombre_equipo) ?></h2>
        <a href="equipos.php?id_area=<?= $id_area ?>" class="btn-regresar">⬅️ Volver a la Tabla</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Fecha y Hora</th>
                <th>Componente</th>
                <th>Status Reportado</th>
                <th>Acción Realizada</th>
                <th>Responsable</th>
                <th>Comentarios</th>
                <th>Evidencia</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($historial) > 0): ?>
                <?php foreach($historial as $reg): ?>
                    <tr>
                        <td><strong><?= date('d/m/Y H:i', strtotime($reg['fecha_registro'])) ?></strong></td>
                        
                        <td>Equipo <?= htmlspecialchars($reg['componente']) ?></td>
                        
                        <td>
                            <?php 
                                $clase = strtolower(str_replace(' ', '', $reg['status_general'] ?? ''));
                                echo "<span class='badge $clase'>" . htmlspecialchars($reg['status_general'] ?? 'N/A') . "</span>";
                            ?>
                        </td>
                        
                        <td><?= htmlspecialchars($reg['accion_mantenimiento']) ?></td>
                        <td><?= htmlspecialchars($reg['responsable']) ?></td>
                        <td><?= htmlspecialchars($reg['comentarios']) ?></td>
                        
                        <td>
                            <?php if(!empty($reg['evidencia_foto'])): ?>
                                <button onclick="abrirVisor('<?= urlencode($reg['evidencia_foto']) ?>', '<?= htmlspecialchars(addslashes($nombre_equipo)) ?>')" class="btn-foto" style="border:none; cursor:pointer; padding: 6px 12px; border-radius: 5px; background: #17a2b8; color: white; font-weight: bold;">
                                    📸 Ver Foto
                                </button>
                            <?php else: ?>
                                <span style="color: #999;">Sin Evidencia</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">No hay registros previos en el historial para este equipo.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div id="visorFoto" class="modal">
    <span class="close-modal" onclick="cerrarVisor()">&times;</span>
    <img class="modal-content" id="imgVisor">
    <div id="caption"></div>
</div>

<script>
    function abrirVisor(ruta, nombreEquipo) {
        var modal = document.getElementById("visorFoto");
        var img = document.getElementById("imgVisor");
        var captionText = document.getElementById("caption");

        modal.style.display = "block";
        // AQUÍ EL CAMBIO CLAVE: quitamos el ../
        img.src = "ver_evidencia.php?foto=" + ruta;
        captionText.innerHTML = "Evidencia fotográfica: " + nombreEquipo;
    }

    function cerrarVisor() {
        var modal = document.getElementById("visorFoto");
        modal.style.display = "none";
        document.getElementById("imgVisor").src = "";
    }

    window.onclick = function (event) {
        var modal = document.getElementById("visorFoto");
        if (event.target == modal) {
            cerrarVisor();
        }
    }
</script>

</body>
</html>