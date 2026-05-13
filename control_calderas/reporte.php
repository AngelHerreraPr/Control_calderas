<?php
session_start();
date_default_timezone_set('America/Mazatlan'); 

include("../db.php");

if (!isset($_SESSION['nomina'])) { header("Location: index.php"); exit(); }

$fecha_filtro = isset($_GET['f']) ? $_GET['f'] : date('Y-m-d');
$caldera_filtro = isset($_GET['c']) ? $_GET['c'] : 'todas'; 

$config = [];
$query_params = $db->query("SELECT parametro_slug, valor_minimo, valor_maximo FROM configuracion_parametros");
while($r = $query_params->fetch(PDO::FETCH_ASSOC)) {
    $config[$r['parametro_slug']] = ['min' => $r['valor_minimo'], 'max' => $r['valor_maximo']];
}

$horas_columnas = [
    "08:00", "10:00", "12:00", "14:00", "16:00", "18:00", 
    "20:00", "22:00", "00:00", "02:00", "04:00", "06:00"
];

function getData($caldera, $hora, $campo, $fecha) {
    global $db;
    $inicio = $hora; 
    
    $obj_hora = DateTime::createFromFormat('H:i', $hora);
    $obj_hora->modify('+1 hour 59 minutes');
    $fin = $obj_hora->format('H:i') . ':59'; 

    $query = "SELECT * FROM registros 
              WHERE caldera = :caldera 
              AND fecha = :fecha 
              AND hora >= :inicio AND hora <= :fin 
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
        
        if ($es_fo && $campo !== 'hora' && $campo !== 'nomina' && $campo !== 'control_gas') {
            return "F.O.";
        }
        
        if (isset($row[$campo]) && $row[$campo] !== "") {
            return $row[$campo];
        }
    }
    return "";
}

function color($v, $min, $max, $tipo = 'rango') {
    if ($v === "" || $v === null) return "";
    if ($v === "F.O.") return "background-color: #fff3cd !important; color: #856404 !important; font-weight: bold;";
    
    $ok = "background-color: #d4edda !important; color: #155724 !important;"; 
    $err = "background-color: #f8d7da !important; color: #721c24 !important;"; 
    if ($tipo == 'rango') return ($v >= $min && $v <= $max) ? $ok : $err;
    if ($tipo == 'igual') return ($v == $min) ? $ok : $err;
    if ($tipo == 'menor') return ($v <= $max) ? $ok : $err;
}

function colorTexto($v) {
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
                <option value="todas" <?php if($caldera_filtro == 'todas') echo 'selected'; ?>>Ambas Calderas</option>
                <option value="Caldera Myrggo" <?php if($caldera_filtro == 'Caldera Myrggo') echo 'selected'; ?>>Solo Myrggo</option>
                <option value="Caldera Cleaver Brooks" <?php if($caldera_filtro == 'Caldera Cleaver Brooks') echo 'selected'; ?>>Solo Cleaver</option>
            </select>
        </div>
        <button type="button" onclick="window.print()">Imprimir Hoja</button>
        <a href="menu.php" style="margin-left:auto; text-decoration: none; color: #1a73e8; font-weight: bold; border: 1px solid #1a73e8; padding: 5px 10px; border-radius: 4px;">⬅ Volver al Menú</a>
    </form>
</div>

<?php 
$calderas_a_mostrar = ($caldera_filtro == 'todas') ? ["Caldera Myrggo", "Caldera Cleaver Brooks"] : [$caldera_filtro];

foreach ($calderas_a_mostrar as $cal): 
    // --- LÓGICA DE CÁLCULO DE GAS ---
    $gas_values = [];
    foreach($horas_columnas as $h) {
        $val = getData($cal, $h, 'control_gas', $fecha_filtro);
        if ($val !== "" && $val !== "F.O." && $val !== null) {
            $gas_values[] = (float)$val;
        }
    }
    $consumo_total = 0;
    $lectura_inicio = 0;
    $lectura_fin = 0;
    if (count($gas_values) > 0) {
        $lectura_inicio = $gas_values[0];
        $lectura_fin = $gas_values[count($gas_values) - 1];
        $consumo_total = $lectura_fin - $lectura_inicio;
    }
?>
    <div class="title-caldera">
        <span> <?php echo $cal; ?></span>
        <span>Fecha: <?php echo $fecha_filtro; ?></span>
    </div>
    
    <table>
        <tr class="header-blue">
            <th style="border:none;">Parámetros / Horas</th>
            <?php foreach($horas_columnas as $h) echo "<th>$h</th>"; ?>
        </tr>

        <tr>
            <td class="param-name" style="color: #555; font-size: 10px;">Hora real de captura</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'hora', $fecha_filtro); ?>
                <td style="color: #1a73e8; font-size: 10px; font-weight: bold;"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Nomina de capturista</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'nomina', $fecha_filtro); ?>
                <td style="color: #1a73e8; font-size: 10px; font-weight: bold;"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Presion Vapor (<?php echo $config['presion']['min']; ?> - <?php echo $config['presion']['max']; ?> bar)</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'presion', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['presion']['min'], $config['presion']['max']); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Nivel agua Caldera (<?php echo $config['nivel_caldera']['min']; ?> - <?php echo $config['nivel_caldera']['max']; ?>%)</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'nivel_caldera', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['nivel_caldera']['min'], $config['nivel_caldera']['max']); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Nivel agua Tqe condensados (<?php echo $config['nivel_condensados']['min']; ?> - <?php echo $config['nivel_condensados']['max']; ?>%)</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'nivel_condensados', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['nivel_condensados']['min'], $config['nivel_condensados']['max']); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Temp Agua alimentacion (<?php echo $config['temp_agua']['min']; ?> - <?php echo $config['temp_agua']['max']; ?> °C)</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'temp_agua', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['temp_agua']['min'], $config['temp_agua']['max']); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">SDD (<?php echo $config['sdd']['min']; ?> - <?php echo $config['sdd']['max']; ?> ppm)</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'sdd', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['sdd']['min'], $config['sdd']['max']); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">pH (<?php echo $config['ph']['min']; ?> - <?php echo $config['ph']['max']; ?>)</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'ph', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['ph']['min'], $config['ph']['max']); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Dureza (<?php echo $config['dureza']['max']; ?> ppm)</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'dureza', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['dureza']['max'], 0, 'igual'); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Conductividad (< <?php echo $config['conductividad']['max']; ?> µS/cm)</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'conductividad', $fecha_filtro); ?>
                <td style="<?php echo color($v, 0, $config['conductividad']['max'], 'menor'); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Oxígeno disuelto (< <?php echo $config['oxigeno']['max']; ?> ppm)</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'oxigeno', $fecha_filtro); ?>
                <td style="<?php echo color($v, 0, $config['oxigeno']['max'], 'menor'); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name" style="color: #0d47a1; font-weight: bold;">Lectura Medidor Gas (m³)</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'control_gas', $fecha_filtro); ?>
                <td style="font-weight: bold; text-align: center; color: #1a73e8; background-color: #f8f9fa; border: 1px solid #dee2e6;"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name seccion-texto">Verificar Flama / Combustión</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'verif_flama', $fecha_filtro); ?>
                <td style="<?php echo colorTexto($v); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name seccion-texto">Revisar Fugas de Gas / Vapor</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'verif_fugas', $fecha_filtro); ?>
                <td style="<?php echo colorTexto($v); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name seccion-texto">Verificar Alarmas Activas</td>
            <?php foreach($horas_columnas as $h): $v = getData($cal, $h, 'verif_alarmas', $fecha_filtro); ?>
                <td style="<?php echo colorTexto($v); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td colspan="13" style="background-color: #e3f2fd; text-align: left; padding: 12px; font-size: 13px; border: 2px solid #0d47a1;">
                <b style="color: #0d47a1;">Resumen de Gas del Día:</b> &nbsp;
                Lectura Inicial: <b><?php echo $lectura_inicio; ?> m³</b> &nbsp;|&nbsp; 
                Lectura Final: <b><?php echo $lectura_fin; ?> m³</b> &nbsp;|&nbsp; 
                <span style="color: #c62828; font-size: 14px;">Consumo Total: <b><?php echo number_format($consumo_total, 2); ?> m³</b></span>
            </td>
        </tr>
    </table>
<?php endforeach; ?>

<div class="no-print" style="padding: 30px; text-align: center; margin-top: 40px; border-top: 2px solid #2c3e50;">
    <h3 style="color: #2c3e50;">📈 Gráfica de Lecturas de Gas (m³) - <?php echo $fecha_filtro; ?></h3>
    <div style="position: relative; height:400px; width:100%; max-width: 900px; margin: 0 auto;">
        <canvas id="gasChart"></canvas>
    </div>
</div>

<script>
    const ctx = document.getElementById('gasChart').getContext('2d');
    const gasChart = new Chart(ctx, {
        type: 'bar', // ¡Cambiamos de 'line' a 'bar' (Barras)!
        data: {
            labels: <?php echo json_encode($horas_columnas); ?>,
            datasets: [
            <?php 
            // Colores más modernos: Fondo semi-transparente y borde sólido
            $colores_fondo = [
                'Caldera Myrggo' => 'rgba(26, 115, 232, 0.6)', // Azul translúcido
                'Caldera Cleaver Brooks' => 'rgba(230, 81, 0, 0.6)' // Naranja translúcido
            ];
            $colores_borde = [
                'Caldera Myrggo' => '#1a73e8', // Azul sólido
                'Caldera Cleaver Brooks' => '#e65100' // Naranja sólido
            ];

            foreach ($calderas_a_mostrar as $cal) {
                $datos_js = [];
                foreach($horas_columnas as $h) {
                    $v = getData($cal, $h, 'control_gas', $fecha_filtro);
                    $datos_js[] = (is_numeric($v)) ? $v : "null";
                }
                
                $bg_color = isset($colores_fondo[$cal]) ? $colores_fondo[$cal] : 'rgba(39, 174, 96, 0.6)';
                $border_color = isset($colores_borde[$cal]) ? $colores_borde[$cal] : '#27ae60';
                
                echo "{
                    label: '{$cal}',
                    data: [" . implode(",", $datos_js) . "],
                    backgroundColor: '{$bg_color}',
                    borderColor: '{$border_color}',
                    borderWidth: 2,
                    borderRadius: 6, // Le da un toque redondeado y moderno a las barras
                    borderSkipped: false
                },";
            }
            ?>
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { 
                    display: true, 
                    position: 'top',
                    labels: { font: { size: 13, weight: 'bold' } }
                }
            },
            scales: {
                y: { 
                    beginAtZero: false, 
                    title: { display: true, text: 'Lectura del Medidor (m³)', font: {weight: 'bold'} } 
                },
                x: { 
                    title: { display: true, text: 'Hora del Día', font: {weight: 'bold'} },
                    grid: { display: false } // Quitamos las líneas verticales del fondo para que se vea más limpio
                }
            }
        }
    });
</script>

</body>
</html>