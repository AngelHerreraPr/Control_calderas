<?php
session_start();
include("../../db.php");

if (!isset($_SESSION['nomina'])) { 
    header("Location: ../index.php"); 
    exit(); 
}

$frecuencia = $_GET['f'] ?? 'Diario';
$caldera_sel = $_GET['caldera'] ?? 'CALDERA MYRGGO';

date_default_timezone_set('America/Mexico_City');

// MAGIA 1: Calculamos los límites de tiempo exactos dependiendo de la sección
function obtenerLimitesPeriodo($frec) {
    $hoy = time();
    switch($frec) {
        case 'Diario':
            return ['inicio' => date('Y-m-d'), 'fin' => date('Y-m-d'), 'nombre' => 'hoy'];
        case 'Semanal':
            return [
                'inicio' => date('Y-m-d', strtotime('monday this week', $hoy)),
                'fin' => date('Y-m-d', strtotime('sunday this week', $hoy)),
                'nombre' => 'esta semana'
            ];
        case 'Mensual':
            return [
                'inicio' => date('Y-m-01', $hoy),
                'fin' => date('Y-m-t', $hoy),
                'nombre' => 'este mes'
            ];
        case 'Trimestral':
            $mes = date('n', $hoy);
            $trimestre = ceil($mes / 3);
            $mes_inicio = ($trimestre - 1) * 3 + 1;
            $mes_fin = $trimestre * 3;
            return [
                'inicio' => date("Y-m-01", strtotime(date('Y') . "-$mes_inicio-01")),
                'fin' => date("Y-m-t", strtotime(date('Y') . "-$mes_fin-01")),
                'nombre' => 'este trimestre'
            ];
        case 'Semestral':
            $mes = date('n', $hoy);
            if ($mes <= 6) {
                return ['inicio' => date('Y-01-01'), 'fin' => date('Y-06-30'), 'nombre' => 'este semestre'];
            } else {
                return ['inicio' => date('Y-07-01'), 'fin' => date('Y-12-31'), 'nombre' => 'este semestre'];
            }
        case 'Anual':
            return ['inicio' => date('Y-01-01'), 'fin' => date('Y-12-31'), 'nombre' => 'este año'];
        default:
            return ['inicio' => '2000-01-01', 'fin' => '2100-12-31', 'nombre' => 'este periodo'];
    }
}

$limites = obtenerLimitesPeriodo($frecuencia);
$hoy_date = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Captura - <?php echo $frecuencia; ?></title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f7f6; padding: 20px; font-size: 13px;}
        .container { background: white; max-width: 1000px; margin: auto; padding: 20px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        .header-blue { background: #0e154d; color: white; }
        .actividad-cell { text-align: left; font-weight: bold; width: 30%; background: #f9f9f9;}
        .opciones label { cursor: pointer; font-weight: bold; margin: 0 5px; }
        .ok { color: #2e7d32; } .falla { color: #c62828; } .rev { color: #f57f17; }
        input[type="text"] { width: 90%; padding: 5px; border: 1px solid #aaa; border-radius: 4px; }
        .btn-enviar { background: #009688; color: white; padding: 15px; width: 100%; border: none; font-weight: bold; font-size: 16px; margin-top: 20px; cursor: pointer; border-radius: 5px;}
        .btn-enviar:hover { background: #00796b; }
        .btn-bloqueado { background: #9e9e9e; color: white; cursor: not-allowed; }
        .btn-bloqueado:hover { background: #9e9e9e; }
    </style>
</head>
<body>

<div class="container">
    <a href="../menu.php" style="text-decoration: none; color: #0e154d; font-weight: bold;">⬅ Volver al Menú</a>
    <h2 style="color: #0e154d; margin-bottom: 5px;">CAPTURA DE DATOS - <?php echo strtoupper($frecuencia); ?></h2>
    <p style="margin-top: 0; color: #555;">Equipo: <b><?php echo $caldera_sel; ?></b> | Operador: <b><?php echo $_SESSION['nombre_usuario'] ?? $_SESSION['nomina']; ?></b></p>

    <div style="background: #e0f2f1; padding: 10px; border-left: 5px solid #009688; margin-bottom: 15px;">
        <b>📌 Información de Sistema:</b> Solo se permite 1 captura por periodo. <br>
        Periodo actual (<?php echo $limites['nombre']; ?>): <b>Del <?php echo date('d/M/Y', strtotime($limites['inicio'])); ?> al <?php echo date('d/M/Y', strtotime($limites['fin'])); ?></b>
    </div>

    <form action="guardar_mantenimiento.php" method="POST">
        <input type="hidden" name="caldera" value="<?php echo $caldera_sel; ?>">
        <input type="hidden" name="frecuencia" value="<?php echo $frecuencia; ?>">

        <table>
            <thead>
                <tr class="header-blue">
                    <th>Actividades a Realizar</th>
                    <th>Frecuencia</th>
                    <th>Estado de Captura</th>
                    <th>Observaciones</th>
                </tr>
            </thead>
            <tbody>
                <?php
          
                $sql = "SELECT t.id, t.actividad, t.frecuencia_nombre, e.fecha_ejecucion, e.fecha_vencimiento 
                        FROM tareas_catalogo t
                        LEFT JOIN (
                            SELECT id_tarea, fecha_ejecucion, fecha_vencimiento FROM ejecucion_mantenimiento 
                            WHERE id IN (SELECT MAX(id) FROM ejecucion_mantenimiento GROUP BY id_tarea)
                        ) e ON t.id = e.id_tarea
                        WHERE t.equipo = :caldera AND t.frecuencia_nombre = :frec";
                
                $stmt = $db->prepare($sql);
                $stmt->execute([':caldera' => $caldera_sel, ':frec' => $frecuencia]);

                $todas_bloqueadas = true; // Para ocultar el botón si ya todo está hecho

                while($t = $stmt->fetch(PDO::FETCH_ASSOC)): 
                    $ya_realizado = false;
                    $estado_html = "";
                    
                    
                    if ($t['fecha_ejecucion'] !== null) {
                        $fecha_ej_solo_dia = date('Y-m-d', strtotime($t['fecha_ejecucion']));
                        if ($fecha_ej_solo_dia >= $limites['inicio'] && $fecha_ej_solo_dia <= $limites['fin']) {
                            $ya_realizado = true;
                        }
                    }

                    if ($ya_realizado) {
                    
                        $estado_html = "<span style='color: #2e7d32; font-weight: bold;'> Ya realizado {$limites['nombre']}</span><br><span style='color: #666; font-size: 11px;'>({$fecha_ej_solo_dia})</span>";
                    } else {
                       
                        $todas_bloqueadas = false;
                        $estado_html = "
                            <label class='ok'><input type='radio' name='res[{$t['id']}]' value='OK' required> OK</label>
                            <label class='falla'><input type='radio' name='res[{$t['id']}]' value='FALLA'> FALLA</label>
                            <label class='rev'><input type='radio' name='res[{$t['id']}]' value='REV'> REV</label>
                        ";

                
                        if ($t['fecha_vencimiento'] !== null && $t['fecha_vencimiento'] < $hoy_date) {
                            $dias_tarde = (new DateTime($hoy_date))->diff(new DateTime($t['fecha_vencimiento']))->days;
                            $estado_html .= "<br><span style='color: #c62828; font-size: 11px; font-weight: bold;'>⚠️ ATRASADO POR {$dias_tarde} DÍAS</span>";
                        } else {
                            $estado_html .= "<br><span style='color: #009688; font-size: 11px;'>Pendiente de captura</span>";
                        }
                    }
                ?>
                    <tr>
                        <td class="actividad-cell"><?php echo $t['actividad']; ?></td>
                        <td><?php echo $t['frecuencia_nombre']; ?></td>
                        
                        <td class="opciones">
                            <?php echo $estado_html; ?>
                        </td>
                        
                        <td>
                            <?php if($ya_realizado): ?>
                                <input type="text" disabled placeholder="Bloqueado" style="background:#eee; cursor:not-allowed;">
                            <?php else: ?>
                                <input type="text" name="obs[<?php echo $t['id']; ?>]" placeholder="Notas...">
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <?php if($todas_bloqueadas): ?>
            <button type="button" class="btn-enviar btn-bloqueado">TODAS LAS TAREAS FUERON COMPLETADAS <?php echo strtoupper($limites['nombre']); ?></button>
        <?php else: ?>
            <button type="submit" class="btn-enviar"> GUARDAR Y CALCULAR FECHAS</button>
        <?php endif; ?>
    </form>
</div>

</body>
</html>