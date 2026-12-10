<?php
session_start();
if (!isset($_SESSION['nomina'])) {
    header("Location: index.php");
    exit();
}
include("../db.php");
require_once "evidencia_helper.php";

$id_area_activa = isset($_GET['id_area']) ? intval($_GET['id_area']) : null;
$equipos = [];
$nombre_area_activa = "";

if ($id_area_activa) {
    try {
        $stmtArea = $db->prepare("SELECT nombre_area FROM areas_duales WHERE id = ?");
        $stmtArea->execute([$id_area_activa]);
        $nombre_area_activa = $stmtArea->fetchColumn();

        if (!$nombre_area_activa) {
            die("Área no encontrada.");
        }

        // AQUÍ ESTÁ LA CORRECCIÓN DEL ERROR: Se quitaron status_general y comentarios
        $sql = "
            SELECT 
                e.id AS id_equipo, e.nombre_grupo, e.equipo_a, e.equipo_b, e.estado_a, e.estado_b,
                h.accion_mantenimiento, h.responsable, h.evidencia_foto, h.comentarios_a, h.comentarios_b, h.fecha_registro
            FROM equipos_duales e
            LEFT JOIN (
                SELECT h1.* FROM historial_duales h1
                INNER JOIN (
                    SELECT equipo_dual_id, MAX(id) as max_id 
                    FROM historial_duales 
                    GROUP BY equipo_dual_id
                ) h2 ON h1.equipo_dual_id = h2.equipo_dual_id AND h1.id = h2.max_id
            ) h ON e.id = h.equipo_dual_id
            WHERE e.area_id = ?
        ";
        $stmtEquipos = $db->prepare($sql);
        $stmtEquipos->execute([$id_area_activa]);
        $equipos = $stmtEquipos->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        die("Error en la BD: " . $e->getMessage());
    }
} else {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Equipos - <?= htmlspecialchars($nombre_area_activa) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, sans-serif; }
        body { background: #eef2f5; color: #333; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05); }
        .header-main { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #19355C; padding-bottom: 20px; margin-bottom: 20px; }
        .header-main h1 { color: #19355C; font-size: 24px; text-transform: uppercase; }
        .btn-regresar { background: #19355C; color: white; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: bold; margin-left:10px; }
        .table-responsive { overflow-x: auto; width: 100%; }
        table { width: 100%; border-collapse: collapse; white-space: nowrap; font-size: 14px; margin-top: 10px; }
        th { background-color: #19355C; color: white; padding: 14px; text-align: center; text-transform: uppercase; font-size: 13px; }
        td { padding: 14px; border-bottom: 1px solid #ddd; text-align: center; vertical-align: middle; }
        tr:hover { background-color: #f1f4f8; }
        .acciones-wrapper { display: flex; gap: 8px; justify-content: center; }
        .btn-registrar { background: #28a745; color: white; border: none; padding: 8px 12px; border-radius: 5px; font-weight: bold; text-decoration: none; font-size: 12px; }
        .btn-historial { background: #007bff; color: white; border: none; padding: 8px 12px; border-radius: 5px; font-weight: bold; text-decoration: none; font-size: 12px; }
        .badge { padding: 6px 12px; border-radius: 12px; font-size: 12px; font-weight: bold; color: white; display: inline-block; }
        .verde { background-color: #28a745; }
        .amarillo { background-color: #ffc107; color: #333; }
        .rojo { background-color: #dc3545; }
        .modal { display: none; position: fixed; z-index: 1000; padding-top: 50px; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.85); backdrop-filter: blur(5px); }
        .modal-content { margin: auto; display: block; max-width: 90%; max-height: 80vh; border-radius: 10px; box-shadow: 0 4px 25px rgba(0, 0, 0, 0.8); animation: zoom 0.3s ease-in-out; }
        #caption { margin: auto; display: block; width: 80%; max-width: 700px; text-align: center; color: #fff; padding: 15px 0; font-size: 18px; font-weight: bold; letter-spacing: 1px; }
        @keyframes zoom { from { transform: scale(0.5); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        .close-modal { position: absolute; top: 20px; right: 40px; color: #f1f1f1; font-size: 40px; font-weight: bold; transition: 0.3s; cursor: pointer; }
        .close-modal:hover { color: #ff4d4d; text-decoration: none; }
    </style>
    <script src="../alertas.js"></script>
</head>
<body>
    <div class="container">
        <div class="header-main">
            <h1>Área: <?= htmlspecialchars($nombre_area_activa) ?></h1>
            <div style="display: flex; align-items: center;">
                <a href="galeria_evidencias.php?area=<?= urlencode(preg_replace('/[^\w\.-]/u', '_', $nombre_area_activa)) ?>" class="btn-regresar" style="background:#17a2b8;">📸 Ver Evidencias</a>
                <a href="index.php" class="btn-regresar">⬅️ Volver al Menú</a>
            </div>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Equipo Dual</th>
                        <th>Equipo A</th>
                        <th>Equipo B</th>
                        <th>Estado A</th>
                        <th>Estado B</th>
                        <th>Status General</th>
                        <th>Evidencia</th>
                        <th>Acción Mtto</th>
                        <th>Trazabilidad / Registro</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($equipos) > 0): ?>
                        <?php foreach ($equipos as $eq): 
                            $est_a = $eq['estado_a'];
                            $est_b = $eq['estado_b'];
                            if ($est_a == 'Verde' && $est_b == 'Verde') { $status_calc = 'OK'; $clase_badge = 'verde'; }
                            elseif ($est_a == 'Rojo' && $est_b == 'Rojo') { $status_calc = 'No OK'; $clase_badge = 'rojo'; }
                            elseif (empty($est_a) && empty($est_b)) { $status_calc = 'Sin registro'; $clase_badge = ''; }
                            else { $status_calc = 'Revisión'; $clase_badge = 'amarillo'; }
                        ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($eq['nombre_grupo']) ?></strong></td>
                                <td><?= htmlspecialchars($eq['equipo_a']) ?></td>
                                <td><?= htmlspecialchars($eq['equipo_b']) ?></td>
                                <td><?= $eq['estado_a'] ? "<span class='badge ".strtolower($eq['estado_a'])."'>".$eq['estado_a']."</span>" : "-" ?></td>
                                <td><?= $eq['estado_b'] ? "<span class='badge ".strtolower($eq['estado_b'])."'>".$eq['estado_b']."</span>" : "-" ?></td>
                                <td><?= $clase_badge ? "<span class='badge $clase_badge'>$status_calc</span>" : "<span style='color:#999;'>$status_calc</span>" ?></td>
                                <td>
                                    <?php
                                        $fotos_eq = obtenerEvidenciasDual(
                                            $eq['evidencia_foto'] ?? '',
                                            $nombre_area_activa,
                                            $eq['equipo_a'] ?? '',
                                            $eq['equipo_b'] ?? '',
                                            $eq['fecha_registro'] ?? null,
                                            false
                                        );
                                        if (!empty($fotos_eq)):
                                            foreach ($fotos_eq as $f_item):
                                    ?>
                                        <button onclick="abrirVisor('<?= urlencode($f_item['ruta']) ?>', '<?= htmlspecialchars(addslashes($eq['nombre_grupo'])) ?>')" style="border:none; cursor:pointer; padding: 6px 10px; border-radius: 5px; background: #17a2b8; color: white; font-weight: bold; margin: 2px;"><?= htmlspecialchars($f_item['label']) ?></button>
                                    <?php endforeach; else: ?> Sin evidencia <?php endif; ?>
                                </td>
                                <td><?= $eq['accion_mantenimiento'] ? htmlspecialchars($eq['accion_mantenimiento']) : '-' ?></td>
                                <td>
                                    <div class="acciones-wrapper">
                                        <a href="historial.php?id_equipo=<?= $eq['id_equipo'] ?>" class="btn-historial">📜 Historial</a>
                                        <a href="registro_evento.php?id_equipo=<?= $eq['id_equipo'] ?>" class="btn-registrar">➕ Registro</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="9" style="padding: 30px;">No se encontraron equipos registrados en esta área.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div id="visorFoto" class="modal">
        <span class="close-modal" onclick="cerrarVisor()">&times;</span>
        <img class="modal-content" id="imgVisor">
        <div id="caption"></div>
    </div>
    <script>
        function abrirVisor(ruta, nombreEquipo) {
            document.getElementById("visorFoto").style.display = "block";
            document.getElementById("imgVisor").src = "./ver_evidencia.php?foto=" + ruta;
            document.getElementById("caption").innerHTML = "Evidencia fotográfica: " + nombreEquipo;
        }
        function cerrarVisor() { document.getElementById("visorFoto").style.display = "none"; document.getElementById("imgVisor").src = ""; }
        window.onclick = function(e) { if (e.target == document.getElementById("visorFoto")) cerrarVisor(); }
    </script>
</body>
</html>