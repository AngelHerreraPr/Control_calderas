<?php
session_start();
date_default_timezone_set('America/Mexico_City'); // Aseguramos zona horaria correcta

if (!isset($_SESSION['nomina'])) {
    header("Location: index.php");
    exit();
}
include("../db.php");

// Recibimos los filtros del usuario, o usamos el valor por defecto (Hoy y Todas las áreas)
$fecha_reporte = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');
$area_filtro = isset($_GET['area']) ? $_GET['area'] : 'todas';

try {
    // 1. Traer la lista de áreas para ponerlas en el menú desplegable del filtro
    $stmt_areas = $db->query("SELECT id, nombre_area FROM areas_duales ORDER BY id ASC");
    $lista_areas = $stmt_areas->fetchAll(PDO::FETCH_ASSOC);

    // 2. Armar la consulta base (CORREGIDO: Sin la columna nomina fantasma)
    $sql = "SELECT 
                a.nombre_area, 
                e.nombre_grupo, 
                e.equipo_a, 
                e.equipo_b, 
                e.estado_a, 
                e.estado_b,
                h.id AS historial_id,
                h.evidencia_foto, h.comentarios_a, h.comentarios_b, 
                h.accion_mantenimiento, h.responsable, h.fecha_compromiso, h.numero_ot
            FROM equipos_duales e
            INNER JOIN areas_duales a ON e.area_id = a.id
            LEFT JOIN (
                SELECT h1.* FROM historial_duales h1
                INNER JOIN (
                    SELECT equipo_dual_id, MAX(id) as max_id 
                    FROM historial_duales 
                    WHERE DATE(fecha_registro) = ?
                    GROUP BY equipo_dual_id
                ) h2 ON h1.id = h2.max_id
            ) h ON e.id = h.equipo_dual_id ";
            
    $params = [$fecha_reporte];

    // 3. Aplicar el filtro de área si se seleccionó alguna en específico
    if ($area_filtro !== 'todas') {
        $sql .= " WHERE a.id = ? ";
        $params[] = $area_filtro;
    }

    $sql .= " ORDER BY a.id ASC, e.id ASC";
            
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Diario - Excel Format</title>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        body { 
            background-color: #525659; 
            font-family: 'Arial', sans-serif; 
            margin: 0; 
            padding: 10px; 
            display: flex; 
            flex-direction: column;
            align-items: center; 
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* --- ESTILOS DE LA BARRA DE FILTROS --- */
        .filtros-box {
            background: #e9ecef;
            padding: 15px 25px;
            border-radius: 8px;
            margin-bottom: 20px;
            width: 29.7cm; /* Igual que la hoja */
            box-sizing: border-box;
            border-left: 5px solid #19355C;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .hoja-carta { 
            background: white; 
            width: 29.7cm; 
            min-height: 21cm; 
            padding: 0.5cm 0.5cm; 
            box-shadow: 0 0 6px rgba(0,0,0,0.3); 
            position: relative; 
            box-sizing: border-box;
        }
        
        .excel-header {
            display: grid;
            grid-template-columns: 130px 1fr 180px; 
            align-items: center; 
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 15px;
            gap: 10px;
        }
        .excel-logo img { max-width: 100%; height: auto; max-height: 45px; }
        .excel-title { text-align: center; }
        .excel-title h1 { margin: 0; font-size: 13px; text-transform: uppercase; }
        .excel-meta table { width: 100%; font-size: 9px; text-align: right; border: none; margin-bottom: 0;}
        .excel-meta td { padding: 1px; border: none; text-align: left;}
        .excel-meta td:first-child { font-weight: bold; text-align: right; width: 60%;}

        .sub-header { display: flex; justify-content: space-between; font-size: 11px; font-weight: bold; margin-bottom: 8px; }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 15px; 
            font-size: 7px; 
            table-layout: fixed;
        }
        
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { background-color: #d9e1f2; color: black; padding: 3px 2px; text-align: center; border: 1px solid #000; font-weight: bold; font-size: 7px; }
        td { padding: 2px 3px; border: 1px solid #000; text-align: center; vertical-align: middle; word-wrap: break-word; overflow-wrap: break-word; font-size: 7px; line-height: 1.2;}

        th:nth-child(1) { width: 11%; text-align: left; } 
        th:nth-child(2) { width: 7%; }  
        th:nth-child(3) { width: 7%; }  
        th:nth-child(4) { width: 5%; }  
        th:nth-child(5) { width: 5%; }  
        th:nth-child(6) { width: 5%; }  
        th:nth-child(7) { width: 17%; text-align: left; } 
        th:nth-child(8) { width: 15%; text-align: left; } 
        th:nth-child(9) { width: 7%; }  
        th:nth-child(10){ width: 15%; }  
        th:nth-child(11){ width: 6%; }  

        td:nth-child(1), td:nth-child(7), td:nth-child(8) { text-align: left; }

        .equip-wrap { position: relative; padding-top: 12px; }
        .area-inline { position: absolute; top: 1px; left: 50%; transform: translateX(-50%); font-size: 6px; color: #555; background: transparent; padding: 0 2px; border-radius: 2px; white-space: nowrap;}
        .time-badge { font-size: 6px; color: #16a085; font-style: italic; display: block; margin-top: 3px; border-top: 1px dashed #ddd; padding-top: 2px;}

        .celda-editable { background-color: #ffffe0; cursor: text; outline: none; transition: 0.3s; min-height: 16px;}
        .celda-editable:focus { background-color: #ffffff; box-shadow: inset 0 0 5px #19355C;}
        .celda-editable:empty:before { content: " "; color: #aaa;}
        
        .firmas-container { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 15px; }
        .firma-box { text-align: center; }
        .firma-box p { border-top: 1px solid #000; margin-top: 4px; padding-top: 4px; font-weight: bold; font-size: 9px; }
        canvas { border: 1px dashed #ccc; border-radius: 5px; background-color: #fafafa; cursor: crosshair; width: 100%; height: 45px; }
        
        .botones-accion { display: flex; gap: 15px; margin-top: 25px;}
        .btn-accion { flex: 1; color: white; border: none; padding: 12px; font-size: 13px; font-weight: bold; cursor: pointer; border-radius: 5px; text-transform: uppercase; }
        .btn-imprimir { background: #6c757d; }
        .btn-guardar-master { background: #27ae60; box-shadow: 0 2px 4px rgba(0,0,0,0.15); transition: 0.2s;}
        .btn-guardar-master:hover { background: #219653; transform: translateY(-1px); }
        .btn-limpiar { background: #dc3545; color: white; border: none; padding: 3px 6px; border-radius: 3px; font-size: 9px; cursor: pointer; margin-bottom: 3px; }

        /* REGLAS CRÍTICAS PARA IMPRESIÓN */
        @media print {
            @page { size: landscape letter; margin: 3mm; }
            body { background: white; padding: 0; margin: 0; }
            
            /* Magia para desaparecer la barra de filtros en el PDF */
            .no-print { display: none !important; }
            
            .hoja-carta { width: 100% !important; max-width: 100% !important; height: auto; box-shadow: none !important; padding: 2mm !important; margin: 0 !important; box-sizing: border-box !important; transform: scale(0.97); transform-origin: top left;}
            .botones-accion, .btn-limpiar { display: none !important; }
            
            table { font-size: 6.5px !important; }
            th { font-size: 6.5px !important; padding: 2px 1px !important; }
            td { font-size: 6.5px !important; padding: 1.5px 2px !important; white-space: normal !important; word-wrap: break-word !important;}
            canvas { border: none !important; background-color: transparent !important; height: 35px !important; }
            .celda-editable { background-color: transparent !important; box-shadow: none !important; } 
            .celda-editable:empty:before { content: ""; } 
            .area-inline { display: block !important; }
        }
        
        @media screen and (max-width: 1200px) {
            .hoja-carta, .filtros-box { transform: scale(0.8); transform-origin: top center; width: 100%;}
        }
    </style>
</head>
<body>

    <div class="no-print filtros-box">
        <form method="GET" style="display: flex; gap: 20px; align-items: center; margin: 0; flex-wrap: wrap; width: 100%;">
            <div>
                <label style="font-weight: bold; color: #19355C; margin-right: 5px;">📅 Seleccionar Fecha:</label>
                <input type="date" name="fecha" value="<?= htmlspecialchars($fecha_reporte) ?>" onchange="this.form.submit()" style="padding: 8px; border-radius: 4px; border: 1px solid #ccc; font-family: inherit;">
            </div>
            
            <div>
                <label style="font-weight: bold; color: #19355C; margin-right: 5px;">🏭 Filtrar por Área:</label>
                <select name="area" onchange="this.form.submit()" style="padding: 8px; border-radius: 4px; border: 1px solid #ccc; font-family: inherit;">
                    <option value="todas">-- Mostrar Todas las Áreas --</option>
                    <?php foreach($lista_areas as $ar): ?>
                        <option value="<?= $ar['id'] ?>" <?= ($area_filtro == $ar['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ar['nombre_area']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- BOTÓN EXCLUSIVO PARA GUARDAR TODO JUNTO -->
            <button type="button" class="btn-accion btn-guardar-master" onclick="guardarReporteCompleto()" style="margin: 0; padding: 10px 20px;">
                💾 Guardar Cambios
            </button>
            
            <div style="margin-left: auto; display: flex; gap: 15px;">
                <button type="button" class="btn-accion btn-imprimir" onclick="window.print()" style="margin: 0; padding: 10px 20px;">🖨️ Imprimir</button>
                <button type="button" class="btn-accion" style="background:#8e44ad; transition: 0.2s; margin: 0; padding: 10px 20px;" onclick="window.location.href='generar_docuemento.php?fecha=<?= $fecha_reporte ?>&area=<?= $area_filtro ?>'">
                    📄 Generar Documento
                </button>
                <a href="index.php" style="background: #19355C; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold; text-transform: uppercase;">⬅ Volver al Menú</a>
            </div>
        </form>
    </div>

    <div class="hoja-carta" id="documento-imprimible">
        <div class="excel-header">
            <div class="excel-logo">
                <img src="../Logo Progel_small.jpg" alt="Logo Progel"> 
            </div>
            <div class="excel-title">
                <h1>REVISIÓN DE EQUIPOS DUALES</h1>
            </div>
            <div class="excel-meta">
                <table>
                    <tr><td>Página:</td><td>1 de 1</td></tr>
                </table>
            </div>
        </div>

        <div class="sub-header">
            <span>Revisión de equipos duales <?php if($area_filtro != 'todas') echo "(Filtrado)"; ?></span>
            <?php
            // Lógica para calcular el cumplimiento
            $total_equipos = count($registros);
            $equipos_ok = 0;

            foreach ($registros as $reg) {
                // Si ambos son verdes, cuenta como 100% ese equipo
                if ($reg['estado_a'] == 'Verde' && $reg['estado_b'] == 'Verde') {
                    $equipos_ok++;
                }
            }

            $porcentaje = ($total_equipos > 0) ? round(($equipos_ok / $total_equipos) * 100) : 0;

            // Definimos el color del porcentaje según el nivel de cumplimiento
            $color_porcentaje = ($porcentaje >= 90) ? '#27ae60' : (($porcentaje >= 60) ? '#f39c12' : '#e74c3c');
            ?>

            <span style="color: <?= $color_porcentaje ?>; font-size: 14px; border: 1px solid <?= $color_porcentaje ?>; padding: 2px 8px; border-radius: 4px;">
                Cumplimiento: <b><?= $porcentaje ?>%</b>
            </span>
            <span>Mantenimiento Preventivo</span>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Equipo Dual</th>
                    <th>Eq. A</th>
                    <th>Eq. B</th>
                    <th>Est. A</th>
                    <th>Est. B</th>
                    <th>Status</th>
                    <th>Comentarios</th>
                    <th>Acción Mtto</th>
                    <th>F. Comp.</th>
                    <th>Responsable</th>
                    <th># de solicitud</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($registros) > 0): ?>
                    <?php foreach ($registros as $reg): 
                        
                        $est_a = $reg['estado_a'];
                        $est_b = $reg['estado_b'];
                        
                        $bg_a = ($est_a == 'Verde') ? '#C6EFCE' : (($est_a == 'Amarillo') ? '#FFEB9C' : (($est_a == 'Rojo') ? '#FFC7CE' : 'transparent'));
                        $color_a = '#000'; 

                        $bg_b = ($est_b == 'Verde') ? '#C6EFCE' : (($est_b == 'Amarillo') ? '#FFEB9C' : (($est_b == 'Rojo') ? '#FFC7CE' : 'transparent'));
                        $color_b = '#000'; 

                        if ($est_a == 'Verde' && $est_b == 'Verde') {
                            $status_calc = 'OK';
                            $bg_status = '#C6EFCE'; 
                            $color_status = '#000';
                        } elseif ($est_a == 'Rojo' && $est_b == 'Rojo') {
                            $status_calc = 'No OK';
                            $bg_status = '#FFC7CE'; 
                            $color_status = '#000';
                        } elseif (empty($est_a) && empty($est_b)) {
                            $status_calc = '';
                            $bg_status = 'transparent';
                            $color_status = '#000';
                        } else {
                            $status_calc = 'Rev';
                            $bg_status = '#FFEB9C'; 
                            $color_status = '#000';
                        }
                        
                        $equipo_a_corto = mb_strlen($reg['equipo_a']) > 15 ? mb_substr($reg['equipo_a'], 0, 13).'...' : $reg['equipo_a'];
                        $equipo_b_corto = mb_strlen($reg['equipo_b']) > 15 ? mb_substr($reg['equipo_b'], 0, 13).'...' : $reg['equipo_b'];
                    ?>
                        <tr class="fila-registro" data-id="<?= $reg['historial_id'] ?>">
                            <td>
                                <div class="equip-wrap">
                                    <strong><?= htmlspecialchars($reg['nombre_grupo']) ?></strong>
                                    <span class="area-inline"><?= htmlspecialchars($reg['nombre_area']) ?></span>
                                    
                                    <!-- Aquí se usa 'responsable' correctamente -->
                                    <?php if(!empty($reg['fecha_registro'])): ?>
                                        <span class="time-badge">
                                            ⏱️ <?= date('H:i', strtotime($reg['fecha_registro'])) ?> por Op. <?= htmlspecialchars($reg['responsable'] ?? '') ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td title="<?= htmlspecialchars($reg['equipo_a']) ?>"><?= htmlspecialchars($equipo_a_corto) ?></td>
                            <td title="<?= htmlspecialchars($reg['equipo_b']) ?>"><?= htmlspecialchars($equipo_b_corto) ?></td>
                            
                            <td style="background-color: <?= $bg_a ?>; color: <?= $color_a ?>; font-weight: bold;">
                                <?= htmlspecialchars($est_a) ?>
                            </td>
                            <td style="background-color: <?= $bg_b ?>; color: <?= $color_b ?>; font-weight: bold;">
                                <?= htmlspecialchars($est_b) ?>
                            </td>
                            <td style="background-color: <?= $bg_status ?>; color: <?= $color_status ?>; font-weight: bold;">
                                <?= $status_calc ?>
                            </td>
                            
                            <td style="text-align: left; font-size: 6px; padding: 2px;">
                                <?php if(!empty($reg['comentarios_a'])): ?>
                                    <strong style="color:#19355C;">A:</strong> <?= htmlspecialchars($reg['comentarios_a']) ?><br>
                                <?php endif; ?>
                                <?php if(!empty($reg['comentarios_b'])): ?>
                                    <strong style="color:#19355C;">B:</strong> <?= htmlspecialchars($reg['comentarios_b']) ?>
                                <?php endif; ?>
                            </td>
                            
                            <td <?= !empty($reg['historial_id']) ? 'contenteditable="true" class="celda-editable"' : '' ?> 
                                data-campo="accion_mantenimiento">
                                <?= htmlspecialchars($reg['accion_mantenimiento'] ?? '') ?>
                            </td>
                            
                            <td <?= !empty($reg['historial_id']) ? 'contenteditable="true" class="celda-editable"' : '' ?> 
                                data-campo="fecha_compromiso">
                                <?= htmlspecialchars($reg['fecha_compromiso'] ?? '') ?>
                            </td>

                            <td <?= !empty($reg['historial_id']) ? 'contenteditable="true" class="celda-editable"' : '' ?> 
                                data-campo="responsable">
                                <?= htmlspecialchars($reg['responsable'] ?? '') ?>
                            </td>
                            
                            <td <?= !empty($reg['historial_id']) ? 'contenteditable="true" class="celda-editable"' : '' ?> 
                                data-campo="numero_ot">
                                <?= htmlspecialchars(!empty($reg['numero_ot']) && $reg['numero_ot'] !== 'N/A' ? $reg['numero_ot'] : '') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="11" style="padding: 20px; font-size: 12px; color: #666;">No hay registros para la fecha o área seleccionada.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="firmas-container">
            <div class="firma-box">
                <button type="button" class="btn-limpiar ocultar-en-pdf" onclick="padTecnico.clear()">Limpiar</button>
                <canvas id="canvasTecnico"></canvas>
                <p>Gerente de Mantenimiento</p>
            </div>
            <div class="firma-box">
                <button type="button" class="btn-limpiar ocultar-en-pdf" onclick="padSupervisor.clear()">Limpiar</button>
                <canvas id="canvasSupervisor"></canvas>
                <p>Gerente de Producción</p>
            </div>
            <div class="firma-box">
                <button type="button" class="btn-limpiar ocultar-en-pdf" onclick="padEncargado.clear()">Limpiar</button>
                <canvas id="canvasEncargado"></canvas>
                <p>Gerente de calidad</p>
            </div>
        </div>
    </div>

    <script>
        var padTecnico = new SignaturePad(document.getElementById('canvasTecnico'));
        var padSupervisor = new SignaturePad(document.getElementById('canvasSupervisor'));
        var padEncargado = new SignaturePad(document.getElementById('canvasEncargado'));

        function resizeCanvas(canvas) {
            var ratio =  Math.max(window.devicePixelRatio || 1, 1);
            canvas.width = canvas.offsetWidth * ratio;
            canvas.height = canvas.offsetHeight * ratio;
            canvas.getContext("2d").scale(ratio, ratio);
        }
        window.addEventListener("resize", function() { 
            resizeCanvas(document.getElementById('canvasTecnico')); 
            resizeCanvas(document.getElementById('canvasSupervisor')); 
            resizeCanvas(document.getElementById('canvasEncargado')); 
        });
        resizeCanvas(document.getElementById('canvasTecnico')); 
        resizeCanvas(document.getElementById('canvasSupervisor')); 
        resizeCanvas(document.getElementById('canvasEncargado'));

        function guardarReporteCompleto() {
            let datosFormulario = new URLSearchParams();
            let filas = document.querySelectorAll('.fila-registro');
            let totalCambios = 0;

            filas.forEach(fila => {
                let idHistorial = fila.getAttribute('data-id');
                if(!idHistorial) return;

                let celdasEditables = fila.querySelectorAll('.celda-editable');
                celdasEditables.forEach(celda => {
                    let campo = celda.getAttribute('data-campo');
                    let valor = celda.innerText.trim();
                    
                    datosFormulario.append(`registros[${idHistorial}][${campo}]`, valor);
                    totalCambios++;
                });
            });

            if(totalCambios === 0) {
                Swal.fire({ icon: 'info', title: 'Sin cambios', text: 'No hay información editable en este momento.' });
                return;
            }

            Swal.fire({ title: 'Guardando datos...', text: 'Por favor espere', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

            fetch('guardar_edicion.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: datosFormulario.toString()
            })
            .then(response => response.text())
            .then(data => {
                if(data.trim() === 'ok') {
                    Swal.fire({ icon: 'success', title: '¡Reporte Actualizado!', text: 'Todos los cambios se guardaron de manera segura.', timer: 1500, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo guardar la información: ' + data });
                }
            })
            .catch(error => {
                Swal.fire({ icon: 'error', title: 'Falla de conexión', text: 'Ocurrió un error en la solicitud de red.' });
            });
        }
    </script>
</body>
</html>