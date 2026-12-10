<?php
session_start();
date_default_timezone_set('America/Mexico_City');
include("../db.php");

if (!isset($_SESSION['nomina'])) { 
    header("Location: ../index.php"); 
    exit(); 
}

// 1. Extraemos hasta 150 fechas para tener un historial amplio visible
$sql_fechas = "SELECT DISTINCT fecha FROM registros 
               UNION 
               SELECT DISTINCT fecha FROM registros_diarios_calentadores 
               ORDER BY fecha DESC LIMIT 150";
$stmt_fechas = $db->query($sql_fechas);
$fechas_disponibles = $stmt_fechas ? $stmt_fechas->fetchAll(PDO::FETCH_COLUMN) : [];

// 2. Diccionarios de traducción al español
$meses_es = [
    '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
    '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
    '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
];
$dias_es = [
    'Monday' => 'Lunes', 'Tuesday' => 'Martes', 'Wednesday' => 'Miércoles',
    'Thursday' => 'Jueves', 'Friday' => 'Viernes', 'Saturday' => 'Sábado', 'Sunday' => 'Domingo'
];

// 3. Agrupamos las fechas por Año -> Mes -> Semana
$historial_agrupado = [];
foreach ($fechas_disponibles as $f) {
    $fecha_obj = new DateTime($f);
    $anio = $fecha_obj->format('Y');
    $mes_num = $fecha_obj->format('m');
    $nombre_mes = $meses_es[$mes_num];
    
    // Obtenemos la semana estándar ISO
    $semana_iso = $fecha_obj->format('W');
    $anio_iso = $fecha_obj->format('o'); 
    
    // Calculamos inicio y fin de la semana para la etiqueta
    $lunes = (clone $fecha_obj)->setISODate((int)$anio_iso, (int)$semana_iso, 1)->format('d/m');
    $domingo = (clone $fecha_obj)->setISODate((int)$anio_iso, (int)$semana_iso, 7)->format('d/m');
    $etiqueta_semana = "Semana del $lunes al $domingo";
    
    $historial_agrupado[$anio][$nombre_mes][$etiqueta_semana][] = $f;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Bitácoras</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f7f6; font-family: 'Segoe UI', sans-serif; margin: 0; padding: 20px; }
        .container { max-width: 950px; margin: auto; }
        
        /* Encabezado */
        .header-bar { display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 20px 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 30px; border-left: 5px solid #1a73e8; }
        .header-bar h2 { margin: 0; color: #1e293b; font-size: 22px; }
        .btn-cerrar { background: #c62828; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: bold; transition: 0.2s; box-shadow: 0 2px 5px rgba(198, 40, 40, 0.3); }
        .btn-cerrar:hover { background: #b71c1c; transform: translateY(-2px); }

        /* Acordeón (Meses) */
        details { background: white; border-radius: 12px; margin-bottom: 15px; box-shadow: 0 3px 10px rgba(0,0,0,0.04); overflow: hidden; transition: all 0.3s ease; }
        details[open] { box-shadow: 0 5px 20px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; }
        
        summary { padding: 18px 25px; font-size: 18px; font-weight: bold; cursor: pointer; background: #fff; color: #334155; list-style: none; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid transparent; transition: background 0.2s; }
        summary:hover { background: #f8fafc; }
        details[open] summary { border-bottom: 1px solid #e2e8f0; background: #f8fafc; color: #1a73e8; }
        
        summary::-webkit-details-marker { display: none; }
        summary::after { content: '\f107'; font-family: 'Font Awesome 6 Free'; font-weight: 900; font-size: 18px; color: #94a3b8; transition: transform 0.3s ease; }
        details[open] summary::after { transform: rotate(180deg); color: #1a73e8; }

        .mes-content { padding: 20px 25px; background: #fdfdfd; }
        
        /* Semanas */
        .semana-header { background: #f1f5f9; padding: 10px 15px; border-radius: 6px; color: #475569; font-size: 15px; font-weight: bold; margin-top: 15px; margin-bottom: 15px; border-left: 4px solid #94a3b8; display: flex; align-items: center; }
        .semana-header i { color: #64748b; margin-right: 10px; font-size: 18px; }

        /* Tarjetas de Días */
        .grid-dias { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; margin-bottom: 25px; }
        .dia-card { background: white; border-radius: 10px; padding: 15px; text-align: center; text-decoration: none; color: #475569; font-weight: 600; font-size: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.04); border: 1px solid #e2e8f0; transition: all 0.2s ease; display: flex; flex-direction: column; align-items: center; gap: 6px; }
        .dia-card i { font-size: 22px; color: #64748b; transition: color 0.2s; }
        .dia-card span.fecha-completa { font-size: 12px; color: #94a3b8; font-weight: normal; }
        
        .dia-card:hover { transform: translateY(-3px); border-color: #1a73e8; box-shadow: 0 6px 12px rgba(26,115,232,0.12); color: #1a73e8; }
        .dia-card:hover i { color: #1a73e8; }
        
        .anio-header { margin-top: 30px; margin-bottom: 15px; color: #64748b; font-size: 16px; font-weight: bold; border-bottom: 2px solid #cbd5e1; padding-bottom: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-bar">
            <h2><i class="fas fa-file-signature text-primary me-2"></i> Historial de Días</h2>
            <a href="../index.php?logout=1" class="btn-cerrar"><i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesión</a>
        </div>
        
        <p style="color:#64748b; margin-bottom:25px; font-size: 15px;">
            <i class="fas fa-info-circle me-1"></i> Despliega un mes para ver las semanas archivadas. Haz clic en un día para abrir su reporte en modo lectura.
        </p>

        <?php if(empty($historial_agrupado)): ?>
            <div style="background: white; padding: 40px; text-align: center; border-radius: 12px; border: 1px dashed #ccc;">
                <i class="fas fa-folder-open" style="font-size: 40px; color: #cbd5e1; margin-bottom: 15px;"></i>
                <p style="color: #64748b; font-size: 18px; margin:0;">Aún no hay registros en la base de datos.</p>
            </div>
        <?php else: ?>
            
            <?php 
            $primer_mes_abierto = true; 

            foreach($historial_agrupado as $anio => $meses): ?>
                
                <div class="anio-header"><i class="fas fa-calendar me-2"></i> Historial del Año <?= htmlspecialchars($anio) ?></div>
                
                <?php foreach($meses as $nombre_mes => $semanas): ?>
                    
                    <details <?= $primer_mes_abierto ? 'open' : '' ?>>
                        <summary>
                            <span><i class="far fa-calendar-alt me-2" style="color: #1a73e8;"></i> <?= htmlspecialchars($nombre_mes) ?> <?= htmlspecialchars($anio) ?></span>
                        </summary>
                        
                        <div class="mes-content">
                            <?php foreach($semanas as $etiqueta_semana => $dias): ?>
                                <div class="semana-header">
                                    <i class="fas fa-calendar-week"></i> <?= htmlspecialchars($etiqueta_semana) ?>
                                </div>
                                
                                <div class="grid-dias">
                                    <?php foreach($dias as $f): 
                                        $obj_fecha = new DateTime($f);
                                        $dia_semana = $dias_es[$obj_fecha->format('l')];
                                        $num_dia = $obj_fecha->format('d');
                                        $fecha_corta = $obj_fecha->format('d/m/Y');
                                    ?>
                                        <a href="reporte.php?f=<?= htmlspecialchars($f) ?>" class="dia-card" target="_blank">
                                            <i class="fas fa-clipboard-list"></i>
                                            <?= $dia_semana ?> <?= $num_dia ?>
                                            <span class="fecha-completa"><?= $fecha_corta ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </details>

                    <?php $primer_mes_abierto = false; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>

        <?php endif; ?>
    </div>
</body>
</html>