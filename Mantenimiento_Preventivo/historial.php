<?php
session_start();
include("../db.php");

if (!isset($_SESSION['nomina'])) { header("Location: ../index.php"); exit(); }

// 🔒 NÓMINAS AUTORIZADAS PARA AÑADIR FALTANTES
$admins_autorizados = ['3767', '0000']; // <-- Pon aquí la nómina autorizada
$puede_editar = in_array($_SESSION['nomina'], $admins_autorizados);

$caldera_filtro = $_GET['c'] ?? 'CALDERA MYRGGO';
$seccion_filtro = $_GET['sec'] ?? 'Todas';
$vista_filtro = $_GET['vista'] ?? 'actual';
$fecha_inicio = $_GET['fi'] ?? '';
$fecha_fin = $_GET['ff'] ?? '';

date_default_timezone_set('America/Mazatlan');

function calcularSemaforo($proxima_fecha, $resultado) {
    if (!$proxima_fecha) return ['color' => '#ffffff', 'texto' => 'SIN REGISTRO', 'txtColor' => '#000'];
    
    $hoy = new DateTime(date('Y-m-d'));
    $vencimiento = new DateTime($proxima_fecha);
    $diferencia = (int)$hoy->diff($vencimiento)->format("%r%a");

    if ($resultado === "FALLA") return ['color' => '#ff4d4d', 'texto' => 'FALLA', 'txtColor' => '#fff'];
    if ($resultado === "REV") return ['color' => '#ffeb3b', 'texto' => 'REVISIÓN', 'txtColor' => '#000'];
    
    if ($diferencia < 0) {
        $dias_pasados = abs($diferencia);
        return ['color' => '#b30000', 'texto' => "VENCIDO (Hace $dias_pasados días)", 'txtColor' => '#fff'];
    }
    if ($diferencia == 0) return ['color' => '#ff4d4d', 'texto' => 'TOCA HOY', 'txtColor' => '#fff'];
    if ($diferencia > 0 && $diferencia <= 2) return ['color' => '#ffeb3b', 'texto' => "POR VENCER (En $diferencia días)", 'txtColor' => '#000'];
    
    return ['color' => '#4caf50', 'texto' => "VIGENTE (Faltan $diferencia días)", 'txtColor' => '#fff'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes de Mantenimiento</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f7f6; padding: 20px; font-size: 13px; }
        .container { background: white; max-width: 1300px; margin: auto; padding: 20px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        .header-blue { background: #0e154d; color: white; }
        
        .filtro-box { background: #e0f2f1; padding: 15px; border-radius: 5px; margin-bottom: 15px; display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; justify-content: space-between; border: 1px solid #b2dfdb;}
        .grupo-filtros { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;}
        .filtro-item { display: flex; flex-direction: column; text-align: left;}
        select, input[type="date"] { padding: 8px; font-size: 13px; border-radius: 4px; border: 1px solid #009688; outline: none; margin-top: 5px;}
        .btn-buscar { background: #009688; color: white; border: none; padding: 9px 15px; cursor: pointer; border-radius: 4px; font-weight: bold; }
        .btn-volver { background: #0e154d; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; font-weight: bold; }
        .grupo-header { background: #eceff1; cursor: pointer; transition: 0.2s; }
        .grupo-header:hover { background: #cfd8dc; }
        .grupo-titulo { font-weight: bold; font-size: 14px; text-align: left; padding: 12px; color: #0e154d; border-left: 5px solid #009688;}
        
        /* Botón Añadir Faltante */
        .btn-agregar { background: #2196f3; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-weight: bold; font-size: 11px; transition: 0.2s; display: inline-block; border: none; white-space: nowrap;}
        .btn-agregar:hover { background: #1976d2; }
    </style>
    <script src="../alertas.js"></script>
</head>
<body>
<div class="container">
    <div class="filtro-box">
        <form method="GET" class="grupo-filtros">
            <div class="filtro-item">
                <label style="font-weight: bold; color: #00796b;">Modo de Vista:</label>
                <select name="vista" id="selector_vista" style="background: #fff3e0; border-color: #ff9800;" onchange="mostrarFechas()">
                    <option value="actual" <?php if($vista_filtro=='actual') echo 'selected';?>>Último Estatus</option>
                    <option value="completo" <?php if($vista_filtro=='completo') echo 'selected';?>>Historial Completo</option>
                </select>
            </div>
            <div class="filtro-item">
                <label style="font-weight: bold; color: #00796b;">Equipo:</label>
                <select name="c">
                    <option value="CALDERA MYRGGO" <?php if($caldera_filtro=='CALDERA MYRGGO') echo 'selected';?>>CALDERA MYRGGO</option>
                    <option value="CALDERA CLEAVER BROOKS" <?php if($caldera_filtro=='CALDERA CLEAVER BROOKS') echo 'selected';?>>CLEAVER BROOKS</option>
                </select>
            </div>
            <div class="filtro-item">
                <label style="font-weight: bold; color: #00796b;">Frecuencia:</label>
                <select name="sec">
                    <option value="Todas" <?php if($seccion_filtro=='Todas') echo 'selected';?>>Ver Todas</option>
                    <option value="Semanal" <?php if($seccion_filtro=='Semanal') echo 'selected';?>>Semanal</option>
                    <option value="Mensual" <?php if($seccion_filtro=='Mensual') echo 'selected';?>>Mensual</option>
                    <option value="Trimestral" <?php if($seccion_filtro=='Trimestral') echo 'selected';?>>Trimestral</option>
                    <option value="Semestral" <?php if($seccion_filtro=='Semestral') echo 'selected';?>>Semestral</option>
                    <option value="Anual" <?php if($seccion_filtro=='Anual') echo 'selected';?>>Anual</option>
                </select>
            </div>
            <div id="caja_fechas" style="display: <?php echo ($vista_filtro=='actual') ? 'none' : 'flex'; ?>; gap: 15px;">
                <div class="filtro-item">
                    <label style="font-weight: bold; color: #00796b;">Desde:</label>
                    <input type="date" name="fi" value="<?php echo $fecha_inicio; ?>">
                </div>
                <div class="filtro-item">
                    <label style="font-weight: bold; color: #00796b;">Hasta:</label>
                    <input type="date" name="ff" value="<?php echo $fecha_fin; ?>">
                </div>
            </div>
            <div class="filtro-item">
                <button type="submit" class="btn-buscar">Filtrar / Buscar</button>
            </div>
        </form>
        <script>
            function mostrarFechas() {
                var vista = document.getElementById("selector_vista").value;
                var caja = document.getElementById("caja_fechas");
                if(vista === 'actual') {
                    caja.style.display = 'none';
                } else {
                    caja.style.display = 'flex';
                }
            }
        </script>
        <a href="menu.php" class="btn-volver">Volver al Menú</a>
    </div>

    <?php if($vista_filtro == 'actual'): ?>
        <h2 style="color: #0e154d; margin-bottom: 5px;">ESTATUS ACTUAL DE MANTENIMIENTO</h2>
        <p style="color: #666; font-style: italic; margin-top: 0;">Muestra únicamente el estado de la última revisión realizada a cada componente.</p>
    <?php else: ?>
        <h2 style="color: #0e154d; margin-bottom: 5px;">HISTORIAL DE BITÁCORA</h2>
        <p style="color: #666; font-style: italic; margin-top: 0;">Mostrando todos los registros pasados. Usa los filtros "Desde" y "Hasta" para buscar un lapso específico.</p>
    <?php endif; ?>

    <table>
        <thead>
            <tr class="header-blue">
                <th>Actividad</th>
                <th>Frecuencia</th>
                <th>Fecha de Ejecución</th>
                <th>Próxima Fecha</th>
                <th>Resultado</th>
                <th>Observaciones</th>
                <th>Operador</th>
                <th>Semáforo Generado</th>
                <?php if ($puede_editar): ?>
                    <th style="width: 100px;">Añadir Registro</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt_max = $db->query("SELECT MAX(id) as max_id FROM ejecucion_mantenimiento GROUP BY id_tarea");
            $ultimos_ids = [];
            while($m = $stmt_max->fetch(PDO::FETCH_ASSOC)) {
                $ultimos_ids[$m['max_id']] = true;
            }

            $condiciones = "t.equipo = :caldera AND t.frecuencia_nombre != 'Diario'";
            $parametros = [':caldera' => $caldera_filtro];

            if ($seccion_filtro !== 'Todas') {
                $condiciones .= " AND t.frecuencia_nombre = :sec";
                $parametros[':sec'] = $seccion_filtro;
            }

            // OJO: Aquí sumé t.id as id_tarea a la consulta
            if ($vista_filtro === 'actual') {
                $sql = "SELECT t.id as id_tarea, e.id as id_ejecucion, t.actividad, t.frecuencia_nombre, e.fecha_ejecucion, e.fecha_vencimiento, e.resultado, e.responsable_nomina, e.observaciones 
                        FROM tareas_catalogo t 
                        LEFT JOIN (
                            SELECT * FROM ejecucion_mantenimiento 
                            WHERE id IN (SELECT MAX(id) FROM ejecucion_mantenimiento GROUP BY id_tarea)
                        ) e ON t.id = e.id_tarea 
                        WHERE $condiciones 
                        ORDER BY CASE t.frecuencia_nombre 
                            WHEN 'Semanal' THEN 1 WHEN 'Mensual' THEN 2 WHEN 'Trimestral' THEN 3 
                            WHEN 'Semestral' THEN 4 WHEN 'Anual' THEN 5 ELSE 6 END";
            } else {
                $sql = "SELECT t.id as id_tarea, e.id as id_ejecucion, t.actividad, t.frecuencia_nombre, e.fecha_ejecucion, e.fecha_vencimiento, e.resultado, e.responsable_nomina, e.observaciones 
                        FROM ejecucion_mantenimiento e 
                        JOIN tareas_catalogo t ON e.id_tarea = t.id 
                        WHERE $condiciones";
                
                if ($fecha_inicio !== '') {
                    $sql .= " AND date(e.fecha_ejecucion) >= :fi";
                    $parametros[':fi'] = $fecha_inicio;
                }
                if ($fecha_fin !== '') {
                    $sql .= " AND date(e.fecha_ejecucion) <= :ff";
                    $parametros[':ff'] = $fecha_fin;
                }
                $sql .= " ORDER BY e.fecha_ejecucion DESC, t.frecuencia_nombre ASC LIMIT 300";
            }
            
            $stmt = $db->prepare($sql);
            $stmt->execute($parametros);

            $grupo_agrupador = '';
            while($row = $stmt->fetch(PDO::FETCH_ASSOC)): 
                $es_ultimo_absoluto = isset($ultimos_ids[$row['id_ejecucion']]);
                
                if ($vista_filtro === 'actual' || $es_ultimo_absoluto) {
                    $sem = calcularSemaforo($row['fecha_vencimiento'], $row['resultado']);
                } else {
                    $sem = ['color' => '#cfd8dc', 'texto' => 'REALIZADO', 'txtColor' => '#37474f'];
                }
                
                $fecha_ej_formato = $row['fecha_ejecucion'] ? date('d-M-Y', strtotime($row['fecha_ejecucion'])) : '---';
                $fecha_pr_formato = $row['fecha_vencimiento'] ? date('d-M-Y', strtotime($row['fecha_vencimiento'])) : '---';
                
                $nuevo_grupo = ($vista_filtro === 'actual') ? $row['frecuencia_nombre'] : date('d-M-Y', strtotime($row['fecha_ejecucion']));
                if ($grupo_agrupador !== $nuevo_grupo && $row['fecha_ejecucion']) {
                    $grupo_agrupador = $nuevo_grupo;
                    $texto_barra = ($vista_filtro === 'actual') ? "MANTENIMIENTO " . strtoupper($grupo_agrupador) : "CAPTURAS DEL DÍA: " . $grupo_agrupador;
                    $colspan = $puede_editar ? '9' : '8';
                    echo "
                    <tr class='grupo-header'>
                        <td colspan='{$colspan}' class='grupo-titulo'>🔹 {$texto_barra}</td>
                    </tr>";
                }
            ?>
            <tr>
                <td style="text-align: left; font-weight: bold;"><?php echo $row['actividad']; ?></td>
                <td><?php echo $row['frecuencia_nombre']; ?></td>
                <td style="color: #555;"><?php echo $fecha_ej_formato; ?></td>
                <td style="color: #009688; font-weight: bold;"><?php echo $fecha_pr_formato; ?></td>
                <td style="font-weight: bold;"><?php echo $row['resultado'] ?? 'N/A'; ?></td>
                <td style="text-align: left; font-size: 12px; max-width: 250px; word-wrap: break-word;"><?php echo htmlspecialchars($row['observaciones'] ?? ''); ?></td>
                <td><?php echo $row['responsable_nomina'] ?? '---'; ?></td>
                <td style="background-color: <?php echo $sem['color']; ?>; color: <?php echo $sem['txtColor']; ?>; font-weight: bold; border: 1px solid #999;">
                    <?php echo $sem['texto']; ?>
                </td>
                
                <!-- COLUMNA EXCLUSIVA PARA AÑADIR FALTANTES -->
                <?php if ($puede_editar): ?>
                    <td>
                        <a href="agregar_faltante.php?id_tarea=<?= $row['id_tarea'] ?>" class="btn-agregar">+ Añadir Faltante</a>
                    </td>
                <?php endif; ?>

            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
</body>
</html>ñ