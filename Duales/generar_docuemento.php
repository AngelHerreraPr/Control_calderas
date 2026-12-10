<?php
session_start();
date_default_timezone_set('America/Mexico_City');
include("../db.php");

if (!isset($_SESSION['nomina'])) { exit(); }

$fecha = $_GET['fecha'] ?? date('Y-m-d');
$area_id = $_GET['area'] ?? 'todas';

try {
    $area_nombre = "Todas las Áreas";
    $sql = "SELECT 
                a.nombre_area, 
                e.nombre_grupo, 
                e.equipo_a, 
                e.equipo_b, 
                e.estado_a, 
                e.estado_b,
                h.id AS historial_id,
                h.comentarios_a, 
                h.comentarios_b, 
                h.accion_mantenimiento, 
                h.responsable, 
                h.fecha_compromiso, 
                h.numero_ot
            FROM equipos_duales e
            INNER JOIN areas_duales a ON e.area_id = a.id
            LEFT JOIN (
                SELECT h1.* FROM historial_duales h1
                INNER JOIN (
                    SELECT equipo_dual_id, MAX(id) as max_id FROM historial_duales 
                    WHERE DATE(fecha_registro) = ?
                    GROUP BY equipo_dual_id
                ) h2 ON h1.id = h2.max_id
            ) h ON e.id = h.equipo_dual_id ";
            
    $params = [$fecha];
    if ($area_id !== 'todas') {
        $sql .= " WHERE a.id = ? ";
        $params[] = $area_id;
        $stmtArea = $db->prepare("SELECT nombre_area FROM areas_duales WHERE id = ?");
        $stmtArea->execute([$area_id]);
        $area_nombre = $stmtArea->fetchColumn() ?: "Área Filtrada";
    }
    $sql .= " ORDER BY a.id ASC, e.id ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

    ob_start();
    ?>
    <style>
        .hoja-carta { width: 29.7cm; min-height: 21cm; padding: 0.5cm; margin: auto; font-family: Arial, sans-serif; background: white; }
        .tabla-reporte { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 8px; }
        .tabla-reporte th { background: #d9e1f2; border: 1px solid #000; padding: 5px; }
        .tabla-reporte td { border: 1px solid #000; padding: 5px; text-align: center; }
        .firmas-container { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 50px; }
        .firma-espacio { border-top: 1px solid #000; height: 40px; margin-top: 5px; }
    </style>

    <div class="hoja-carta">
        <h1 style="text-align: center; font-size: 18px; text-transform: uppercase; margin-bottom: 20px;">
            REVISIÓN DE EQUIPOS DUALES
        </h1>

        <table class="tabla-reporte">
            <thead>
                <tr>
                    <th>Equipo</th>
                    <th>Eq. A</th>
                    <th>Eq. B</th>
                    <th>Est. A</th>
                    <th>Est. B</th>
                    <th>Status</th>
                    <th>Comentarios</th>
                    <th>Acción Mtto</th>
                    <th>F. Comp.</th>
                    <th>Responsable</th>
                    <th># Solicitud</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($registros as $reg): 
                ?>
                    <tr>
                        <td><strong><?= htmlspecialchars((string)($reg['nombre_grupo'] ?? '')) ?></strong></td>
                        <td><?= htmlspecialchars((string)($reg['equipo_a'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($reg['equipo_b'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($reg['estado_a'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($reg['estado_b'] ?? '')) ?></td>
                        <td><?= ($reg['estado_a']=='Verde' && $reg['estado_b']=='Verde') ? 'OK' : 'Rev' ?></td>
                        <td style="text-align: left;"><?= htmlspecialchars(trim((string)($reg['comentarios_a'] ?? '') . " " . (string)($reg['comentarios_b'] ?? ''))) ?></td>
                        <td><?= htmlspecialchars((string)($reg['accion_mantenimiento'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($reg['fecha_compromiso'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($reg['responsable'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($reg['numero_ot'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="firmas-container">
            <div class="firma-box">
                <div class="firma-espacio"></div>Gerente de Mantenimiento
            </div>
            <div class="firma-box">
                <div class="firma-espacio"></div>Gerente de Producción
            </div>
            <div class="firma-box">
                <div class="firma-espacio"></div>Gerente de Calidad
            </div>
        </div>
    </div>
    <?php
    $html_content = ob_get_clean();
    $stmtInsert = $db->prepare("INSERT INTO documentos_seguimiento (fecha_origen, area_nombre, generado_por, contenido_html) VALUES (?, ?, 'Sistema', ?)");
    $stmtInsert->execute([$fecha, $area_nombre, $html_content]);
    header("Location: Ver_documento.php?id=" . $db->lastInsertId());
    exit();
} catch (Exception $e) { die("Error"); }
?>