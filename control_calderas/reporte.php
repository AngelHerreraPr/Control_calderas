<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");
date_default_timezone_set('America/Mexico_City');
include("../db.php");

if (!isset($_SESSION['nomina'])) {
    header("Location: ../index.php");
    exit();
}

$ahora_c = get_fecha_hora_centro();
$fecha_filtro = isset($_GET['f']) ? $_GET['f'] : $ahora_c->format('Y-m-d');
$caldera_filtro = isset($_GET['c']) ? $_GET['c'] : 'todas';

// ==========================================
// OPTIMIZACIÓN EXTREMA: PRE-CARGA MASIVA
// ==========================================

$config = [];
$query_params = $db->query("SELECT parametro_slug, valor_minimo, valor_maximo FROM configuracion_parametros");
while ($r = $query_params->fetch(PDO::FETCH_ASSOC)) {
    $config[$r['parametro_slug']] = ['min' => $r['valor_minimo'], 'max' => $r['valor_maximo']];
}

// Esquema de bloques para calderas y calentadores: cada 2 horas hasta 2026-11-29 (Rev. 000); cada 4 horas desde 2026-11-30 (Rev. 001)
$fecha_cambio_4h = '2026-11-30';
$intervalo_calderas = ($fecha_filtro >= $fecha_cambio_4h) ? 4 : 2;

// Control de revisión del formato: 000 (14-JUL-26) hasta 2026-11-29; 001 (30-NOV-26) del 2026-11-30 en adelante
$fecha_cambio_rev = '2026-11-30';
$es_rev_001 = ($fecha_filtro >= $fecha_cambio_rev);
$num_revision = $es_rev_001 ? '001' : '000';
$fecha_revision_doc = $es_rev_001 ? '30-NOV-26' : '14-JUL-26';
$fecha_emision_doc  = $es_rev_001 ? '30-NOV-26' : '14-JUL-26';

// Caché Calderas (Día actual)
$sql_calderas = "SELECT * FROM registros WHERE fecha = ? ORDER BY id DESC";
$stmt_calderas = $db->prepare($sql_calderas);
$stmt_calderas->execute([$fecha_filtro]);
$cache_calderas = [];

foreach($stmt_calderas->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $cal = $row['caldera'];
    $h_num = (int)substr($row['hora'], 0, 2);
    $bloque_str = str_pad(floor($h_num / $intervalo_calderas) * $intervalo_calderas, 2, "0", STR_PAD_LEFT) . ":00";
    
    $tiene_presion = (!empty($row['presion']));
    $es_fo = (strpos(strtoupper($row['verif_flama'] ?? ''), 'F.O.') !== false);
    
    if ($tiene_presion || ($es_fo && !in_array($row['hora'], ['07:00:00', '19:00:00', '08:00:00', '09:00:00', '20:00:00', '21:00:00']))) {
        if (!isset($cache_calderas[$cal][$bloque_str])) {
            $cache_calderas[$cal][$bloque_str] = $row;
        }
    }
}

// Caché de Gas (Todo el año cargado en 1 consulta)
$fecha_dt = new DateTime($fecha_filtro);
$anio_actual = $fecha_dt->format('Y');
$primer_dia_mes = $fecha_dt->format('Y-m-01');
$ultimo_dia_mes = $fecha_dt->format('Y-m-t');

$dia_semana_num = (int)$fecha_dt->format('N'); 
$lunes_dt = clone $fecha_dt;
if ($dia_semana_num > 1) { $lunes_dt->modify('-' . ($dia_semana_num - 1) . ' days'); }

$dias_semana = [];
$nombres_dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
for ($i = 0; $i < 7; $i++) {
    $clon = clone $lunes_dt;
    if ($i > 0) $clon->modify("+$i days");
    $dias_semana[] = [
        'fecha' => $clon->format('Y-m-d'),
        'label_grafica' => substr($nombres_dias[$i], 0, 3) . ' (' . $clon->format('d/m') . ')',
        'label_tabla' => $nombres_dias[$i] . ' ' . $clon->format('d/m/Y')
    ];
}

$fecha_inicio_gas = min($dias_semana[0]['fecha'], "$anio_actual-01-01");
$fecha_fin_gas = max($dias_semana[6]['fecha'], "$anio_actual-12-31");

// AÑADIMOS EL CAMPO NOMINA A LA CONSULTA DE GAS
$sql_gas = "SELECT caldera, fecha, hora, control_gas, verif_flama, nomina FROM registros 
            WHERE fecha >= ? AND fecha <= ? 
            AND ((hora >= '07:00:00' AND hora <= '09:59:59') OR (hora >= '19:00:00' AND hora <= '21:59:59'))
            AND (control_gas IS NOT NULL OR verif_flama = 'F.O.') ORDER BY id DESC";
$stmt_gas = $db->prepare($sql_gas);
$stmt_gas->execute([$fecha_inicio_gas, $fecha_fin_gas]);
$cache_gas = [];

foreach($stmt_gas->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $cal = $row['caldera'];
    $f = $row['fecha'];
    $turno = ((int)substr($row['hora'], 0, 2) < 12) ? 'M' : 'N';
    if (!isset($cache_gas[$cal][$f][$turno])) {
        $cache_gas[$cal][$f][$turno] = $row;
    }
}

// Caché de Calentadores
$sql_calentadores = "SELECT * FROM registros_diarios_calentadores WHERE fecha = ? ORDER BY hora ASC";
$stmt_cal = $db->prepare($sql_calentadores);
$stmt_cal->execute([$fecha_filtro]);
$datos_calentadores = $stmt_cal->fetchAll(PDO::FETCH_ASSOC);

$horas_columnas = ["08:00", "10:00", "12:00", "14:00", "16:00", "18:00", "20:00", "22:00", "00:00", "02:00", "04:00", "06:00"];
$horas_columnas_calderas = ($intervalo_calderas === 4)
    ? ["08:00", "12:00", "16:00", "20:00", "00:00", "04:00"]
    : $horas_columnas;

function getData($caldera, $hora, $campo, $fecha) {
    global $cache_calderas, $cache_gas;

    if ($campo === 'control_gas') {
        $turno = ($hora === '06:00') ? 'M' : (($hora === '18:00') ? 'N' : null);
        if ($turno && isset($cache_gas[$caldera][$fecha][$turno])) {
            $row_gas = $cache_gas[$caldera][$fecha][$turno];
            if (strpos(strtoupper($row_gas['verif_flama'] ?? ''), 'F.O.') !== false) return "F.O.";
            return $row_gas['control_gas'] ?? '';
        }
        return ""; 
    }

    if (isset($cache_calderas[$caldera][$hora])) {
        $row = $cache_calderas[$caldera][$hora];
        $flama_texto = isset($row['verif_flama']) ? (string)$row['verif_flama'] : '';
        $es_fo = (strpos(strtoupper($flama_texto), 'F.O.') !== false);
        if ($es_fo && $campo !== 'hora' && $campo !== 'nomina') return "F.O.";
        if (isset($row[$campo]) && $row[$campo] !== "") return $row[$campo];
    }
    return "";
}

function color($v, $min, $max, $tipo = 'rango') {
    if ($v === "" || $v === null) return "";
    if ($v === "F.O.") return "background-color: #e49a32 !important; border: 1px solid #c47b1c !important; color: #ffffff !important; font-weight: bold;";
    $ok = "background-color: #2e8b57 !important; border: 1px solid #257447 !important; color: #ffffff !important; font-weight: bold;";
    $err = "background-color: #c94436 !important; border: 1px solid #a9362c !important; color: #ffffff !important; font-weight: bold;";
    if ($tipo == 'rango') return ($v >= $min && $v <= $max) ? $ok : $err;
    if ($tipo == 'igual') return ($v == $min) ? $ok : $err;
    if ($tipo == 'menor') return ($v <= $max) ? $ok : $err;
}

function colorTexto($v) {
    if ($v === "" || $v === null) return "";
    if ($v === "F.O.") return "background-color: #e49a32 !important; border: 1px solid #c47b1c !important; color: #ffffff !important; font-weight: bold;";
    $ok_vals = ["OK", "Sin Fugas", "Ninguna", "Realizada", "SI", "Sí", "si", "sí"];
    $err_vals = ["Falla", "Con Fugas", "Activas", "No Realizada", "NO", "No", "no"];
    $ok = "background-color: #2e8b57 !important; border: 1px solid #257447 !important; color: #ffffff !important; font-weight: bold;";
    $err = "background-color: #c94436 !important; border: 1px solid #a9362c !important; color: #ffffff !important; font-weight: bold;";
    if (in_array($v, $ok_vals)) return $ok;
    if (in_array($v, $err_vals)) return $err;
    if ($v === "No Aplica" || $v === "N/A") return "background-color: #f1f5f9 !important; color: #64748b !important;";
    return "";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Bitácora Calderas</title>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <link rel="stylesheet" href="reporte.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

    <style>
        .doc-header { width: 100%; border-collapse: collapse; margin-bottom: 20px; background-color: white; }
        .doc-header td { border: 1px solid #000; text-align: center; vertical-align: middle; font-family: Arial, sans-serif; padding: 0; }
        .doc-header-logo { width: 20%; padding: 10px !important; }
        .doc-header-logo img { max-width: 120px; height: auto; }
        .doc-header-title { width: 50%; font-size: 16px; font-weight: bold; text-transform: uppercase; }
        .doc-header-meta { width: 30%; padding: 0 !important; }
        .doc-header-meta table { width: 100%; border-collapse: collapse; height: 100%; margin: 0; }
        .doc-header-meta table td { border: none; border-bottom: 1px solid #000; text-align: left; padding: 4px 8px; font-size: 11px; font-weight: bold; }
        .doc-header-meta table tr:last-child td { border-bottom: none; }
        .title-caldera { font-size: 15px; font-weight: bold; margin-bottom: 5px; display: flex; justify-content: space-between; }
        th, td { font-size: 12.5px; height: 24px; padding: 3px 4px; }
        
        .param-name {
            text-align: left; background: #f9f9f9 !important; font-weight: bold;
            width: 230px; max-width: 230px; padding: 4px 7px !important; font-size: 12px !important; line-height: 1.2;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }

        .col-rango-ok, .col-rango-err {
            width: 86px !important;
            max-width: 86px !important;
            font-size: 10.5px !important;
            padding: 2px 3px !important;
            line-height: 1.15 !important;
            white-space: nowrap;
        }
        .th-rango-ok {
            background-color: #2e8b57 !important;
            border: 1px solid #257447 !important;
            color: #ffffff !important;
        }
        .th-rango-err {
            background-color: #c94436 !important;
            border: 1px solid #a9362c !important;
            color: #ffffff !important;
        }

        .tabla-cambios {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto !important;
            margin-top: -18px;
            margin-bottom: 24px;
            font-size: 11px;
        }
        .tabla-cambios th {
            background: #19355C !important;
            color: #ffffff !important;
            font-size: 11px !important;
            padding: 4px 8px !important;
            height: auto !important;
            text-align: left;
        }
        .tabla-cambios td {
            border: 1px solid #000;
            padding: 3px 8px !important;
            height: auto !important;
            font-size: 11px !important;
            text-align: left;
        }
        .tabla-cambios td.rev-col {
            width: 75px;
            text-align: center;
            font-weight: bold;
        }
        .tabla-cambios td.fecha-col {
            width: 105px;
            text-align: center;
            white-space: nowrap;
        }
        .tabla-cambios tr.rev-activa td {
            background-color: #e8f4fd !important;
            font-weight: bold;
        }

        .rangos-wrap {
            float: right; display: inline-flex; gap: 4px; margin-left: 6px;
        }
        .rango-verde {
            background: #d4edda; color: #155724; border: 1px solid #c3e6cb;
            padding: 1px 5px; border-radius: 4px; font-size: 9px; font-weight: bold;
        }
        .rango-rojo {
            background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;
            padding: 1px 5px; border-radius: 4px; font-size: 9px; font-weight: bold;
        }
        .badge-info-gas {
            display: block; font-size: 9px; color: #555; background: #f1f5f9; 
            padding: 3px 5px; border-radius: 4px; border: 1px solid #e2e8f0; 
            margin-top: 4px; font-weight: normal; white-space: nowrap;
        }
        
        @media print {
            @page {
                size: landscape;
                margin: 0;
            }
            * {
                box-sizing: border-box !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            html, body {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                background: #fff !important;
                zoom: 1 !important;
            }
            .tabs-container, .no-print { display: none !important; }
            .tab-content {
                padding: 0 !important;
                border: none !important;
                margin: 0 !important;
                width: 100% !important;
            }
            .seccion-impresion {
                width: 100% !important;
                padding: 7mm 9mm !important;
                margin: 0 !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                page-break-after: always !important;
                break-after: page !important;
            }
            .seccion-impresion:last-child {
                page-break-after: auto !important;
                break-after: auto !important;
            }
            .doc-header {
                width: 100% !important;
                table-layout: fixed !important;
                margin: 0 0 8px 0 !important;
            }
            .doc-header-logo { width: 20% !important; padding: 6px !important; }
            .doc-header-logo img { max-width: 105px !important; max-height: 52px !important; }
            .doc-header-title { width: 50% !important; font-size: 14px !important; padding: 4px 8px !important; }
            .doc-header-meta { width: 30% !important; padding: 0 !important; }
            .doc-header-meta table { width: 100% !important; table-layout: fixed !important; margin: 0 !important; }
            .doc-header-meta table td {
                padding: 2px 7px !important;
                font-size: 9.5px !important;
                line-height: 1.2 !important;
                height: auto !important;
            }
            .title-caldera {
                font-size: 12.5px !important;
                margin: 4px 0 6px 0 !important;
                padding-bottom: 2px !important;
            }
            table {
                width: 100% !important;
                table-layout: fixed !important;
                border-collapse: collapse !important;
                font-size: 10.5px !important;
                line-height: 1.2 !important;
                margin: 0 0 8px 0 !important;
            }
            th, td {
                height: auto !important;
                padding: 3.5px 4px !important;
                font-size: 10.5px !important;
                line-height: 1.2 !important;
                white-space: nowrap !important;
            }
            .param-name {
                width: 210px !important;
                max-width: 210px !important;
                font-size: 10.5px !important;
                padding: 3.5px 6px !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
            }
            .col-rango-ok, .col-rango-err {
                width: 78px !important;
                max-width: 78px !important;
                font-size: 9.5px !important;
                padding: 3px 3px !important;
            }
            .tabla-cambios {
                width: 100% !important;
                table-layout: auto !important;
                margin-top: 6px !important;
                margin-bottom: 0 !important;
            }
            .tabla-cambios th, .tabla-cambios td {
                font-size: 9.5px !important;
                padding: 3px 7px !important;
                height: auto !important;
                line-height: 1.2 !important;
                white-space: normal !important;
            }
        }
    </style>
</head>
<body>

    <div class="no-print" style="display: flex; gap: 15px; align-items: center; width: 100%; margin-bottom: 20px;">
        <form method="GET" style="display: flex; gap: 15px; align-items: center; width: 100%;">
            <div>
                <b>Fecha:</b>
                <input type="date" name="f" value="<?php echo $fecha_filtro; ?>" onchange="this.form.submit()">
            </div>
            <div>
                <b>Visualizar:</b>
                <select name="c" onchange="this.form.submit()">
                    <option value="todas" <?php if ($caldera_filtro == 'todas') echo 'selected'; ?>>Ambas Calderas</option>
                    <option value="Caldera Myrggo" <?php if ($caldera_filtro == 'Caldera Myrggo') echo 'selected'; ?>>Solo Myrggo</option>
                    <option value="Caldera Cleaver Brooks" <?php if ($caldera_filtro == 'Caldera Cleaver Brooks') echo 'selected'; ?>>Solo Cleaver</option>
                </select>
            </div>
            <button type="button" onclick="window.print()">Imprimir Selección</button>
            <a href="menu.php" style="margin-left:auto; text-decoration: none; color: #1a73e8; font-weight: bold; border: 1px solid #1a73e8; padding: 5px 10px; border-radius: 4px;">⬅ Volver al Menú</a>
        </form>
    </div>

   <div class="tabs-container no-print" style="margin-bottom: 20px;">
        <button class="tab-link active" onclick="abrirReporte(event, 'Calderas')">Reporte Calderas</button>
        <button class="tab-link" onclick="abrirReporte(event, 'Calentadores')">Reporte Calentadores</button>
        <button class="tab-link" onclick="abrirReporte(event, 'Gas')">Reporte de Gas</button>
        <button class="tab-link" onclick="abrirReporte(event, 'ControlCambios')">Control de Cambios</button>
    </div>

<!-- ============================================== -->
<!-- PESTAÑA 1: CALDERAS                            -->
<!-- ============================================== -->
<div id="Calderas" class="tab-content" style="display:block;">
    <?php
    $calderas_a_mostrar = [];
    if ($caldera_filtro == 'todas') {
        $calderas_a_mostrar = ['Caldera Myrggo', 'Caldera Cleaver Brooks'];
    } else if ($caldera_filtro != '') {
        $calderas_a_mostrar = [$caldera_filtro];
    }

    $parametros_caldera = [
        ['slug' => 'hora', 'nombre' => 'Hora del Registro', 'tipo' => 'info'],
        ['slug' => 'nomina', 'nombre' => 'Registrado por', 'tipo' => 'info'],
        ['slug' => 'presion', 'nombre' => 'Presión de Vapor (bar)', 'tipo' => 'rango', 'config_slug' => 'presion'],
        ['slug' => 'nivel_caldera', 'nombre' => 'Nivel agua Caldera (%)', 'tipo' => 'rango', 'config_slug' => 'nivel_caldera'],
        ['slug' => 'nivel_condensados', 'nombre' => 'Nivel Tqe condensados (%)', 'tipo' => 'rango', 'config_slug' => 'nivel_condensados'],
        ['slug' => 'temp_agua', 'nombre' => 'Temp Agua alimentación (°C)', 'tipo' => 'rango', 'config_slug' => 'temp_agua'],
        ['slug' => 'sdd', 'nombre' => 'SDD (ppm)', 'tipo' => 'rango', 'config_slug' => 'sdd'],
        ['slug' => 'ph', 'nombre' => 'pH', 'tipo' => 'rango', 'config_slug' => 'ph'],
        ['slug' => 'dureza', 'nombre' => 'Dureza (ppm)', 'tipo' => 'igual', 'config_slug' => 'dureza'],
        ['slug' => 'conductividad', 'nombre' => 'Conductividad (µS/cm)', 'tipo' => 'menor', 'config_slug' => 'conductividad'],
        ['slug' => 'oxigeno', 'nombre' => 'Oxígeno disuelto (ppm)', 'tipo' => 'menor', 'config_slug' => 'oxigeno'],
        ['slug' => 'verif_flama', 'nombre' => 'Verif. Flama / Combustión', 'tipo' => 'texto'],
        ['slug' => 'verif_fugas', 'nombre' => 'Verif. Fugas Gas / Vapor', 'tipo' => 'texto'],
        ['slug' => 'verif_alarmas', 'nombre' => 'Verif. Alarmas Activas', 'tipo' => 'texto'],
        ['slug' => 'purga_realizada', 'nombre' => 'Purga Realizada (8, 12 y 4)', 'tipo' => 'texto'],
    ];

    foreach ($calderas_a_mostrar as $caldera_nombre) {
        echo "<div class='seccion-impresion'>";
        echo "
        <table class='doc-header'>
            <tr>
                <td class='doc-header-logo'><img src='../Logo Progel_small.jpg' alt='Progel'></td>
                <td class='doc-header-title'>BITÁCORA DIARIA DE CALDERAS VAPOR</td>
                <td class='doc-header-meta'>
                    <table>
                        <tr><td>Codigo: MAN F 029</td></tr>
                        <tr><td>Revisión: {$num_revision}</td></tr>
                        <tr><td>Fecha de Revisión: {$fecha_revision_doc}</td></tr>
                        <tr><td>Fecha de Emisión: {$fecha_emision_doc}</td></tr>
                        <tr><td>Página: 1 de 1</td></tr>
                    </table>
                </td>
            </tr>
        </table>";
        echo "<div class='title-caldera'><span>Equipo: {$caldera_nombre}</span><span>Fecha: {$fecha_filtro}</span></div>";
        $colspan_calderas = count($horas_columnas_calderas) + 3;
        echo "<table>";
        echo "<thead><tr class='header-blue'><th>Parámetro</th><th class='col-rango-ok th-rango-ok'>✓ Rango OK</th><th class='col-rango-err th-rango-err'>✕ Fuera Rango</th>";
        foreach ($horas_columnas_calderas as $hora) {
            echo "<th>{$hora}</th>";
        }
        echo "</tr></thead><tbody>";

        foreach ($parametros_caldera as $p) {
            if ($p['slug'] == 'verif_flama') {
                echo "<tr><td colspan='{$colspan_calderas}' class='seccion-texto'>Verificaciones de Seguridad de Turno</td></tr>";
            }
            if ($p['slug'] == 'purga_realizada') {
                echo "<tr><td colspan='{$colspan_calderas}' class='seccion-texto' style='background-color: #e0f2fe; color: #0369a1; font-weight: bold;'>Control de Purgas</td></tr>";
            }
            $txt_verde_cal = '';
            $txt_rojo_cal = '';
            if ($p['tipo'] !== 'info' && $p['tipo'] !== 'texto' && isset($config[$p['config_slug']])) {
                $c_r = $config[$p['config_slug']];
                $v_min = (float)$c_r['min'];
                $v_max = (float)$c_r['max'];
                if ($p['tipo'] === 'rango') {
                    $txt_verde_cal = "{$v_min} - {$v_max}";
                    $txt_rojo_cal = "<{$v_min} ó >{$v_max}";
                } elseif ($p['tipo'] === 'igual') {
                    $txt_verde_cal = "= {$v_max}";
                    $txt_rojo_cal = "≠ {$v_max}";
                } elseif ($p['tipo'] === 'menor') {
                    $txt_verde_cal = "≤ {$v_max}";
                    $txt_rojo_cal = "> {$v_max}";
                }
            } elseif ($p['tipo'] === 'texto') {
                $mapa_ok = ['verif_flama' => 'OK', 'verif_fugas' => 'Sin Fugas', 'verif_alarmas' => 'Ninguna', 'purga_realizada' => 'SI'];
                $mapa_err = ['verif_flama' => 'Falla', 'verif_fugas' => 'Con Fugas', 'verif_alarmas' => 'Activas', 'purga_realizada' => 'NO'];
                $txt_verde_cal = $mapa_ok[$p['slug']] ?? '';
                $txt_rojo_cal = $mapa_err[$p['slug']] ?? '';
            }
            $estilo_col_ok = ($txt_verde_cal !== '') ? "background-color: #2e8b57 !important; border: 1px solid #257447 !important; color: #ffffff !important; font-weight: bold;" : "background-color: #f9f9f9 !important; color: #999;";
            $estilo_col_err = ($txt_rojo_cal !== '') ? "background-color: #c94436 !important; border: 1px solid #a9362c !important; color: #ffffff !important; font-weight: bold;" : "background-color: #f9f9f9 !important; color: #999;";
            echo "<tr><td class='param-name' title='".htmlspecialchars($p['nombre'])."'>{$p['nombre']}</td><td class='col-rango-ok' style='{$estilo_col_ok}'>" . ($txt_verde_cal !== '' ? $txt_verde_cal : '-') . "</td><td class='col-rango-err' style='{$estilo_col_err}'>" . ($txt_rojo_cal !== '' ? $txt_rojo_cal : '-') . "</td>";
            foreach ($horas_columnas_calderas as $hora) {
                $valor = getData($caldera_nombre, $hora, $p['slug'], $fecha_filtro);
                $estilo = '';
                if ($p['tipo'] !== 'info' && $p['tipo'] !== 'texto' && isset($config[$p['config_slug']])) {
                    $cfg = $config[$p['config_slug']];
                    $min_val = ($p['tipo'] === 'igual') ? $cfg['max'] : $cfg['min'];
                    $estilo = color($valor, $min_val, $cfg['max'], $p['tipo']);
                } elseif ($p['tipo'] === 'texto') {
                    $estilo = colorTexto($valor);
                }
                echo "<td style='{$estilo}'>{$valor}</td>";
            }
            echo "</tr>";
        }
        echo "</tbody></table>";
        echo "</div>";
    }
    ?>
</div>

<!-- ============================================== -->
<!-- PESTAÑA 2: CALENTADORES                        -->
<!-- ============================================== -->
<div id="Calentadores" class="tab-content" style="display:none;">
    <?php
    $datos_calentadores_pivot = [];
    foreach ($datos_calentadores as $row) {
        $equipo = $row['equipo'];
        $hora_registro = substr($row['hora'], 0, 2);
        $hora_bloque = str_pad(floor((int)$hora_registro / $intervalo_calderas) * $intervalo_calderas, 2, "0", STR_PAD_LEFT) . ":00";
        $datos_calentadores_pivot[$equipo][$hora_bloque] = $row;
    }

    $config_calentadores = [
        'CALENTADOR KEWANEE L3S-300-GO' => [
            'presion_trabajo' => ['tipo' => 'igual', 'min' => 1, 'max' => 1],
            'temperatura'     => ['tipo' => 'igual', 'min' => 100, 'max' => 100],
            'ph_alimentacion' => ['tipo' => 'rango', 'min' => 8.5, 'max' => 9.5],
            'ph_caldera'      => ['tipo' => 'rango', 'min' => 10.5, 'max' => 11.5],
            'dureza'          => ['tipo' => 'igual', 'min' => 0, 'max' => 0],
            'tds'             => ['tipo' => 'rango', 'min' => 1000, 'max' => 1500],
            'sulfitos'        => ['tipo' => 'rango', 'min' => 20, 'max' => 40],
            'fosfatos'        => ['tipo' => 'rango', 'min' => 30, 'max' => 60],
            'oxigeno'         => ['tipo' => 'menor', 'min' => null, 'max' => 0.007],
        ],
        'CALENTADOR CLEAVER BROOKS CB400-300' => [
            'presion_trabajo' => ['tipo' => 'igual', 'min' => 2, 'max' => 2],
            'temperatura'     => ['tipo' => 'igual', 'min' => 100, 'max' => 100],
            'ph_alimentacion' => ['tipo' => 'rango', 'min' => 8.5, 'max' => 9.5],
            'ph_caldera'      => ['tipo' => 'rango', 'min' => 10.5, 'max' => 11.5],
            'dureza'          => ['tipo' => 'igual', 'min' => 0, 'max' => 0],
            'tds'             => ['tipo' => 'rango', 'min' => 1000, 'max' => 1500],
            'sulfitos'        => ['tipo' => 'rango', 'min' => 20, 'max' => 40],
            'fosfatos'        => ['tipo' => 'rango', 'min' => 30, 'max' => 60],
            'oxigeno'         => ['tipo' => 'menor', 'min' => null, 'max' => 0.007],
        ]
    ];

    $parametros_calentador = [
        ['slug' => 'hora', 'nombre' => 'Hora del Registro', 'tipo' => 'info'],
        ['slug' => 'nomina', 'nombre' => 'Registrado por', 'tipo' => 'info'],
        ['slug' => 'presion_trabajo', 'nombre' => 'Presión de Trabajo (kg/cm²)', 'tipo' => 'igual', 'config_slug' => 'presion_trabajo'],
        ['slug' => 'temperatura', 'nombre' => 'Temperatura del agua (°C)', 'tipo' => 'igual', 'config_slug' => 'temperatura'],
        ['slug' => 'ph_alimentacion', 'nombre' => 'pH Agua de Alimentación', 'tipo' => 'rango', 'config_slug' => 'ph_alimentacion'],
        ['slug' => 'ph_caldera', 'nombre' => 'pH Agua de Caldera', 'tipo' => 'rango', 'config_slug' => 'ph_caldera'],
        ['slug' => 'dureza', 'nombre' => 'Dureza Total (ppm)', 'tipo' => 'igual', 'config_slug' => 'dureza'],
        ['slug' => 'tds', 'nombre' => 'Sólidos Disueltos (TDS)', 'tipo' => 'rango', 'config_slug' => 'tds'],
        ['slug' => 'sulfitos', 'nombre' => 'Sulfitos Residuales (ppm)', 'tipo' => 'rango', 'config_slug' => 'sulfitos'],
        ['slug' => 'fosfatos', 'nombre' => 'Fosfatos Residuales (ppm)', 'tipo' => 'rango', 'config_slug' => 'fosfatos'],
        ['slug' => 'oxigeno', 'nombre' => 'Oxígeno Disuelto (ppm)', 'tipo' => 'menor', 'config_slug' => 'oxigeno'],
    ];

    $calentadores_definidos = [
        'CALENTADOR KEWANEE L3S-300-GO',
        'CALENTADOR CLEAVER BROOKS CB400-300'
    ];

    if (!function_exists('getDataCalentador')) {
        function getDataCalentador($equipo, $hora_columna, $campo, $datos_pivot) {
            if (isset($datos_pivot[$equipo][$hora_columna])) {
                $registro_del_bloque = $datos_pivot[$equipo][$hora_columna];
                $es_fo = (isset($registro_del_bloque['presion_trabajo']) && (float)$registro_del_bloque['presion_trabajo'] == 0 &&
                          isset($registro_del_bloque['temperatura'])     && (float)$registro_del_bloque['temperatura'] == 0 &&
                          isset($registro_del_bloque['tds'])             && (float)$registro_del_bloque['tds'] == 0);
                if ($es_fo && $campo !== 'hora' && $campo !== 'nomina') { return "F.O."; }
                if (isset($registro_del_bloque[$campo])) {
                    $valor = $registro_del_bloque[$campo];
                    if ($campo === 'hora') { return substr($valor, 0, 5); }
                    return htmlspecialchars($valor);
                }
            }
            return "";
        }
    }

    foreach ($calentadores_definidos as $calentador_nombre) {
        echo "<div class='seccion-impresion'>";
        echo "
        <table class='doc-header'>
            <tr>
                <td class='doc-header-logo'><img src='../Logo Progel_small.jpg' alt='Progel'></td>
                <td class='doc-header-title'>BITÁCORA DIARIA DE CALENTADORES DE AGUA</td>
                <td class='doc-header-meta'>
                    <table>
                        <tr><td>Codigo: MAN F 027</td></tr>
                        <tr><td>Revisión: {$num_revision}</td></tr>
                        <tr><td>Fecha de Revisión: {$fecha_revision_doc}</td></tr>
                        <tr><td>Fecha de Emisión: {$fecha_emision_doc}</td></tr>
                        <tr><td>Página: 1 de 1</td></tr>
                    </table>
                </td>
            </tr>
        </table>";
        echo "<div class='title-caldera'><span>Equipo: {$calentador_nombre}</span><span>Fecha: {$fecha_filtro}</span></div>";
        echo "<table><thead><tr class='header-blue'><th>Parámetro</th><th class='col-rango-ok th-rango-ok'>✓ Rango OK</th><th class='col-rango-err th-rango-err'>✕ Fuera Rango</th>";
        foreach ($horas_columnas_calderas as $hora) { echo "<th>{$hora}</th>"; }
        echo "</tr></thead><tbody>";

        if (isset($datos_calentadores_pivot[$calentador_nombre])) {
            foreach ($parametros_calentador as $p) {
                $txt_verde_calent = '';
                $txt_rojo_calent = '';
                if ($p['tipo'] !== 'info' && isset($config_calentadores[$calentador_nombre][$p['config_slug']])) {
                    $c_rc = $config_calentadores[$calentador_nombre][$p['config_slug']];
                    $v_min_c = (float)$c_rc['min'];
                    $v_max_c = (float)$c_rc['max'];
                    if ($p['tipo'] === 'rango') {
                        $txt_verde_calent = "{$v_min_c} - {$v_max_c}";
                        $txt_rojo_calent = "<{$v_min_c} ó >{$v_max_c}";
                    } elseif ($p['tipo'] === 'igual') {
                        $txt_verde_calent = "= {$v_max_c}";
                        $txt_rojo_calent = "≠ {$v_max_c}";
                    } elseif ($p['tipo'] === 'menor') {
                        $txt_verde_calent = "≤ {$v_max_c}";
                        $txt_rojo_calent = "> {$v_max_c}";
                    }
                }
                $estilo_col_ok_c = ($txt_verde_calent !== '') ? "background-color: #2e8b57 !important; border: 1px solid #257447 !important; color: #ffffff !important; font-weight: bold;" : "background-color: #f9f9f9 !important; color: #999;";
                $estilo_col_err_c = ($txt_rojo_calent !== '') ? "background-color: #c94436 !important; border: 1px solid #a9362c !important; color: #ffffff !important; font-weight: bold;" : "background-color: #f9f9f9 !important; color: #999;";
                echo "<tr><td class='param-name' title='".htmlspecialchars($p['nombre'])."'>" . htmlspecialchars($p['nombre']) . "</td><td class='col-rango-ok' style='{$estilo_col_ok_c}'>" . ($txt_verde_calent !== '' ? $txt_verde_calent : '-') . "</td><td class='col-rango-err' style='{$estilo_col_err_c}'>" . ($txt_rojo_calent !== '' ? $txt_rojo_calent : '-') . "</td>";
                foreach ($horas_columnas_calderas as $hora) {
                    $valor = getDataCalentador($calentador_nombre, $hora, $p['slug'], $datos_calentadores_pivot);
                    $estilo = '';
                    if ($p['tipo'] !== 'info' && isset($config_calentadores[$calentador_nombre][$p['config_slug']])) {
                        $cfg = $config_calentadores[$calentador_nombre][$p['config_slug']];
                        $min_val_param = ($p['tipo'] === 'igual') ? $cfg['max'] : $cfg['min'];
                        $estilo = color($valor, $min_val_param, $cfg['max'], $p['tipo']);
                    }
                    echo "<td style='{$estilo}'>{$valor}</td>";
                }
                echo "</tr>";
            }
        } else {
            $colspan = count($horas_columnas_calderas) + 3;
            echo "<tr><td colspan='{$colspan}' style='text-align:center; color:#666; padding: 20px;'>No hay registros para este equipo en la fecha seleccionada.</td></tr>";
        }
        echo "</tbody></table>";
        echo "</div>";
    }
    ?>
</div>

<!-- ============================================== -->
<!-- PESTAÑA 4: CONTROL DE CAMBIOS                  -->
<!-- ============================================== -->
<div id="ControlCambios" class="tab-content" style="display:none;">
    <div style="background:#fff; padding:24px; border-radius:10px; box-shadow:0 4px 12px rgba(0,0,0,0.06); max-width:950px; margin:0 auto;">
        <h3 style="margin-top:0; color:#1e3a5f; border-bottom:2px solid #e2e8f0; padding-bottom:10px;">
            <i class="fas fa-history"></i> Control de Cambios de Formatos (MAN F 029 / MAN F 027)
        </h3>
        <p style="font-size:13px; color:#475569; margin-bottom:16px;">
            Revisión vigente para la fecha consultada (<b><?php echo htmlspecialchars($fecha_filtro); ?></b>):
            <span style="background:#0284c7; color:#fff; padding:3px 10px; border-radius:999px; font-weight:bold;">Rev. <?php echo $num_revision; ?></span>
        </p>
        <table class="tabla-cambios" style="margin-top:0;">
            <thead>
                <tr>
                    <th>Revisión</th>
                    <th>Fecha de Revisión</th>
                    <th>Fecha de Emisión</th>
                    <th>Descripción del Cambio</th>
                </tr>
            </thead>
            <tbody>
                <tr<?php echo !$es_rev_001 ? " class='rev-activa'" : ""; ?>>
                    <td class="rev-col">Rev. 000</td>
                    <td class="fecha-col">14-JUL-26</td>
                    <td class="fecha-col">14-JUL-26</td>
                    <td>Emisión inicial (vigente hasta el 29-NOV-26): bitácora diaria de calderas (MAN F 029) y calentadores (MAN F 027) con registros cada 2 horas.</td>
                </tr>
                <tr<?php echo $es_rev_001 ? " class='rev-activa'" : ""; ?>>
                    <td class="rev-col">Rev. 001</td>
                    <td class="fecha-col">30-NOV-26</td>
                    <td class="fecha-col">30-NOV-26</td>
                    <td>Actualización de formato vigente desde el 30-NOV-26: registros operativos cada 4 horas en calderas y calentadores.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- ============================================== -->
<!-- PESTAÑA 3: GAS (SEMANAL, MENSUAL Y ANUAL)      -->
<!-- ============================================== -->
<div id="Gas" class="tab-content" style="display:none;">
    <div class="no-print" style="margin-bottom: 20px; display: flex; gap: 10px;">
        <button type="button" id="btnSemanal" onclick="alternarVistaGas('semanal')" class="fw-bold active" style="background: #c62828; color: white; border: none; border-radius: 20px; padding: 8px 16px; cursor: pointer;">
            <i class="fas fa-chart-line me-1"></i> Gráfica Semanal
        </button>
        <button type="button" id="btnMensual" onclick="alternarVistaGas('mensual')" class="fw-bold" style="background: #e2e8f0; color: #333; border: none; border-radius: 20px; padding: 8px 16px; cursor: pointer;">
            <i class="fas fa-calendar-day me-1"></i> Del Mes (Días)
        </button>
        <button type="button" id="btnAnual" onclick="alternarVistaGas('anual')" class="fw-bold" style="background: #e2e8f0; color: #333; border: none; border-radius: 20px; padding: 8px 16px; cursor: pointer;">
            <i class="fas fa-calendar-alt me-1"></i> Consumo Anual (Mes a Mes)
        </button>
    </div>

    <?php
    $equipos_gas = ['Gas General', 'Caldera Myrggo', 'Caldera Cleaver Brooks'];
    
    // --- 1. CÁLCULO SEMANAL ---
    $consumos_semana = ['Gas General' => [0,0,0,0,0,0,0], 'Caldera Myrggo' => [0,0,0,0,0,0,0], 'Caldera Cleaver Brooks' => [0,0,0,0,0,0,0]];
    $tabla_semanal_gas = ['Gas General' => [], 'Caldera Myrggo' => [], 'Caldera Cleaver Brooks' => []];

    foreach ($dias_semana as $indice => $dia) {
        foreach ($equipos_gas as $eq_name) {
            $r_m = $cache_gas[$eq_name][$dia['fecha']]['M'] ?? null;
            $r_n = $cache_gas[$eq_name][$dia['fecha']]['N'] ?? null;

            $fo_m = ($r_m && strpos(strtoupper($r_m['verif_flama'] ?? ''), 'F.O.') !== false);
            $fo_n = ($r_n && strpos(strtoupper($r_n['verif_flama'] ?? ''), 'F.O.') !== false);

            $val_ini = $r_m ? ($fo_m ? 'F.O.' : $r_m['control_gas']) : '-';
            $val_fin = $r_n ? ($fo_n ? 'F.O.' : $r_n['control_gas']) : '-';
            
            // AGREGAMOS NÓMINA Y HORA EXACTA A LA VISTA (ETIQUETA DE AUDITORÍA)
            $badge_m = $r_m ? "<br><span class='badge-info-gas'><i class='fas fa-clock'></i> ".date('h:i A', strtotime($r_m['hora']))." | Nóm: ".$r_m['nomina']."</span>" : "";
            $badge_n = $r_n ? "<br><span class='badge-info-gas'><i class='fas fa-clock'></i> ".date('h:i A', strtotime($r_n['hora']))." | Nóm: ".$r_n['nomina']."</span>" : "";

            $ini_txt = ($val_ini !== '-') ? $val_ini . $badge_m : '-';
            $fin_txt = ($val_fin !== '-') ? $val_fin . $badge_n : '-';

            $consumo_txt = '-';

            if ($r_m && $r_n && !$fo_m && !$fo_n && is_numeric($r_m['control_gas']) && is_numeric($r_n['control_gas'])) {
                $ini = (float)$r_m['control_gas'];
                $fin = (float)$r_n['control_gas'];
                if ($ini > 0 && $fin >= $ini) {
                    $consumo_txt = number_format($fin - $ini, 2, '.', '');
                    $consumos_semana[$eq_name][$indice] = $consumo_txt;
                }
            } elseif ($val_ini === 'F.O.' || $val_fin === 'F.O.') {
                $consumo_txt = 'F.O.';
            }

            $tabla_semanal_gas[$eq_name][] = ['dia' => $dia['label_tabla'], 'ini' => $ini_txt, 'fin' => $fin_txt, 'consumo' => $consumo_txt];
        }
    }

    // --- 2. CÁLCULO MENSUAL (DÍA POR DÍA) ---
    $total_dias_mes = (int)$fecha_dt->format('t');
    $dias_mes_labels = [];
    $consumos_mes = ['Gas General' => array_fill(0, $total_dias_mes, 0), 'Caldera Myrggo' => array_fill(0, $total_dias_mes, 0), 'Caldera Cleaver Brooks' => array_fill(0, $total_dias_mes, 0)];

    for ($d = 1; $d <= $total_dias_mes; $d++) {
        $f_dia = $fecha_dt->format('Y-m-' . str_pad($d, 2, '0', STR_PAD_LEFT));
        $dias_mes_labels[] = $d;

        foreach ($equipos_gas as $eq_name) {
            $rm_m = $cache_gas[$eq_name][$f_dia]['M'] ?? null;
            $rn_m = $cache_gas[$eq_name][$f_dia]['N'] ?? null;

            $fo_m_mes = ($rm_m && strpos(strtoupper($rm_m['verif_flama'] ?? ''), 'F.O.') !== false);
            $fo_n_mes = ($rn_m && strpos(strtoupper($rn_m['verif_flama'] ?? ''), 'F.O.') !== false);

            if ($rm_m && $rn_m && !$fo_m_mes && !$fo_n_mes && is_numeric($rm_m['control_gas']) && is_numeric($rn_m['control_gas'])) {
                $i_val = (float)$rm_m['control_gas'];
                $f_val = (float)$rn_m['control_gas'];
                if ($f_val >= $i_val) {
                    $consumos_mes[$eq_name][$d - 1] = number_format($f_val - $i_val, 2, '.', '');
                }
            }
        }
    }

    // --- 3. CÁLCULO ANUAL (MES POR MES) ---
    $meses_labels = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    $consumos_anual = [
        'Gas General' => array_fill(0, 12, 0),
        'Caldera Myrggo' => array_fill(0, 12, 0),
        'Caldera Cleaver Brooks' => array_fill(0, 12, 0)
    ];

    for ($m = 1; $m <= 12; $m++) {
        $dias_del_mes = cal_days_in_month(CAL_GREGORIAN, $m, (int)$anio_actual);
        for ($d = 1; $d <= $dias_del_mes; $d++) {
            $f_dia = $anio_actual . '-' . str_pad($m, 2, '0', STR_PAD_LEFT) . '-' . str_pad($d, 2, '0', STR_PAD_LEFT);
            
            foreach ($equipos_gas as $eq_name) {
                $rm_m = $cache_gas[$eq_name][$f_dia]['M'] ?? null;
                $rn_m = $cache_gas[$eq_name][$f_dia]['N'] ?? null;

                $fo_m_mes = ($rm_m && strpos(strtoupper($rm_m['verif_flama'] ?? ''), 'F.O.') !== false);
                $fo_n_mes = ($rn_m && strpos(strtoupper($rn_m['verif_flama'] ?? ''), 'F.O.') !== false);

                if ($rm_m && $rn_m && !$fo_m_mes && !$fo_n_mes && is_numeric($rm_m['control_gas']) && is_numeric($rn_m['control_gas'])) {
                    $i_val = (float)$rm_m['control_gas'];
                    $f_val = (float)$rn_m['control_gas'];
                    if ($f_val >= $i_val) {
                        $consumos_anual[$eq_name][$m - 1] += ($f_val - $i_val);
                    }
                }
            }
        }
    }
    
    foreach ($equipos_gas as $eq_name) {
        for ($m = 0; $m < 12; $m++) {
            $consumos_anual[$eq_name][$m] = number_format($consumos_anual[$eq_name][$m], 2, '.', '');
        }
    }

    // IMPRESIÓN DE TABLAS (SEMANAL)
    foreach ($equipos_gas as $eq_name) {
        echo "<div class='seccion-impresion'>";
        echo "<div class='title-caldera' style='margin-top: 25px; border-bottom: 2px solid #c62828;'>
                <span style='color:#c62828;'>Consumo Semanal - {$eq_name}</span>
              </div>";
        echo "<table><thead>
                <tr class='header-blue' style='background-color: #c62828 !important;'>
                    <th style='width: 20%; text-align: left; padding-left: 15px;'>Día de la Semana</th>
                    <th style='width: 30%;'>Lectura Inicial (07:00 AM)</th>
                    <th style='width: 30%;'>Lectura Final (07:00 PM)</th>
                    <th style='width: 20%;'>Consumo del Día (m³)</th>
                </tr>
              </thead><tbody>";
        foreach ($tabla_semanal_gas[$eq_name] as $fila) {
            $color_c = (is_numeric($fila['consumo']) && $fila['consumo'] > 0) ? '#c62828' : '#555';
            echo "<tr>
                    <td style='background-color: #f9f9f9; font-weight: bold; text-align: left; padding-left: 15px;'>{$fila['dia']}</td>
                    <td style='vertical-align: middle;'>{$fila['ini']}</td>
                    <td style='vertical-align: middle;'>{$fila['fin']}</td>
                    <td style='font-weight: bold; color: {$color_c}; font-size: 11px; vertical-align: middle;'>{$fila['consumo']}</td>
                  </tr>";
        }
        echo "</tbody></table></div>";
    }
    ?>

    <div id="seccionSemanal" class="no-print" style="text-align: center; padding: 25px; background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); margin-top: 40px; border-top: 4px solid #c62828;">
        <h3 style="color: #c62828; font-family: sans-serif; margin-top: 0; margin-bottom: 20px;"><i class="fas fa-chart-line" style="margin-right: 8px;"></i> Histórico de Consumo Semanal de Gas (m³)</h3>
        <div style="position: relative; height:380px; width:100%; max-width: 950px; margin: 0 auto;"><canvas id="graficaGasLineas"></canvas></div>
    </div>

    <div id="seccionMensual" class="no-print" style="display: none; text-align: center; padding: 25px; background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); margin-top: 40px; border-top: 4px solid #1a73e8;">
        <h3 style="color: #1a73e8; font-family: sans-serif; margin-top: 0; margin-bottom: 20px;"><i class="fas fa-chart-bar" style="margin-right: 8px;"></i> Consolidado del Mes - Día por Día (m³)</h3>
        <div style="position: relative; height:380px; width:100%; max-width: 950px; margin: 0 auto;"><canvas id="graficaGasBarrasMes"></canvas></div>
    </div>

    <div id="seccionAnual" class="no-print" style="display: none; text-align: center; padding: 25px; background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); margin-top: 40px; border-top: 4px solid #0284c7;">
        <h3 style="color: #0284c7; font-family: sans-serif; margin-top: 0; margin-bottom: 20px;"><i class="fas fa-calendar-alt" style="margin-right: 8px;"></i> Consumo Anual - Mes a Mes (m³)</h3>
        <div style="position: relative; height:380px; width:100%; max-width: 950px; margin: 0 auto;"><canvas id="graficaGasBarrasAnual"></canvas></div>
    </div>
</div>

<script>
    function abrirReporte(evt, nombreReporte) {
        var i, tabcontent, tablinks;
        tabcontent = document.getElementsByClassName("tab-content");
        for (i = 0; i < tabcontent.length; i++) { tabcontent[i].style.display = "none"; }
        tablinks = document.getElementsByClassName("tab-link");
        for (i = 0; i < tablinks.length; i++) { tablinks[i].className = tablinks[i].className.replace(" active", ""); }
        document.getElementById(nombreReporte).style.display = "block";
        evt.currentTarget.className += " active";
    }

    function alternarVistaGas(tipo) {
        const secSemanal = document.getElementById('seccionSemanal');
        const secMensual = document.getElementById('seccionMensual');
        const secAnual = document.getElementById('seccionAnual');
        
        const btnSemanal = document.getElementById('btnSemanal');
        const btnMensual = document.getElementById('btnMensual');
        const btnAnual = document.getElementById('btnAnual');

        [btnSemanal, btnMensual, btnAnual].forEach(btn => {
            btn.style.background = '#e2e8f0';
            btn.style.color = '#333';
        });
        [secSemanal, secMensual, secAnual].forEach(sec => sec.style.display = 'none');

        if (tipo === 'semanal') {
            secSemanal.style.display = 'block';
            btnSemanal.style.background = '#c62828'; btnSemanal.style.color = 'white';
        } else if (tipo === 'mensual') {
            secMensual.style.display = 'block';
            btnMensual.style.background = '#1a73e8'; btnMensual.style.color = 'white';
        } else if (tipo === 'anual') {
            secAnual.style.display = 'block';
            btnAnual.style.background = '#0284c7'; btnAnual.style.color = 'white';
        }
    }

    document.addEventListener("DOMContentLoaded", function() {
        const ctxLine = document.getElementById('graficaGasLineas').getContext('2d');
        new Chart(ctxLine, {
            type: 'line',
            data: {
                labels: [<?php foreach($dias_semana as $dia) echo "'" . $dia['label_grafica'] . "',"; ?>],
                datasets: [
                    { label: 'Gas General', data: [<?php echo implode(',', $consumos_semana['Gas General']); ?>], borderColor: '#b71c1c', backgroundColor: 'rgba(183, 28, 28, 0.1)', borderWidth: 3, pointRadius: 5, fill: true, tension: 0.3 },
                    { label: 'Caldera Myrggo', data: [<?php echo implode(',', $consumos_semana['Caldera Myrggo']); ?>], borderColor: '#0284c7', backgroundColor: 'rgba(2, 132, 199, 0.1)', borderWidth: 3, pointRadius: 5, fill: true, tension: 0.3 },
                    { label: 'Caldera Cleaver Brooks', data: [<?php echo implode(',', $consumos_semana['Caldera Cleaver Brooks']); ?>], borderColor: '#e65100', backgroundColor: 'rgba(230, 81, 0, 0.1)', borderWidth: 3, pointRadius: 5, fill: true, tension: 0.3 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: true, position: 'top' }, tooltip: { callbacks: { label: function(context) { return ' ' + context.dataset.label + ': ' + context.parsed.y + ' m³'; } } } },
                scales: { y: { beginAtZero: true, grid: { borderDash: [4, 4] } }, x: { grid: { display: false } } }
            }
        });

        const ctxBar = document.getElementById('graficaGasBarrasMes').getContext('2d');
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', $dias_mes_labels); ?>],
                datasets: [
                    { label: 'Gas General', data: [<?php echo implode(',', $consumos_mes['Gas General']); ?>], backgroundColor: 'rgba(183, 28, 28, 0.85)', borderRadius: 4 },
                    { label: 'Caldera Myrggo', data: [<?php echo implode(',', $consumos_mes['Caldera Myrggo']); ?>], backgroundColor: 'rgba(2, 132, 199, 0.85)', borderRadius: 4 },
                    { label: 'Caldera Cleaver Brooks', data: [<?php echo implode(',', $consumos_mes['Caldera Cleaver Brooks']); ?>], backgroundColor: 'rgba(230, 81, 0, 0.85)', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: true, position: 'top' }, tooltip: { callbacks: { title: function(context) { return 'Día ' + context[0].label + ' del mes'; }, label: function(context) { return ' ' + context.dataset.label + ': ' + context.parsed.y + ' m³'; } } } },
                scales: { y: { beginAtZero: true, grid: { borderDash: [4, 4] } }, x: { grid: { display: false }, title: { display: true, text: 'Días del Mes' } } }
            }
        });

        const ctxAnual = document.getElementById('graficaGasBarrasAnual').getContext('2d');
        new Chart(ctxAnual, {
            type: 'bar',
            data: {
                labels: [<?php echo "'" . implode("','", $meses_labels) . "'"; ?>],
                datasets: [
                    { label: 'Gas General', data: [<?php echo implode(',', $consumos_anual['Gas General']); ?>], backgroundColor: 'rgba(183, 28, 28, 0.85)', borderRadius: 4 },
                    { label: 'Caldera Myrggo', data: [<?php echo implode(',', $consumos_anual['Caldera Myrggo']); ?>], backgroundColor: 'rgba(2, 132, 199, 0.85)', borderRadius: 4 },
                    { label: 'Caldera Cleaver Brooks', data: [<?php echo implode(',', $consumos_anual['Caldera Cleaver Brooks']); ?>], backgroundColor: 'rgba(230, 81, 0, 0.85)', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: true, position: 'top' }, tooltip: { callbacks: { title: function(context) { return 'Mes de ' + context[0].label; }, label: function(context) { return ' ' + context.dataset.label + ': ' + context.parsed.y + ' m³'; } } } },
                scales: { y: { beginAtZero: true, grid: { borderDash: [4, 4] } }, x: { grid: { display: false }, title: { display: true, text: 'Meses del Año' } } }
            }
        });
    });
</script>
</body>
</html>