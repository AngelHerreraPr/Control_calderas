<?php
session_start();
if (!isset($_SESSION['nomina'])) {
    header("Location: index.php");
    exit();
}
include("../db.php");

$id_historial = isset($_GET['id']) ? intval($_GET['id']) : 0;

try {
    // Jalamos toda la información del reporte y del equipo
    $sql = "SELECT h.*, e.area_id, e.nombre_grupo, e.equipo_a, e.equipo_b, a.nombre_area 
            FROM historial_duales h
            INNER JOIN equipos_duales e ON h.equipo_dual_id = e.id
            INNER JOIN areas_duales a ON e.area_id = a.id
            WHERE h.id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id_historial]);
    $reporte = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reporte) {
        die("Reporte no encontrado.");
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Servicio - Duales</title>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
    <style>
        body {
            background-color: #525659; /* Fondo oscuro tipo lector de PDF */
            font-family: 'Segoe UI', Tahoma, sans-serif;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
        }
        /* Diseño de la hoja tamaño carta */
        .hoja-carta {
            background: white;
            width: 21cm;
            min-height: 29.7cm;
            padding: 2cm;
            box-shadow: 0 0 10px rgba(0,0,0,0.5);
            position: relative;
        }
        .header-doc {
            text-align: center;
            border-bottom: 2px solid #19355C;
            padding-bottom: 15px;
            margin-bottom: 30px;
        }
        .header-doc h1 { color: #19355C; margin: 0; font-size: 24px; text-transform: uppercase; }
        .header-doc h3 { color: #666; margin: 5px 0 0 0; font-size: 16px; }
        
        .datos-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 30px;
        }
        .dato-box { background: #f8f9fa; padding: 10px; border-left: 4px solid #19355C; }
        .dato-box strong { display: block; color: #19355C; font-size: 12px; text-transform: uppercase; }
        .dato-box span { font-size: 15px; color: #333; }
        
        .comentarios { background: #f8f9fa; padding: 15px; border-left: 4px solid #17a2b8; margin-bottom: 40px; }
        
        /* Zona de Firmas */
        .firmas-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 50px;
        }
        .firma-box { text-align: center; }
        .firma-box p { border-top: 1px solid #333; margin-top: 5px; padding-top: 5px; font-weight: bold; font-size: 13px; }
        
        /* Los lienzos (canvas) donde van a dibujar */
        canvas {
            border: 1px dashed #ccc;
            border-radius: 5px;
            background-color: #fafafa;
            cursor: crosshair;
            width: 100%;
            height: 120px;
        }
        
        .btn-imprimir {
            display: block;
            width: 100%;
            background: #19355C;
            color: white;
            border: none;
            padding: 15px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            border-radius: 5px;
            margin-top: 40px;
            text-transform: uppercase;
        }

        .btn-limpiar {
            background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 3px; font-size: 11px; cursor: pointer; margin-bottom: 5px;
        }

        /* MAGIA CSS: Qué hacer cuando le den a imprimir */
        @media print {
            body { background: white; padding: 0; }
            .hoja-carta { width: 100%; height: 100%; box-shadow: none; padding: 0; }
            .btn-imprimir, .btn-limpiar { display: none !important; } /* Ocultamos los botones en el papel */
            canvas { border: none !important; background-color: transparent !important; } /* Quitamos el borde del canvas */
        }
    </style>
</head>
<body>

    <div class="hoja-carta" id="documento">
        <div class="header-doc">
            <h1>Progel Mexicana, S.A. de C.V.</h1>
            <h3>Vale de Conformidad y Mantenimiento</h3>
            <p style="text-align: right; font-size: 12px; margin-top: 10px; color: #666;">
                León, Gto. a <?= date('d/m/Y', strtotime($reporte['fecha_registro'])) ?>
            </p>
        </div>

        <div class="datos-grid">
            <div class="dato-box"><strong>Área</strong><span><?= htmlspecialchars($reporte['nombre_area']) ?></span></div>
            <div class="dato-box"><strong>Equipo Dual</strong><span><?= htmlspecialchars($reporte['nombre_grupo']) ?></span></div>
            <div class="dato-box"><strong>Componente Intervenido</strong><span><?= !empty($reporte['componente']) ? 'Equipo ' . htmlspecialchars((string)$reporte['componente']) : htmlspecialchars(($reporte['equipo_a'] ?? 'A') . ' / ' . ($reporte['equipo_b'] ?? 'B')) ?></span></div>
            <div class="dato-box"><strong>Técnico Responsable</strong><span><?= htmlspecialchars((string)($reporte['responsable'] ?? '-')) ?></span></div>
            <div class="dato-box"><strong>Status Reportado</strong><span><?= htmlspecialchars((string)($reporte['status_general'] ?? ($reporte['estatus_ot'] ?? 'Registrado'))) ?></span></div>
            <div class="dato-box"><strong>Acción Realizada</strong><span><?= htmlspecialchars((string)($reporte['accion_mantenimiento'] ?? '-')) ?></span></div>
        </div>

        <div class="comentarios">
            <strong>Comentarios / Observaciones:</strong><br>
            <span><?php
                $com_rep = [];
                if (!empty($reporte['comentarios_a'])) $com_rep[] = 'A: ' . $reporte['comentarios_a'];
                if (!empty($reporte['comentarios_b'])) $com_rep[] = 'B: ' . $reporte['comentarios_b'];
                if (empty($com_rep) && !empty($reporte['comentarios'])) $com_rep[] = $reporte['comentarios'];
                echo nl2br(htmlspecialchars(!empty($com_rep) ? implode("\n", $com_rep) : 'Ninguna observación adicional.'));
            ?></span>
        </div>

        <div class="firmas-container">
            <div class="firma-box">
                <button type="button" class="btn-limpiar" onclick="padTecnico.clear()">Limpiar</button>
                <canvas id="canvasTecnico"></canvas>
                <p>Técnico Responsable</p>
            </div>
            <div class="firma-box">
                <button type="button" class="btn-limpiar" onclick="padSupervisor.clear()">Limpiar</button>
                <canvas id="canvasSupervisor"></canvas>
                <p>Supervisor de Turno</p>
            </div>
            <div class="firma-box">
                <button type="button" class="btn-limpiar" onclick="padEncargado.clear()">Limpiar</button>
                <canvas id="canvasEncargado"></canvas>
                <p>Encargado de Área</p>
            </div>
        </div>

        <button type="button" class="btn-imprimir" onclick="prepararEImprimir()">🖨️ Imprimir / Guardar Documento</button>
    </div>

    <script>
        // Inicializamos los 3 lienzos para que reconozcan el ratón o el dedo
        var padTecnico = new SignaturePad(document.getElementById('canvasTecnico'));
        var padSupervisor = new SignaturePad(document.getElementById('canvasSupervisor'));
        var padEncargado = new SignaturePad(document.getElementById('canvasEncargado'));

        // Truco para que los canvas no se vean borrosos en celulares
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

        function prepararEImprimir() {
            // El botón activa la ventana nativa de imprimir de Windows/Mac/Android
            // Pueden mandarlo a la impresora o seleccionar "Guardar como PDF"
            window.print();
            
            // Opcional: Después de imprimir, podemos regresarlos a la tabla de equipos
            setTimeout(() => {
                if(confirm("¿Deseas volver al menú de equipos?")) {
                    window.location.href = "equipos.php?id_area=<?= $reporte['area_id'] ?>";
                }
            }, 1000);
        }
    </script>
</body>
</html>