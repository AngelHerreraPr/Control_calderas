<?php
session_start();
date_default_timezone_set('America/Mexico_City'); 

include("../db.php");

if (!isset($_SESSION['nomina'])) { header("Location: index.php"); exit(); }

$fecha_filtro = isset($_GET['f']) ? $_GET['f'] : date('Y-m-d');
$caldera_filtro = isset($_GET['c']) ? $_GET['c'] : 'todas'; 

// --- CARGAMOS LA CONFIGURACIÓN PARA PINTAR LOS COLORES DINÁMICAMENTE ---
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
        $es_fo = (strpos(strtoupper($row['verif_flama']), 'F.O.') !== false);
        if ($es_fo && $campo !== 'hora' && $campo !== 'nomina') {
            return "F.O.";
        }
        return ($row[$campo] !== null && $row[$campo] !== false) ? $row[$campo] : "";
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
    <title>Reporte Fiel Excel</title>
    <link rel="stylesheet" href="reporte.css">
</head>
<body>

<div class="no-print">
    <form method="GET" style="display: flex; gap: 15px; align-items: center; width: 100%;">
        
        <div>
            <b>Fecha:</b> 
            <input type="date" name="f" value="<?php echo $fecha_filtro; ?>" onchange="this.form.submit()">
        </div>

        <div>
            <b>Caldera:</b>
            <select name="c" onchange="this.form.submit()">
                <option value="todas" <?php if($caldera_filtro == 'todas') echo 'selected'; ?>>Ver Ambas</option>
                <option value="Caldera Myrggo" <?php if($caldera_filtro == 'Caldera Myrggo') echo 'selected'; ?>>Solo Myrggo</option>
                <option value="Caldera Cleaver Brooks" <?php if($caldera_filtro == 'Caldera Cleaver Brooks') echo 'selected'; ?>>Solo Cleaver</option>
            </select>
        </div>

        <button type="button" onclick="window.print()">Imprimir Hoja</button>
        <a href="menu.php" style="margin-left:auto; text-decoration: none; color: #1a73e8; font-weight: bold; border: 1px solid #1a73e8; padding: 5px 10px; border-radius: 4px;">⬅ Volver al Menú</a>
    </form>
</div>

<?php 
if ($caldera_filtro == 'todas') {
    $calderas = ["Caldera Myrggo", "Caldera Cleaver Brooks"]; 
} else {
    $calderas = [$caldera_filtro];
}

foreach ($calderas as $cal): 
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
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'hora', $fecha_filtro); ?>
                <td style="color: #1a73e8; font-size: 10px; font-weight: bold;"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Nomina de capturista</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'nomina', $fecha_filtro); ?>
                <td style="color: #1a73e8; font-size: 10px; font-weight: bold;"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Presion Vapor (<?php echo $config['presion']['min']; ?> - <?php echo $config['presion']['max']; ?> bar)</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'presion', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['presion']['min'], $config['presion']['max']); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Nivel agua Caldera (<?php echo $config['nivel_caldera']['min']; ?> - <?php echo $config['nivel_caldera']['max']; ?>%)</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'nivel_caldera', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['nivel_caldera']['min'], $config['nivel_caldera']['max']); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Nivel agua Tqe condensados (<?php echo $config['nivel_condensados']['min']; ?> - <?php echo $config['nivel_condensados']['max']; ?>%)</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'nivel_condensados', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['nivel_condensados']['min'], $config['nivel_condensados']['max']); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Temp Agua alimentacion (<?php echo $config['temp_agua']['min']; ?> - <?php echo $config['temp_agua']['max']; ?> °C)</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'temp_agua', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['temp_agua']['min'], $config['temp_agua']['max']); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">SDD (<?php echo $config['sdd']['min']; ?> - <?php echo $config['sdd']['max']; ?> ppm)</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'sdd', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['sdd']['min'], $config['sdd']['max']); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">pH (<?php echo $config['ph']['min']; ?> - <?php echo $config['ph']['max']; ?>)</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'ph', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['ph']['min'], $config['ph']['max']); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Dureza (<?php echo $config['dureza']['max']; ?> ppm)</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'dureza', $fecha_filtro); ?>
                <td style="<?php echo color($v, $config['dureza']['max'], 0, 'igual'); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Conductividad (< <?php echo $config['conductividad']['max']; ?> µS/cm)</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'conductividad', $fecha_filtro); ?>
                <td style="<?php echo color($v, 0, $config['conductividad']['max'], 'menor'); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name">Oxígeno disuelto (< <?php echo $config['oxigeno']['max']; ?> ppm)</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'oxigeno', $fecha_filtro); ?>
                <td style="<?php echo color($v, 0, $config['oxigeno']['max'], 'menor'); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name seccion-texto">Verificar Flama / Combustión</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'verif_flama', $fecha_filtro); ?>
                <td style="<?php echo colorTexto($v); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name seccion-texto">Revisar Fugas de Gas / Vapor</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'verif_fugas', $fecha_filtro); ?>
                <td style="<?php echo colorTexto($v); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

        <tr>
            <td class="param-name seccion-texto">Verificar Alarmas Activas</td>
            <?php foreach($horas_columnas as $h): 
                $v = getData($cal, $h, 'verif_alarmas', $fecha_filtro); ?>
                <td style="<?php echo colorTexto($v); ?>"><?php echo $v; ?></td>
            <?php endforeach; ?>
        </tr>

    </table>
<?php endforeach; ?>

</body>
</html>