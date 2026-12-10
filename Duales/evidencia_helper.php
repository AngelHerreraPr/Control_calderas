<?php
require_once __DIR__ . '/../config.php';

/**
 * Devuelve la carpeta base de evidencias:
 * 1) Usa NAS_DUALES si está accesible (servidor en planta).
 * 2) Si el NAS no responde (ej. pruebas en localhost), usa Duales/evidencias/.
 */
function obtenerRutaBaseEvidencias($crear_local = false) {
    static $nas_ok = null;
    static $nas_base = null;
    if ($nas_ok === null) {
        $nas_base = rtrim(str_replace('/', DIRECTORY_SEPARATOR, NAS_DUALES), DIRECTORY_SEPARATOR);
        $nas_ok = @is_dir($nas_base);
    }
    if ($nas_ok) {
        return $nas_base;
    }
    $local = __DIR__ . DIRECTORY_SEPARATOR . 'evidencias';
    if ($crear_local && !is_dir($local)) {
        @mkdir($local, 0777, true);
    }
    return $local;
}

/**
 * Devuelve una lista de evidencias [['ruta' => ..., 'label' => ...], ...]
 * 1) Primero lee lo guardado en la columna evidencia_foto de la BD.
 * 2) Si está vacía en la BD, busca automáticamente en la carpeta del NAS (o local) de ese equipo/fecha.
 */
function obtenerEvidenciasDual($evidencia_bd, $nombre_area, $equipo_a, $equipo_b, $fecha_registro = null, $solo_dia = false) {
    $resultado = [];

    // 1. Si ya viene guardado en la BD
    if (!empty($evidencia_bd)) {
        $partes = array_values(array_filter(array_map('trim', explode('|', (string)$evidencia_bd))));
        $dir_base = '';
        foreach ($partes as $idx => $ruta) {
            if ($idx === 0) {
                $pos = strrpos($ruta, '/');
                $dir_base = ($pos !== false) ? substr($ruta, 0, $pos + 1) : '';
                $ruta_final = $ruta;
            } else {
                $ruta_final = (strpos($ruta, '/') === false) ? ($dir_base . $ruta) : $ruta;
            }
            $resultado[] = [
                'ruta'  => $ruta_final,
                'label' => etiquetaEvidenciaDual($ruta_final, $idx, count($partes))
            ];
        }
        return $resultado;
    }

    // 2. Respaldo automático en NAS o carpeta local
    $nas_base = obtenerRutaBaseEvidencias(false);
    if (!@is_dir($nas_base)) {
        return [];
    }

    $folderArea = preg_replace('/[^\w\.-]/u', '_', (string)$nombre_area);
    $folderEquipo = preg_replace('/[^\w\.-]/u', '_', (string)$equipo_a . '_' . (string)$equipo_b);
    $ext_ok = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    $encontradas = [];

    // Buscar primero en la carpeta exacta del día del registro
    if (!empty($fecha_registro)) {
        $ts = strtotime($fecha_registro);
        if ($ts !== false) {
            $rel_dia = $folderArea . '/' . $folderEquipo . '/' . date('Y_m', $ts) . '/Dia_' . date('d', $ts);
            $dir_dia = $nas_base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel_dia);
            if (@is_dir($dir_dia)) {
                $archivos = @scandir($dir_dia) ?: [];
                foreach ($archivos as $f) {
                    if ($f === '.' || $f === '..') continue;
                    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                    if (in_array($ext, $ext_ok, true)) {
                        $encontradas[] = $rel_dia . '/' . $f;
                    }
                }
            }
        }
    }

    // Si no hubo en el día exacto y no se restringe solo a ese día (ej. tabla equipos.php), buscar la más reciente del equipo
    if (empty($encontradas) && !$solo_dia) {
        $rel_eq = $folderArea . '/' . $folderEquipo;
        $dir_eq = $nas_base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel_eq);
        if (@is_dir($dir_eq)) {
            $ultimas = [];
            try {
                $it = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($dir_eq, FilesystemIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($it as $file) {
                    if (!$file->isFile()) continue;
                    $ext = strtolower($file->getExtension());
                    if (!in_array($ext, $ext_ok, true)) continue;
                    $full = $file->getPathname();
                    $rel = str_replace(DIRECTORY_SEPARATOR, '/', ltrim(substr($full, strlen($nas_base)), DIRECTORY_SEPARATOR));
                    $ultimas[] = ['ruta' => $rel, 'mtime' => @$file->getMTime() ?: 0];
                }
            } catch (Exception $e) {
                // Ignorar errores de lectura de subcarpetas
            }
            if (!empty($ultimas)) {
                usort($ultimas, function ($a, $b) { return $b['mtime'] <=> $a['mtime']; });
                // Tomar hasta las 2 más recientes del mismo día
                $dia_reciente = dirname($ultimas[0]['ruta']);
                foreach ($ultimas as $u) {
                    if (dirname($u['ruta']) === $dia_reciente) {
                        $encontradas[] = $u['ruta'];
                        if (count($encontradas) >= 2) break;
                    }
                }
            }
        }
    }

    foreach ($encontradas as $idx => $ruta_final) {
        $resultado[] = [
            'ruta'  => $ruta_final,
            'label' => etiquetaEvidenciaDual($ruta_final, $idx, count($encontradas))
        ];
    }

    return $resultado;
}

function etiquetaEvidenciaDual($ruta, $idx, $total) {
    if (stripos($ruta, 'evidencia_A_') !== false) return '📸 Foto A';
    if (stripos($ruta, 'evidencia_B_') !== false) return '📸 Foto B';
    if ($total > 1) return '📸 Foto ' . ($idx + 1);
    return '📸 Ver Foto';
}

/**
 * Escanea todas las evidencias de un equipo específico en el NAS (o carpeta local)
 * y devuelve un arreglo con ruta, fecha_ymd (deducida de la carpeta o filemtime), fecha_fmt y archivo.
 */
function obtenerTodasEvidenciasEquipo($nombre_area, $equipo_a, $equipo_b) {
    $base = obtenerRutaBaseEvidencias(false);
    if (!@is_dir($base)) {
        return [];
    }

    $folderArea = preg_replace('/[^\w\.-]/u', '_', (string)$nombre_area);
    $folderEquipo = preg_replace('/[^\w\.-]/u', '_', (string)$equipo_a . '_' . (string)$equipo_b);
    $dir_eq = $base . DIRECTORY_SEPARATOR . $folderArea . DIRECTORY_SEPARATOR . $folderEquipo;
    if (!@is_dir($dir_eq)) {
        return [];
    }

    $ext_ok = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $lista = [];

    try {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir_eq, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($it as $file) {
            if (!$file->isFile()) continue;
            $ext = strtolower($file->getExtension());
            if (!in_array($ext, $ext_ok, true)) continue;

            $full = $file->getPathname();
            $rel = str_replace(DIRECTORY_SEPARATOR, '/', ltrim(substr($full, strlen($base)), DIRECTORY_SEPARATOR));
            $mtime = @$file->getMTime() ?: 0;

            // Intentar deducir la fecha YYYY-MM-DD desde la ruta (.../YYYY_MM/Dia_DD/...) o desde filemtime
            $fecha_ymd = '';
            if (preg_match('#/(\d{4})_(\d{1,2})/Dia_(\d{1,2})/#i', $rel, $m)) {
                $fecha_ymd = sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
            } elseif ($mtime > 0) {
                $fecha_ymd = date('Y-m-d', $mtime);
            }

            $lista[] = [
                'ruta'      => $rel,
                'fecha_ymd' => $fecha_ymd,
                'fecha_fmt' => $fecha_ymd ? date('d/m/Y', strtotime($fecha_ymd)) : ($mtime ? date('d/m/Y', $mtime) : '-'),
                'mtime'     => $mtime,
                'archivo'   => $file->getFilename(),
            ];
        }
    } catch (Exception $e) {
        return [];
    }

    usort($lista, function ($a, $b) { return $b['mtime'] <=> $a['mtime']; });
    return $lista;
}
