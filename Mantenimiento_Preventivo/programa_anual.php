<?php
session_start();
include("../db.php"); 

if (!isset($_SESSION['nomina'])) { header("Location: index.php"); exit(); }

$caldera_filtro = $_GET['c'] ?? 'CALDERA MYRGGO';
$anio = $_GET['anio'] ?? date('Y');

// 1. Obtenemos las tareas excluyendo las Diarias
$sql_tareas = "SELECT id, actividad, frecuencia_nombre FROM tareas_catalogo 
               WHERE equipo = :caldera AND frecuencia_nombre != 'Diario'
               ORDER BY id ASC";
$stmt_tareas = $db->prepare($sql_tareas);
$stmt_tareas->execute([':caldera' => $caldera_filtro]);
$tareas_raw = $stmt_tareas->fetchAll(PDO::FETCH_ASSOC);

// Agrupamos las tareas por frecuencia para poder dibujar tablas separadas
$tareas = ['Semanal' => [], 'Mensual' => [], 'Trimestral' => [], 'Semestral' => [], 'Anual' => []];
foreach($tareas_raw as $t) {
    if(isset($tareas[$t['frecuencia_nombre']])) {
        $tareas[$t['frecuencia_nombre']][] = $t;
    }
}

// 2. Obtenemos el historial exitoso (OK) del año y calculamos en qué semana/mes/trimestre cayó
$sql_ej = "SELECT id_tarea, fecha_ejecucion 
           FROM ejecucion_mantenimiento 
           WHERE caldera = :caldera 
AND YEAR(fecha_ejecucion) = :anio 
AND resultado = 'OK'";
$stmt_ej = $db->prepare($sql_ej);
$stmt_ej->execute([':caldera' => $caldera_filtro, ':anio' => (string)$anio]);

$realizados = ['Semanal' => [], 'Mensual' => [], 'Trimestral' => [], 'Semestral' => [], 'Anual' => []];

while($row = $stmt_ej->fetch(PDO::FETCH_ASSOC)) {
    $fecha = new DateTime($row['fecha_ejecucion']);
    $id_t = $row['id_tarea'];
    
    // Cálculos de calendario
    $semana = (int)$fecha->format("W"); // Semana del año (1 a 52)
    $mes = (int)$fecha->format("n");    // Mes (1 a 12)
    $trimestre = ceil($mes / 3);        // Trimestre (1 a 4)
    $semestre = ceil($mes / 6);         // Semestre (1 a 2)
    
    // Guardamos que se realizó en ese periodo específico
    $realizados['Semanal'][$id_t][$semana] = true;
    $realizados['Mensual'][$id_t][$mes] = true;
    $realizados['Trimestral'][$id_t][$trimestre] = true;
    $realizados['Semestral'][$id_t][$semestre] = true;
    $realizados['Anual'][$id_t][1] = true;
}

$meses_nombres = [1=>'Ene', 2=>'Feb', 3=>'Mar', 4=>'Abr', 5=>'May', 6=>'Jun', 7=>'Jul', 8=>'Ago', 9=>'Sep', 10=>'Oct', 11=>'Nov', 12=>'Dic'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Programa Anual de Mantenimiento</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f7f6; padding: 20px; font-size: 12px; }
        .container { background: white; margin: auto; padding: 20px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .table-responsive { overflow-x: auto; margin-bottom: 30px; border: 1px solid #ccc; border-radius: 5px; }
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        th, td { border: 1px solid #aaa; padding: 6px; text-align: center; }
        .header-blue { background: #0e154d; color: white; }
        
        .col-pequena { width: 1.5%; font-size: 10px; } 
        .hecho { background-color: #4caf50; color: white; font-weight: bold; }
        .vacio { color: #ddd; }
        
        .titulo-seccion { background: #e0f2f1; color: #00796b; padding: 10px; margin: 0; border-left: 5px solid #009688; font-size: 15px; }
        
        .top-bar { display: flex; justify-content: space-between; margin-bottom: 20px; align-items: center;}
        select { padding: 6px; font-size: 14px; border-radius: 4px; border: 1px solid #009688;}
        .btn { background: #009688; color: white; padding: 8px 15px; border-radius: 4px; text-decoration: none; font-weight: bold; border: none; cursor:pointer;}
        
        .print-only { display: none; }

        /* ========================================================
           MAGIA PARA IMPRIMIR
           ======================================================== */
        @media print {
            @page { 
                size: landscape; 
                margin: 5mm; 
            }
            body { background: white; padding: 0; }
            .container { box-shadow: none; padding: 0; }
            
            .no-print { display: none !important; }
            
            .print-only { display: block; text-align: center; margin-bottom: 15px; font-size: 16px; font-weight: bold; color: #555; }
            
            /* LA SOLUCIÓN AL CORTE DE PÁGINA ESTÁ AQUÍ */
            .table-responsive { 
                overflow-x: visible !important; 
                border: none; 
                margin-bottom: 20px;
                /* Estas reglas le dicen a la impresora que NO parta la tabla a la mitad */
                page-break-inside: avoid; 
                break-inside: avoid;
            }
            
            /* También evitamos que las filas se rompan a la mitad */
            tr { page-break-inside: avoid; page-break-after: auto; }
            
            table { min-width: 100% !important; border-collapse: collapse; page-break-inside: auto; }
            
            th, td { font-size: 9px !important; padding: 2px !important; border: 1px solid #000 !important; }
            .titulo-seccion { font-size: 12px; padding: 5px; color: black; background: #eee !important; border-left: 3px solid #000; }
            
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .hecho { background-color: #4caf50 !important; color: white !important; }
            .header-blue { background: #0e154d !important; color: white !important; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="top-bar no-print">
        <form method="GET" style="display:flex; gap: 15px; align-items: center;">
            <div>
                <b style="color:#00796b;">Equipo:</b> 
                <select name="c" onchange="this.form.submit()">
                    <option <?php if($caldera_filtro=='CALDERA MYRGGO') echo 'selected';?>>CALDERA MYRGGO</option>
                    <option <?php if($caldera_filtro=='CALDERA CLEAVER BROOKS') echo 'selected';?>>CALDERA CLEAVER BROOKS</option>
                </select>
            </div>
            <div>
                <b style="color:#00796b;">Año:</b> 
                <select name="anio" onchange="this.form.submit()">
                    <option value="2025" <?php if($anio=='2025') echo 'selected';?>>2025</option>
                    <option value="2026" <?php if($anio=='2026') echo 'selected';?>>2026</option>
                </select>
            </div>
        </form>
        <div>
            <a href="menu.php" class="btn" style="background:#0e154d;">⬅ Volver al Menú</a>
            <button class="btn" onclick="window.print()">🖨️ Imprimir</button>
        </div>
    </div>

    <div class="print-only">
        REPORTE FILTRADO: <?php echo htmlspecialchars($caldera_filtro); ?>
    </div>

    <h2 style="text-align: center; color: #0e154d; margin-top: 0;">PROGRAMA ANUAL DE MANTENIMIENTO <?php echo htmlspecialchars($anio); ?></h2>

    <?php if(!empty($tareas['Semanal'])): ?>
    <h3 class="titulo-seccion"> SEMANAL</h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr class="header-blue">
                    <th style="width: 20%; text-align: left;">Actividad</th>
                    <?php for($i=1; $i<=52; $i++): ?>
                        <th class="col-pequena" title="Semana <?php echo $i; ?>">S<?php echo $i; ?></th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach($tareas['Semanal'] as $t): ?>
                <tr>
                    <td style="text-align: left; font-weight: bold; color: #444;"><?php echo $t['actividad']; ?></td>
                    <?php for($i=1; $i<=52; $i++): ?>
                        <?php if(isset($realizados['Semanal'][$t['id']][$i])): ?>
                            <td class="hecho">R</td>
                        <?php else: ?>
                            <td class="vacio">-</td>
                        <?php endif; ?>
                    <?php endfor; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if(!empty($tareas['Mensual'])): ?>
    <h3 class="titulo-seccion">MENSUAL</h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr class="header-blue">
                    <th style="width: 30%; text-align: left;">Actividad</th>
                    <?php foreach($meses_nombres as $m): ?>
                        <th><?php echo $m; ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach($tareas['Mensual'] as $t): ?>
                <tr>
                    <td style="text-align: left; font-weight: bold; color: #444;"><?php echo $t['actividad']; ?></td>
                    <?php for($i=1; $i<=12; $i++): ?>
                        <?php if(isset($realizados['Mensual'][$t['id']][$i])): ?>
                            <td class="hecho">R</td>
                        <?php else: ?>
                            <td class="vacio">-</td>
                        <?php endif; ?>
                    <?php endfor; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if(!empty($tareas['Trimestral'])): ?>
    <h3 class="titulo-seccion">TRIMESTRAL</h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr class="header-blue">
                    <th style="width: 40%; text-align: left;">Actividad</th>
                    <th>1er Trimestre (Ene-Mar)</th>
                    <th>2do Trimestre (Abr-Jun)</th>
                    <th>3er Trimestre (Jul-Sep)</th>
                    <th>4to Trimestre (Oct-Dic)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($tareas['Trimestral'] as $t): ?>
                <tr>
                    <td style="text-align: left; font-weight: bold; color: #444;"><?php echo $t['actividad']; ?></td>
                    <?php for($i=1; $i<=4; $i++): ?>
                        <?php if(isset($realizados['Trimestral'][$t['id']][$i])): ?>
                            <td class="hecho">Realizado</td>
                        <?php else: ?>
                            <td class="vacio">-</td>
                        <?php endif; ?>
                    <?php endfor; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <div style="display: flex; gap: 20px; flex-wrap: wrap;">
        
        <?php if(!empty($tareas['Semestral'])): ?>
        <div class="table-responsive" style="flex: 1; min-width: 400px;">
            <h3 class="titulo-seccion">SEMESTRAL</h3>
            <table>
                <thead>
                    <tr class="header-blue">
                        <th style="text-align: left;">Actividad</th>
                        <th>Semestre 1 (Ene-Jun)</th>
                        <th>Semestre 2 (Jul-Dic)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($tareas['Semestral'] as $t): ?>
                    <tr>
                        <td style="text-align: left; font-weight: bold; color: #444;"><?php echo $t['actividad']; ?></td>
                        <?php for($i=1; $i<=2; $i++): ?>
                            <?php if(isset($realizados['Semestral'][$t['id']][$i])): ?>
                                <td class="hecho">Realizado</td>
                            <?php else: ?>
                                <td class="vacio">-</td>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if(!empty($tareas['Anual'])): ?>
        <div class="table-responsive" style="flex: 1; min-width: 400px;">
            <h3 class="titulo-seccion">ANUAL</h3>
            <table>
                <thead>
                    <tr class="header-blue">
                        <th style="text-align: left;">Actividad</th>
                        <th>Año <?php echo $anio; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($tareas['Anual'] as $t): ?>
                    <tr>
                        <td style="text-align: left; font-weight: bold; color: #444;"><?php echo $t['actividad']; ?></td>
                        <?php if(isset($realizados['Anual'][$t['id']][1])): ?>
                            <td class="hecho">Completado</td>
                        <?php else: ?>
                            <td class="vacio">-</td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
    </div> 
</div>

</body>
</html>