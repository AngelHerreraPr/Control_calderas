<?php
session_start();
date_default_timezone_set('America/Mazatlan');

include("../db.php");

if (!isset($_SESSION['nomina'])) {
    header("Location: index.php");
    exit();
}

$fecha_filtro = isset($_GET['f']) ? $_GET['f'] : date('Y-m-d');
$caldera_filtro = isset($_GET['c']) ? $_GET['c'] : 'todas';

$config = [];
$query_params = $db->query("SELECT parametro_slug, valor_minimo, valor_maximo FROM configuracion_parametros");
while ($r = $query_params->fetch(PDO::FETCH_ASSOC)) {
    $config[$r['parametro_slug']] = ['min' => $r['valor_minimo'], 'max' => $r['valor_maximo']];
}

$horas_columnas = [
    "08:00",
    "10:00",
    "12:00",
    "14:00",
    "16:00",
    "18:00",
    "20:00",
    "22:00",
    "00:00",
    "02:00",
    "04:00",
    "06:00"
];

function getData($caldera, $hora, $campo, $fecha)
{
    global $db;
    $inicio = $hora . ':00';

    $obj_hora = DateTime::createFromFormat('H:i', $hora);
    $obj_hora->modify('+1 hour 59 minutes');
    $fin = $obj_hora->format('H:i') . ':59';

    // AQUÍ ESTÁ LA CORRECCIÓN MÁGICA: 
    // Rescata el historial F.O. de Cleaver Brooks pero sigue bloqueando el Gas
    $query = "SELECT * FROM registros 
              WHERE caldera = :caldera 
              AND fecha = :fecha 
              AND hora >= :inicio AND hora <= :fin 
              AND (
                  (presion IS NOT NULL AND presion != '') 
                  OR 
                  (verif_flama = 'F.O.' AND hora NOT IN ('07:00:00', '19:00:00'))
              )
              ORDER BY id DESC LIMIT 1";

    $stmt = $db->prepare($query);
    $stmt->execute([
        ':caldera' => $caldera,
        ':fecha' => $fecha,
        ':inicio' => $inicio,
        ':fin' => $fin
    ]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $flama_texto = isset($row['verif_flama']) ? (string)$row['verif_flama'] : '';
        $es_fo = (strpos(strtoupper($flama_texto), 'F.O.') !== false);

        if ($es_fo && $campo !== 'hora' && $campo !== 'nomina') {
            return "F.O.";
        }

        if (isset($row[$campo]) && $row[$campo] !== "") {
            return $row[$campo];
        }
    }
    return "";
}

function color($v, $min, $max, $tipo = 'rango')
{
    if ($v === "" || $v === null) return "";
    if ($v === "F.O.") return "background-color: #fff3cd !important; color: #856404 !important; font-weight: bold;";

    $ok = "background-color: #d4edda !important; color: #155724 !important;";
    $err = "background-color: #f8d7da !important; color: #721c24 !important;";
    if ($tipo == 'rango') return ($v >= $min && $v <= $max) ? $ok : $err;
    if ($tipo == 'igual') return ($v == $min) ? $ok : $err;
    if ($tipo == 'menor') return ($v <= $max) ? $ok : $err;
}

function colorTexto($v)
{
    if ($v === "" || $v === null) return "";
    if ($v === "F.O.") return "background-color: #fff3cd !important; color: #856404 !important; font-weight: bold;";

    $ok_vals = ["OK", "Sin Fugas", "Ninguna"];
    $err_vals = ["Falla", "Con Fugas", "Activas"];

    $ok = "background-color: #d4edda !important; color: #155724 !important; font-weight: bold;";
    $err = "background-color: #f8d7da !important; color: #721c24 !important; font-weight: bold;";

    if (in_array($v, $ok_vals)) return $ok;
    if (in_array($v, $err_vals)) return $err;
    return "";
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Reporte Bitácora Calderas</title>
    <link rel="stylesheet" href="reporte.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

    <div class="no-print">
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
            <button type="button" onclick="window.print()">Imprimir Hoja</button>
            <a href="menu.php" style="margin-left:auto; text-decoration: none; color: #1a73e8; font-weight: bold; border: 1px solid #1a73e8; padding: 5px 10px; border-radius: 4px;">⬅ Volver al Menú</a>
        </form>
    </div>

    <?php
    $calderas_a_mostrar = ($caldera_filtro == 'todas') ? ["Caldera Myrggo", "Caldera Cleaver Brooks"] : [$caldera_filtro];

    $datos_grafica_gas = [];

    foreach ($calderas_a_mostrar as $cal):
    ?>
        <div class="title-caldera">
            <span> <?php echo $cal; ?></span>
            <span>Fecha: <?php echo $fecha_filtro; ?></span>
        </div>

        <table>
            <tr class="header-blue">
                <th style="border:none;">Parámetros / Horas</th>
                <?php foreach ($horas_columnas as $h) echo "<th>$h</th>"; ?>
            </tr>

            <tr>
                <td class="param-name" style="color: #555; font-size: 10px;">Hora real de captura</td>
                <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'hora', $fecha_filtro); ?>
                    <td style="color: #1a73e8; font-size: 10px; font-weight: bold;"><?php echo $v; ?></td>
                <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name">Nomina de capturista</td>
                <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'nomina', $fecha_filtro); ?>
                    <td style="color: #1a73e8; font-size: 10px; font-weight: bold;"><?php echo $v; ?></td>
                <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name">Presion Vapor (<?php echo $config['presion']['min']; ?> - <?php echo $config['presion']['max']; ?> bar)</td>
                <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'presion', $fecha_filtro); ?>
                    <td style="<?php echo color($v, $config['presion']['min'], $config['presion']['max']); ?>"><?php echo $v; ?></td>
                <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name">Nivel agua Caldera (<?php echo $config['nivel_caldera']['min']; ?> - <?php echo $config['nivel_caldera']['max']; ?>%)</td>
                <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'nivel_caldera', $fecha_filtro); ?>
                    <td style="<?php echo color($v, $config['nivel_caldera']['min'], $config['nivel_caldera']['max']); ?>"><?php echo $v; ?></td>
                <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name">Nivel agua Tqe condensados (<?php echo $config['nivel_condensados']['min']; ?> - <?php echo $config['nivel_condensados']['max']; ?>%)</td>
                <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'nivel_condensados', $fecha_filtro); ?>
                    <td style="<?php echo color($v, $config['nivel_condensados']['min'], $config['nivel_condensados']['max']); ?>"><?php echo $v; ?></td>
                <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name">Temp Agua alimentacion (<?php echo $config['temp_agua']['min']; ?> - <?php echo $config['temp_agua']['max']; ?> °C)</td>
                <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'temp_agua', $fecha_filtro); ?>
                    <td style="<?php echo color($v, $config['temp_agua']['min'], $config['temp_agua']['max']); ?>"><?php echo $v; ?></td>
                <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name">SDD (<?php echo $config['sdd']['min']; ?> - <?php echo $config['sdd']['max']; ?> ppm)</td>
                <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'sdd', $fecha_filtro); ?>
                    <td style="<?php echo color($v, $config['sdd']['min'], $config['sdd']['max']); ?>"><?php echo $v; ?></td>
                <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name">pH (<?php echo $config['ph']['min']; ?> - <?php echo $config['ph']['max']; ?>)</td>
                <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'ph', $fecha_filtro); ?>
                    <td style="<?php echo color($v, $config['ph']['min'], $config['ph']['max']); ?>"><?php echo $v; ?></td>
                <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name">Dureza (<?php echo $config['dureza']['max']; ?> ppm)</td>
                <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'dureza', $fecha_filtro); ?>
                    <td style="<?php echo color($v, $config['dureza']['max'], 0, 'igual'); ?>"><?php echo $v; ?></td>
                <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name">Conductividad (< <?php echo $config['conductividad']['max']; ?> µS/cm)</td>
                        <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'conductividad', $fecha_filtro); ?>
                <td style="<?php echo color($v, 0, $config['conductividad']['max'], 'menor'); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name">Oxígeno disuelto (< <?php echo $config['oxigeno']['max']; ?> ppm)</td>
                        <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'oxigeno', $fecha_filtro); ?>
                <td style="<?php echo color($v, 0, $config['oxigeno']['max'], 'menor'); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name seccion-texto">Verificar Flama / Combustión</td>
                <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'verif_flama', $fecha_filtro); ?>
                    <td style="<?php echo colorTexto($v); ?>"><?php echo $v; ?></td>
                <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name seccion-texto">Revisar Fugas de Gas / Vapor</td>
                <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'verif_fugas', $fecha_filtro); ?>
                    <td style="<?php echo colorTexto($v); ?>"><?php echo $v; ?></td>
                <?php endforeach; ?>
            </tr>

            <tr>
                <td class="param-name seccion-texto">Verificar Alarmas Activas</td>
                <?php foreach ($horas_columnas as $h): $v = getData($cal, $h, 'verif_alarmas', $fecha_filtro); ?>
                    <td style="<?php echo colorTexto($v); ?>"><?php echo $v; ?></td>
                <?php endforeach; ?>
            </tr>
        </table>

        <div style="background-color: #e3f2fd; padding: 12px; border: 2px solid #0d47a1; border-radius: 8px; margin-bottom: 40px; display: flex; justify-content: space-around; align-items: center; font-family: sans-serif;">
            <?php
            $q_manana = $db->prepare("SELECT control_gas, verif_flama FROM registros WHERE caldera = ? AND fecha = ? AND hora >= '07:00:00' AND hora <= '08:59:59' AND (control_gas IS NOT NULL OR (verif_flama = 'F.O.' AND (presion IS NULL OR presion = ''))) ORDER BY id DESC LIMIT 1");
            $q_manana->execute([$cal, $fecha_filtro]);
            $row_m = $q_manana->fetch(PDO::FETCH_ASSOC);

            $q_noche = $db->prepare("SELECT control_gas, verif_flama FROM registros WHERE caldera = ? AND fecha = ? AND hora >= '19:00:00' AND hora <= '20:59:59' AND (control_gas IS NOT NULL OR (verif_flama = 'F.O.' AND (presion IS NULL OR presion = ''))) ORDER BY id DESC LIMIT 1");
            $q_noche->execute([$cal, $fecha_filtro]);
            $row_n = $q_noche->fetch(PDO::FETCH_ASSOC);

            $es_fo_m = ($row_m && strpos(strtoupper($row_m['verif_flama'] ?? ''), 'F.O.') !== false);
            $gas_manana_str = $es_fo_m ? "F.O." : ($row_m ? $row_m['control_gas'] : null);
            $val_m = ($row_m && is_numeric($row_m['control_gas'])) ? (float)$row_m['control_gas'] : 0;

            $es_fo_n = ($row_n && strpos(strtoupper($row_n['verif_flama'] ?? ''), 'F.O.') !== false);
            $gas_noche_str = $es_fo_n ? "F.O." : ($row_n ? $row_n['control_gas'] : null);
            $val_n = ($row_n && is_numeric($row_n['control_gas'])) ? (float)$row_n['control_gas'] : 0;

            $consumo_dia = (!$es_fo_m && !$es_fo_n && $gas_manana_str !== null && $gas_noche_str !== null) ? ($val_n - $val_m) : 0;

            $lbl_m = ($gas_manana_str === "F.O.") ? "<span style='color:#d35400;'>FUERA DE OPERACIÓN</span>" : ($gas_manana_str !== null ? $gas_manana_str . " m³" : "<span style='color:#999; font-size:14px;'>-- Pendiente --</span>");

            $lbl_n = ($gas_noche_str === "F.O.") ? "<span style='color:#d35400;'>FUERA DE OPERACIÓN</span>" : ($gas_noche_str !== null ? $gas_noche_str . " m³" : "<span style='color:#999; font-size:14px;'>-- Pendiente --</span>");

            $datos_grafica_gas[$cal] = [
                '7am' => ($gas_manana_str !== null && !$es_fo_m) ? $val_m : "null",
                '7pm' => ($gas_noche_str !== null && !$es_fo_n) ? $val_n : "null"
            ];
            ?>
            <div style="font-size: 16px; color: #0d47a1;">
                <i class="fas fa-gas-pump"></i> <b style="text-transform: uppercase;">Control de Gas Diario</b>
            </div>
            <div style="font-size: 14px;">
                Lectura <b>7:00 AM</b>:<br>
                <span style="font-size: 18px; color: #1a73e8; font-weight: bold;"><?php echo $lbl_m; ?></span>
            </div>
            <div style="font-size: 14px;">
                Lectura <b>7:00 PM</b>:<br>
                <span style="font-size: 18px; color: #1a73e8; font-weight: bold;"><?php echo $lbl_n; ?></span>
            </div>
            <div style="font-size: 14px; text-align: center;">
                Consumo (Turno Día):<br>
                <span style="font-size: 20px; color: #c62828; font-weight: bold; background: #ffebee; padding: 2px 10px; border-radius: 5px;"><?php echo number_format($consumo_dia, 2); ?> m³</span>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="no-print" style="padding: 30px; text-align: center; margin-top: 40px; border-top: 2px solid #2c3e50;">
        <h3 style="color: #2c3e50;">📈 Gráfica de Consumo de Gas (Turno Día) - <?php echo $fecha_filtro; ?></h3>
        <div style="position: relative; height:350px; width:100%; max-width: 800px; margin: 0 auto;">
            <canvas id="gasChart"></canvas>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('gasChart').getContext('2d');

        const gradientBlue = ctx.createLinearGradient(0, 0, 0, 400);
        gradientBlue.addColorStop(0, 'rgba(26, 115, 232, 0.6)');
        gradientBlue.addColorStop(1, 'rgba(26, 115, 232, 0.1)');

        const gradientOrange = ctx.createLinearGradient(0, 0, 0, 400);
        gradientOrange.addColorStop(0, 'rgba(230, 81, 0, 0.8)');
        gradientOrange.addColorStop(1, 'rgba(230, 81, 0, 0.2)');
        

        const gasChart = new Chart(ctx, {
            type: 'bar',
            data: {
        labels: [<?php foreach($calderas_a_mostrar as $cal) echo "'$cal',"; ?>],
        datasets: [{
            label: 'Consumo del Turno (m³)',
            data: [
                <?php 
                foreach ($calderas_a_mostrar as $cal) {
                    $val_m = (float)$datos_grafica_gas[$cal]['7am'];
                    $val_n = (float)$datos_grafica_gas[$cal]['7pm'];
                    echo ($val_n - $val_m) . ",";
                }
                ?>
            ],
            backgroundColor: [gradientBlue, gradientOrange],
            borderColor: ['#0d47a1', '#bf360c'],
            borderWidth: 2,
            borderRadius: 15, // Bordes muy redondeados para estilo moderno
            borderSkipped: false,
            barThickness: 60 // Barras más gruesas y sólidas
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#2c3e50',
                titleFont: { size: 16 },
                bodyFont: { size: 14 },
                callbacks: {
                    label: function(context) {
                        return ' Consumo: ' + context.parsed.y + ' m³';
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: '#ecf0f1' },
                ticks: { font: { weight: 'bold' } }
            },
            x: {
                grid: { display: false },
                ticks: { font: { size: 14, weight: 'bold' } }
            }
        },
        animation: {
            duration: 2000,
            easing: 'easeOutBounce' // Efecto de rebote al cargar
        }
    }
});
    </script>

</body>

</html>