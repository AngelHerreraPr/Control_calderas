<?php
session_start();
include("../db.php");
require_once "evidencia_helper.php";

// 1. Recibir el ID del equipo desde el botón "Historial"
$id_equipo = isset($_GET['id_equipo']) ? intval($_GET['id_equipo']) : 0;

try {
    // 2. Obtener el nombre del equipo y a qué área pertenece
    $stmtEq = $db->prepare("SELECT e.nombre_grupo, e.area_id, e.equipo_a, e.equipo_b, a.nombre_area FROM equipos_duales e LEFT JOIN areas_duales a ON e.area_id = a.id WHERE e.id = ?");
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

    // 4. Escanear todas las fotos del equipo en el NAS/local y agruparlas por fecha (YYYY-MM-DD)
    $todas_fotos_equipo = obtenerTodasEvidenciasEquipo(
        $equipo['nombre_area'] ?? '',
        $equipo['equipo_a'] ?? '',
        $equipo['equipo_b'] ?? ''
    );
    $fotos_por_fecha = [];
    foreach ($todas_fotos_equipo as $f_eq) {
        $clave_f = $f_eq['fecha_ymd'] ?: 'sin_fecha';
        $fotos_por_fecha[$clave_f][] = $f_eq;
    }
    $fechas_en_tabla = [];
    foreach ($historial as $h_row) {
        if (!empty($h_row['fecha_registro'])) {
            $fechas_en_tabla[date('Y-m-d', strtotime($h_row['fecha_registro']))] = true;
        }
    }
    $fotos_otras_fechas = [];
    foreach ($todas_fotos_equipo as $f_eq) {
        if (empty($f_eq['fecha_ymd']) || !isset($fechas_en_tabla[$f_eq['fecha_ymd']])) {
            $fotos_otras_fechas[] = $f_eq;
        }
    }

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

        .badge { padding: 6px 12px; border-radius: 12px; font-size: 12px; font-weight: bold; color: white; background-color: #64748b; display: inline-block;}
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

    <?php if (!empty($fotos_otras_fechas)): ?>
        <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-left: 5px solid #17a2b8; border-radius: 8px; padding: 14px 18px; margin-bottom: 18px;">
            <div style="font-weight: bold; color: #0c4a6e; margin-bottom: 8px; font-size: 14px;">
                📸 Evidencias encontradas en el NAS para este equipo (<?= count($fotos_otras_fechas) ?>):
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                <?php foreach ($fotos_otras_fechas as $idx_of => $f_of):
                    $lbl_of = etiquetaEvidenciaDual($f_of['ruta'], $idx_of, count($fotos_otras_fechas)) . ' (' . $f_of['fecha_fmt'] . ')';
                ?>
                    <button onclick="abrirVisor('<?= urlencode($f_of['ruta']) ?>', '<?= htmlspecialchars(addslashes($nombre_equipo . ' — ' . $f_of['fecha_fmt'])) ?>')" class="btn-foto" style="border:none; cursor:pointer; padding: 7px 12px; border-radius: 6px; background: #17a2b8; color: white; font-weight: bold;">
                        <?= htmlspecialchars($lbl_of) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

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
                        
                        <td><?= !empty($reg['componente']) ? 'Equipo ' . htmlspecialchars((string)$reg['componente']) : htmlspecialchars(($equipo['equipo_a'] ?? 'A') . ' / ' . ($equipo['equipo_b'] ?? 'B')) ?></td>
                        
                        <td>
                            <?php 
                                $status_txt = !empty($reg['status_general']) ? $reg['status_general'] : (!empty($reg['estatus_ot']) ? $reg['estatus_ot'] : 'Registrado');
                                $clase = strtolower(str_replace(' ', '', $status_txt));
                                echo "<span class='badge $clase'>" . htmlspecialchars((string)$status_txt) . "</span>";
                            ?>
                        </td>
                        
                        <td><?= htmlspecialchars((string)($reg['accion_mantenimiento'] ?? '-')) ?></td>
                        <td><?= htmlspecialchars((string)($reg['responsable'] ?? '-')) ?></td>
                        <td>
                            <?php
                                $com_partes = [];
                                if (!empty($reg['comentarios_a'])) $com_partes[] = '<strong>A:</strong> ' . htmlspecialchars((string)$reg['comentarios_a']);
                                if (!empty($reg['comentarios_b'])) $com_partes[] = '<strong>B:</strong> ' . htmlspecialchars((string)$reg['comentarios_b']);
                                if (empty($com_partes) && !empty($reg['comentarios'])) $com_partes[] = htmlspecialchars((string)$reg['comentarios']);
                                echo !empty($com_partes) ? implode('<br>', $com_partes) : '-';
                            ?>
                        </td>
                        
                        <td>
                            <?php
                                $fotos_reg = obtenerEvidenciasDual(
                                    $reg['evidencia_foto'] ?? '',
                                    $equipo['nombre_area'] ?? '',
                                    $equipo['equipo_a'] ?? '',
                                    $equipo['equipo_b'] ?? '',
                                    $reg['fecha_registro'] ?? null,
                                    true
                                );
                                // Si no hubo por ruta exacta, revisar el índice escaneado por fecha (incluye filemtime)
                                if (empty($fotos_reg) && !empty($reg['fecha_registro'])) {
                                    $f_ymd = date('Y-m-d', strtotime($reg['fecha_registro']));
                                    if (!empty($fotos_por_fecha[$f_ymd])) {
                                        $tot_f = count($fotos_por_fecha[$f_ymd]);
                                        foreach ($fotos_por_fecha[$f_ymd] as $idx_f => $f_nas) {
                                            $fotos_reg[] = [
                                                'ruta'  => $f_nas['ruta'],
                                                'label' => etiquetaEvidenciaDual($f_nas['ruta'], $idx_f, $tot_f)
                                            ];
                                        }
                                    }
                                }
                                if (!empty($fotos_reg)):
                                    foreach ($fotos_reg as $f_item):
                            ?>
                                <button onclick="abrirVisor('<?= urlencode($f_item['ruta']) ?>', '<?= htmlspecialchars(addslashes($nombre_equipo)) ?>')" class="btn-foto" style="border:none; cursor:pointer; padding: 6px 10px; border-radius: 5px; background: #17a2b8; color: white; font-weight: bold; margin: 2px;">
                                    <?= htmlspecialchars($f_item['label']) ?>
                                </button>
                            <?php endforeach; else: ?>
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