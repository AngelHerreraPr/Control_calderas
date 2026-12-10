<?php
session_start();
if (!isset($_SESSION['nomina'])) {
    header("Location: index.php");
    exit();
}
require_once '../db.php';
require_once 'evidencia_helper.php';

$ejecutar = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sincronizar']));
$base_evidencias = obtenerRutaBaseEvidencias(false);
$carpeta_ok = @is_dir($base_evidencias);

$resultados = [];
$contadores = ['actualizados' => 0, 'insertados' => 0, 'ya_existian' => 0];

if ($carpeta_ok) {
    $stmtEq = $db->query("
        SELECT e.id, e.nombre_grupo, e.equipo_a, e.equipo_b, a.nombre_area
        FROM equipos_duales e
        LEFT JOIN areas_duales a ON e.area_id = a.id
        ORDER BY e.id ASC
    ");
    $equipos = $stmtEq->fetchAll(PDO::FETCH_ASSOC);

    foreach ($equipos as $eq) {
        $fotos = obtenerTodasEvidenciasEquipo(
            $eq['nombre_area'] ?? '',
            $eq['equipo_a'] ?? '',
            $eq['equipo_b'] ?? ''
        );
        if (empty($fotos)) continue;

        // Agrupar por fecha YYYY-MM-DD
        $por_fecha = [];
        foreach ($fotos as $f) {
            $clave = $f['fecha_ymd'] ?: date('Y-m-d');
            $por_fecha[$clave][] = $f;
        }

        foreach ($por_fecha as $fecha_ymd => $lista_f) {
            // Construir el valor para evidencia_foto (compatible con varchar(255))
            $primera_ruta = $lista_f[0]['ruta'];
            $dir_primera = dirname($primera_ruta);
            $partes_guardar = [$primera_ruta];
            for ($i = 1; $i < count($lista_f); $i++) {
                $r_extra = $lista_f[$i]['ruta'];
                $item_extra = (dirname($r_extra) === $dir_primera) ? basename($r_extra) : $r_extra;
                if (strlen(implode('|', $partes_guardar) . '|' . $item_extra) <= 250) {
                    $partes_guardar[] = $item_extra;
                }
            }
            $valor_evidencia = implode('|', $partes_guardar);

            // Buscar si ya existe un registro en historial_duales para ese equipo y fecha
            $stmtBusca = $db->prepare("
                SELECT id, evidencia_foto
                FROM historial_duales
                WHERE equipo_dual_id = ? AND DATE(fecha_registro) = ?
                ORDER BY id DESC
                LIMIT 1
            ");
            $stmtBusca->execute([$eq['id'], $fecha_ymd]);
            $fila_existente = $stmtBusca->fetch(PDO::FETCH_ASSOC);

            $accion_texto = '';
            if ($fila_existente) {
                if (!empty($fila_existente['evidencia_foto'])) {
                    $accion_texto = 'Ya tenía evidencia en BD (sin cambios)';
                    $contadores['ya_existian']++;
                } else {
                    if ($ejecutar) {
                        $stmtUpd = $db->prepare("UPDATE historial_duales SET evidencia_foto = ? WHERE id = ?");
                        $stmtUpd->execute([$valor_evidencia, $fila_existente['id']]);
                        $accion_texto = '✅ Actualizado registro ID #' . $fila_existente['id'];
                    } else {
                        $accion_texto = 'Actualizará registro ID #' . $fila_existente['id'];
                    }
                    $contadores['actualizados']++;
                }
            } else {
                $ts_foto = $lista_f[0]['mtime'] ?: strtotime($fecha_ymd . ' 12:00:00');
                $fecha_hora_reg = $fecha_ymd . ' ' . date('H:i:s', $ts_foto);
                if ($ejecutar) {
                    $stmtIns = $db->prepare("
                        INSERT INTO historial_duales
                            (equipo_dual_id, evidencia_foto, accion_mantenimiento, responsable, numero_ot, fecha_registro, comentarios_a, comentarios_b)
                        VALUES
                            (?, ?, 'Evidencia recuperada del NAS', 'Sincronización NAS', 'N/A', ?, '', '')
                    ");
                    $stmtIns->execute([$eq['id'], $valor_evidencia, $fecha_hora_reg]);
                    $nuevo_id = $db->lastInsertId();
                    $accion_texto = '✅ Insertado nuevo registro ID #' . $nuevo_id;
                } else {
                    $accion_texto = 'Insertará registro nuevo para esta fecha';
                }
                $contadores['insertados']++;
            }

            $resultados[] = [
                'equipo_id' => $eq['id'],
                'equipo'    => $eq['nombre_grupo'],
                'area'      => $eq['nombre_area'],
                'fecha'     => date('d/m/Y', strtotime($fecha_ymd)),
                'fotos'     => count($partes_guardar),
                'ruta'      => $valor_evidencia,
                'accion'    => $accion_texto,
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sincronizar Evidencias NAS -> BD</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #eef2f5; margin: 0; padding: 25px; color: #333; }
        .card { max-width: 1150px; margin: 0 auto; background: #fff; padding: 25px 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); }
        .top { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #19355C; padding-bottom: 14px; margin-bottom: 18px; flex-wrap: wrap; gap: 10px; }
        h1 { margin: 0; color: #19355C; font-size: 22px; }
        .btn { padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: bold; border: none; cursor: pointer; font-size: 14px; }
        .btn-back { background: #19355C; color: #fff; }
        .btn-sync { background: #28a745; color: #fff; font-size: 16px; padding: 12px 24px; }
        .btn-sync:hover { background: #218838; }
        .resumen { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 18px; }
        .pill { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 10px 16px; border-radius: 8px; font-size: 14px; }
        .ok-box { background: #d4edda; border: 2px solid #28a745; color: #155724; padding: 14px 18px; border-radius: 8px; margin-bottom: 18px; font-weight: bold; }
        .warn-box { background: #fff3cd; border: 2px solid #ffc107; color: #856404; padding: 14px 18px; border-radius: 8px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 13px; }
        th { background: #19355C; color: #fff; padding: 10px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #e2e8f0; word-break: break-word; }
        code { background: #f8fafc; padding: 2px 5px; border-radius: 4px; font-size: 11.5px; color: #0f172a; }
    </style>
</head>
<body>
    <div class="card">
        <div class="top">
            <h1>🔄 Sincronizar Evidencias del NAS a la Base de Datos</h1>
            <a href="index.php" class="btn btn-back">⬅️ Volver al Menú Duales</a>
        </div>

        <?php if (!$carpeta_ok): ?>
            <div class="warn-box">
                ⚠️ No se pudo acceder a la carpeta de evidencias: <code><?= htmlspecialchars($base_evidencias) ?></code>
            </div>
        <?php else: ?>
            <?php if ($ejecutar): ?>
                <div class="ok-box">
                    ✅ Sincronización completada: <?= $contadores['actualizados'] ?> registros actualizados, <?= $contadores['insertados'] ?> registros insertados, <?= $contadores['ya_existian'] ?> ya tenían evidencia.
                </div>
            <?php endif; ?>

            <div class="resumen">
                <div class="pill">📂 Origen: <strong><?= htmlspecialchars($base_evidencias) ?></strong></div>
                <div class="pill">🔄 Por actualizar / actualizados: <strong><?= $contadores['actualizados'] ?></strong></div>
                <div class="pill">➕ Por insertar / insertados: <strong><?= $contadores['insertados'] ?></strong></div>
                <div class="pill">✔️ Ya en BD: <strong><?= $contadores['ya_existian'] ?></strong></div>
            </div>

            <?php if (!$ejecutar && ($contadores['actualizados'] > 0 || $contadores['insertados'] > 0)): ?>
                <form method="POST" style="margin-bottom: 18px;">
                    <button type="submit" name="sincronizar" value="1" class="btn btn-sync" onclick="return confirm('¿Deseas guardar en la tabla historial_duales todas las evidencias encontradas en el NAS?')">
                        ✅ Guardar estas evidencias en la Base de Datos
                    </button>
                </form>
            <?php endif; ?>

            <?php if (empty($resultados)): ?>
                <div class="warn-box">No se encontraron imágenes dentro de las carpetas de equipos en <code><?= htmlspecialchars($base_evidencias) ?></code>.</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Área</th>
                            <th>Equipo</th>
                            <th>Fecha</th>
                            <th>Fotos</th>
                            <th>Ruta a guardar en BD</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resultados as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['area']) ?></td>
                                <td>
                                    <a href="historial.php?id_equipo=<?= (int)$r['equipo_id'] ?>" style="color:#19355C; font-weight:bold;">
                                        <?= htmlspecialchars($r['equipo']) ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($r['fecha']) ?></td>
                                <td><strong><?= (int)$r['fotos'] ?></strong></td>
                                <td><code><?= htmlspecialchars($r['ruta']) ?></code></td>
                                <td><strong><?= htmlspecialchars($r['accion']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
