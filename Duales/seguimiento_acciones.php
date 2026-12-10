<?php
session_start();
date_default_timezone_set('America/Mexico_City');

if (!isset($_SESSION['nomina'])) {
    header("Location: index.php");
    exit();
}
include("../db.php");

try {
    // Buscamos solo los registros que tengan una "Acción de mantenimiento" escrita
    $sql = "SELECT 
                h.id,
                h.fecha_registro,
                a.nombre_area,
                e.nombre_grupo,
                h.comentarios_a,
                h.comentarios_b,
                h.accion_mantenimiento,
                h.fecha_compromiso,
                h.responsable,
                h.numero_ot
            FROM historial_duales h
            INNER JOIN equipos_duales e ON h.equipo_dual_id = e.id
            INNER JOIN areas_duales a ON e.area_id = a.id
            WHERE h.accion_mantenimiento IS NOT NULL AND h.accion_mantenimiento != ''
            ORDER BY h.fecha_registro DESC";
            
    $stmt = $db->query($sql);
    $acciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Seguimiento de Acciones - Duales</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; margin: 0; padding: 20px; color: #333; }
        .container { max-width: 1200px; margin: auto; background: white; padding: 25px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .header-top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #19355C; padding-bottom: 15px; margin-bottom: 20px; }
        h1 { color: #19355C; margin: 0; font-size: 24px; display: flex; align-items: center; gap: 10px; }
        .btn-volver { background: #6c757d; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; font-weight: bold; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 13px; }
        th { background-color: #19355C; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; vertical-align: top; }
        tr:hover { background-color: #f8f9fa; }
        
        .badge-area { background: #e9ecef; color: #555; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .fecha-c { color: #d35400; font-weight: bold; }
        .accion-texto { color: #0d47a1; font-weight: bold; }
        .fecha-reg { color: #888; font-size: 11px; }
    </style>
</head>
<body>

    <div class="container">
        <div class="header-top">
            <h1>📋 Seguimiento de Acciones (Duales)</h1>
            <a href="index.php" class="btn-volver">⬅ Volver al Inicio</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Fecha Reporte</th>
                    <th>Área / Equipo</th>
                    <th>Falla Reportada (Comentarios)</th>
                    <th>Acción de Mantenimiento</th>
                    <th>Fecha Compromiso</th>
                    <th>Responsable</th>
                    <th>OT</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($acciones) > 0): ?>
                    <?php foreach ($acciones as $acc): ?>
                        <tr>
                            <td>
                                <span class="fecha-reg"><?= date('d/m/Y H:i', strtotime($acc['fecha_registro'])) ?></span>
                            </td>
                            <td>
                                <span class="badge-area"><?= htmlspecialchars($acc['nombre_area']) ?></span><br>
                                <strong><?= htmlspecialchars($acc['nombre_grupo']) ?></strong>
                            </td>
                            <td>
                                <?php if (!empty($acc['comentarios_a'])) echo "<strong>A:</strong> " . htmlspecialchars($acc['comentarios_a']) . "<br>"; ?>
                                <?php if (!empty($acc['comentarios_b'])) echo "<strong>B:</strong> " . htmlspecialchars($acc['comentarios_b']); ?>
                            </td>
                            <td class="accion-texto"><?= nl2br(htmlspecialchars((string)($acc['accion_mantenimiento'] ?? ''))) ?></td>
                            <td class="fecha-c"><?= htmlspecialchars((string)($acc['fecha_compromiso'] ?? '-')) ?></td>
                            <td><strong><?= htmlspecialchars((string)($acc['responsable'] ?? '-')) ?></strong></td>
                            <td><?= htmlspecialchars((string)($acc['numero_ot'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 30px; color: #777;">No hay acciones de mantenimiento registradas aún.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>
</html>