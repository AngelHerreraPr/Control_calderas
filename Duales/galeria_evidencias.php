<?php
session_start();
if (!isset($_SESSION['nomina'])) {
    header("Location: index.php");
    exit();
}
require_once '../config.php';
require_once 'evidencia_helper.php';

$base_nas = obtenerRutaBaseEvidencias(false);
$nas_accesible = @is_dir($base_nas);
$ext_permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

$imagenes = [];
$areas_disponibles = [];
$equipos_disponibles = [];
$meses_disponibles = [];
$error_escaneo = '';

if ($nas_accesible) {
    try {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base_nas, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($it as $file) {
            if (!$file->isFile()) continue;
            $ext = strtolower($file->getExtension());
            if (!in_array($ext, $ext_permitidas, true)) continue;

            $full_path = $file->getPathname();
            $rel_path = ltrim(substr($full_path, strlen($base_nas)), DIRECTORY_SEPARATOR);
            $rel_web = str_replace(DIRECTORY_SEPARATOR, '/', $rel_path);
            $partes = explode('/', $rel_web);

            $area_raw = $partes[0] ?? 'General';
            $equipo_raw = count($partes) >= 3 ? $partes[1] : 'Sin Equipo';
            $mes_raw = count($partes) >= 4 ? $partes[2] : '';
            $dia_raw = count($partes) >= 5 ? $partes[3] : '';
            $nombre_archivo = end($partes);

            $mtime = @$file->getMTime() ?: 0;

            $imagenes[] = [
                'ruta'      => $rel_web,
                'area_raw'  => $area_raw,
                'area'      => str_replace('_', ' ', $area_raw),
                'equipo_raw'=> $equipo_raw,
                'equipo'    => str_replace('_', ' ', $equipo_raw),
                'mes'       => $mes_raw,
                'dia'       => str_replace('_', ' ', $dia_raw),
                'archivo'   => $nombre_archivo,
                'mtime'     => $mtime,
                'fecha_fmt' => $mtime ? date('d/m/Y H:i', $mtime) : '-',
            ];

            $areas_disponibles[$area_raw] = str_replace('_', ' ', $area_raw);
            $equipos_disponibles[$equipo_raw] = str_replace('_', ' ', $equipo_raw);
            if ($mes_raw !== '') {
                $meses_disponibles[$mes_raw] = $mes_raw;
            }
        }

        // Más recientes primero
        usort($imagenes, function ($a, $b) {
            return $b['mtime'] <=> $a['mtime'];
        });

        asort($areas_disponibles);
        asort($equipos_disponibles);
        krsort($meses_disponibles);
    } catch (Exception $e) {
        $error_escaneo = $e->getMessage();
    }
}

// Filtros
$filtro_area = isset($_GET['area']) ? trim((string)$_GET['area']) : '';
$filtro_equipo = isset($_GET['equipo']) ? trim((string)$_GET['equipo']) : '';
$filtro_mes = isset($_GET['mes']) ? trim((string)$_GET['mes']) : '';
$filtro_q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';

$imagenes_filtradas = array_filter($imagenes, function ($img) use ($filtro_area, $filtro_equipo, $filtro_mes, $filtro_q) {
    if ($filtro_area !== '' && strcasecmp($img['area_raw'], $filtro_area) !== 0) return false;
    if ($filtro_equipo !== '' && strcasecmp($img['equipo_raw'], $filtro_equipo) !== 0) return false;
    if ($filtro_mes !== '' && $img['mes'] !== $filtro_mes) return false;
    if ($filtro_q !== '') {
        $texto = strtolower($img['area'] . ' ' . $img['equipo'] . ' ' . $img['mes'] . ' ' . $img['dia'] . ' ' . $img['archivo']);
        if (strpos($texto, strtolower($filtro_q)) === false) return false;
    }
    return true;
});
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galería de Evidencias - Duales</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, sans-serif; }
        body { background: #eef2f5; color: #333; margin: 0; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; background: #fff; padding: 25px 30px; border-radius: 14px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); }
        .header-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; border-bottom: 3px solid #19355C; padding-bottom: 16px; margin-bottom: 20px; }
        .header-top h1 { margin: 0; color: #19355C; font-size: 24px; }
        .btn-back { background: #19355C; color: #fff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-weight: bold; font-size: 14px; }
        .btn-back:hover { background: #122847; }

        .filtros { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; background: #f8fafc; padding: 16px; border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 20px; align-items: end; }
        .filtros label { display: block; font-size: 12px; font-weight: bold; color: #475569; margin-bottom: 5px; }
        .filtros select, .filtros input { width: 100%; padding: 9px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; background: #fff; }
        .filtros-acciones { display: flex; gap: 8px; }
        .btn-filtrar { background: #17a2b8; color: #fff; border: none; padding: 10px 16px; border-radius: 6px; font-weight: bold; cursor: pointer; flex: 1; }
        .btn-limpiar { background: #64748b; color: #fff; text-decoration: none; padding: 10px 14px; border-radius: 6px; font-weight: bold; font-size: 13px; text-align: center; }

        .resumen { font-size: 14px; color: #475569; margin-bottom: 16px; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
        .alerta-nas { background: #fff3cd; border: 2px solid #ffc107; color: #856404; padding: 18px; border-radius: 10px; line-height: 1.6; }
        .alerta-nas code { background: #fff; padding: 2px 6px; border-radius: 4px; color: #b91c1c; font-weight: bold; }

        .grid-galeria { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 18px; }
        .card-foto { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.05); transition: transform 0.2s, box-shadow 0.2s; display: flex; flex-direction: column; }
        .card-foto:hover { transform: translateY(-3px); box-shadow: 0 8px 18px rgba(0,0,0,0.1); }
        .thumb-wrap { width: 100%; height: 180px; background: #0f172a; display: flex; align-items: center; justify-content: center; cursor: pointer; overflow: hidden; }
        .thumb-wrap img { width: 100%; height: 100%; object-fit: cover; }
        .card-info { padding: 12px; font-size: 12.5px; display: flex; flex-direction: column; gap: 4px; flex: 1; }
        .tag-area { display: inline-block; background: #e0f2fe; color: #0369a1; font-weight: bold; padding: 2px 8px; border-radius: 999px; font-size: 11px; align-self: flex-start; }
        .txt-equipo { font-weight: bold; color: #1e293b; font-size: 13.5px; word-break: break-word; }
        .txt-meta { color: #64748b; font-size: 11.5px; }
        .card-footer { padding: 10px 12px; border-top: 1px solid #f1f5f9; display: flex; gap: 8px; }
        .btn-ver { flex: 1; background: #17a2b8; color: #fff; border: none; padding: 7px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 12px; }
        .btn-descargar { background: #e2e8f0; color: #334155; text-decoration: none; padding: 7px 10px; border-radius: 6px; font-weight: bold; font-size: 12px; }

        .vacio { text-align: center; padding: 45px 20px; color: #64748b; background: #f8fafc; border-radius: 10px; border: 1px dashed #cbd5e1; }

        /* Modal visor */
        .modal { display: none; position: fixed; z-index: 1000; padding-top: 40px; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.88); backdrop-filter: blur(4px); }
        .modal-content { margin: auto; display: block; max-width: 92%; max-height: 80vh; border-radius: 10px; box-shadow: 0 4px 25px rgba(0,0,0,0.8); }
        #caption { margin: auto; display: block; width: 85%; max-width: 800px; text-align: center; color: #fff; padding: 14px 0; font-size: 16px; font-weight: bold; }
        .close-modal { position: absolute; top: 18px; right: 35px; color: #fff; font-size: 40px; font-weight: bold; cursor: pointer; }
        .close-modal:hover { color: #ff6b6b; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-top">
            <h1>📸 Galería de Evidencias — Equipos Duales</h1>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="sincronizar_evidencias.php" class="btn-back" style="background:#28a745;">🔄 Sincronizar con BD</a>
                <a href="index.php" class="btn-back">⬅️ Volver al Menú Duales</a>
            </div>
        </div>

        <?php if (!$nas_accesible): ?>
            <div class="alerta-nas">
                <strong>⚠️ No se pudo acceder a la carpeta del NAS desde el servidor web.</strong><br>
                Ruta configurada en <code>config.php</code>: <code><?= htmlspecialchars(NAS_DUALES) ?></code><br>
                Verifica que el servidor tenga conexión a la red <code>192.168.1.119</code> y que el servicio de Apache/WAMP cuente con permisos para leer la carpeta compartida.
            </div>
        <?php else: ?>
            <?php if ($error_escaneo !== ''): ?>
                <div class="alerta-nas" style="margin-bottom: 16px;">
                    <strong>⚠️ Aviso al escanear carpetas:</strong> <?= htmlspecialchars($error_escaneo) ?>
                </div>
            <?php endif; ?>

            <form method="GET" class="filtros">
                <div>
                    <label for="f_area">Área</label>
                    <select name="area" id="f_area">
                        <option value="">Todas las áreas</option>
                        <?php foreach ($areas_disponibles as $k => $v): ?>
                            <option value="<?= htmlspecialchars($k) ?>" <?= strcasecmp($filtro_area, $k) === 0 ? 'selected' : '' ?>><?= htmlspecialchars($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="f_equipo">Equipo</label>
                    <select name="equipo" id="f_equipo">
                        <option value="">Todos los equipos</option>
                        <?php foreach ($equipos_disponibles as $k => $v): ?>
                            <option value="<?= htmlspecialchars($k) ?>" <?= strcasecmp($filtro_equipo, $k) === 0 ? 'selected' : '' ?>><?= htmlspecialchars($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="f_mes">Mes (Año_Mes)</label>
                    <select name="mes" id="f_mes">
                        <option value="">Todos los meses</option>
                        <?php foreach ($meses_disponibles as $m): ?>
                            <option value="<?= htmlspecialchars($m) ?>" <?= $filtro_mes === $m ? 'selected' : '' ?>><?= htmlspecialchars($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="f_q">Buscar</label>
                    <input type="text" name="q" id="f_q" value="<?= htmlspecialchars($filtro_q) ?>" placeholder="Nombre, día, archivo...">
                </div>
                <div class="filtros-acciones">
                    <button type="submit" class="btn-filtrar">🔍 Filtrar</button>
                    <a href="galeria_evidencias.php" class="btn-limpiar">Limpiar</a>
                </div>
            </form>

            <div class="resumen">
                <span>Mostrando <strong><?= count($imagenes_filtradas) ?></strong> de <strong><?= count($imagenes) ?></strong> evidencias encontradas en el NAS.</span>
                <span>Origen: <code><?= htmlspecialchars(NAS_DUALES) ?></code></span>
            </div>

            <?php if (count($imagenes_filtradas) > 0): ?>
                <div class="grid-galeria">
                    <?php foreach ($imagenes_filtradas as $img):
                        $url_img = 'ver_evidencia.php?foto=' . urlencode($img['ruta']);
                        $titulo_modal = $img['area'] . ' — ' . $img['equipo'] . ' (' . $img['fecha_fmt'] . ')';
                    ?>
                        <div class="card-foto">
                            <div class="thumb-wrap" onclick="abrirVisor('<?= htmlspecialchars($url_img, ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($titulo_modal), ENT_QUOTES) ?>')">
                                <img src="<?= htmlspecialchars($url_img) ?>" alt="<?= htmlspecialchars($img['archivo']) ?>" loading="lazy">
                            </div>
                            <div class="card-info">
                                <span class="tag-area"><?= htmlspecialchars($img['area']) ?></span>
                                <div class="txt-equipo"><?= htmlspecialchars($img['equipo']) ?></div>
                                <div class="txt-meta">📅 <?= htmlspecialchars($img['fecha_fmt']) ?> <?= $img['mes'] ? ' · ' . htmlspecialchars($img['mes']) : '' ?> <?= $img['dia'] ? ' / ' . htmlspecialchars($img['dia']) : '' ?></div>
                                <div class="txt-meta">📄 <?= htmlspecialchars($img['archivo']) ?></div>
                            </div>
                            <div class="card-footer">
                                <button type="button" class="btn-ver" onclick="abrirVisor('<?= htmlspecialchars($url_img, ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($titulo_modal), ENT_QUOTES) ?>')">🔍 Ampliar</button>
                                <a href="<?= htmlspecialchars($url_img) ?>" download="<?= htmlspecialchars($img['archivo']) ?>" class="btn-descargar">⬇️</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="vacio">
                    <h3>No se encontraron imágenes con los filtros actuales.</h3>
                    <p>Si acabas de subir evidencias, asegúrate de haber actualizado <code>Duales/guardar_dual.php</code> en el servidor.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div id="visorFoto" class="modal">
        <span class="close-modal" onclick="cerrarVisor()">&times;</span>
        <img class="modal-content" id="imgVisor" alt="Evidencia">
        <div id="caption"></div>
    </div>

    <script>
        function abrirVisor(url, titulo) {
            document.getElementById('visorFoto').style.display = 'block';
            document.getElementById('imgVisor').src = url;
            document.getElementById('caption').textContent = titulo;
        }
        function cerrarVisor() {
            document.getElementById('visorFoto').style.display = 'none';
            document.getElementById('imgVisor').src = '';
        }
        window.addEventListener('click', function(e) {
            if (e.target === document.getElementById('visorFoto')) cerrarVisor();
        });
        window.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') cerrarVisor();
        });
    </script>
</body>
</html>
