<?php
// 1. Iniciamos sesión para jalar la nómina del operador
session_start();
date_default_timezone_set('America/Mexico_City');

// 2. Conexión limpia saliendo una carpeta atrás hacia db.php
include '../db.php'; 

// Si no hay sesión iniciada, lo mandamos al login principal
if (!isset($_SESSION['nomina'])) {
    header("Location: ../index.php");
    exit();
}

$puede_extemporaneo = ((string)$_SESSION['nomina'] === '3732');
$ahora_c = get_fecha_hora_centro();
$nombre_equipo = "CALENTADOR CLEAVER BROOKS CB400-300";

// Verificar si ya existe registro en el bloque actual de 4 horas
$hora_act_int = (int)$ahora_c->format('H');
$bloque_ini = (int)(floor($hora_act_int / 4) * 4);
$bloque_ini_fmt = str_pad($bloque_ini, 2, "0", STR_PAD_LEFT) . ":00:00";
$bloque_fin_fmt = str_pad($bloque_ini + 3, 2, "0", STR_PAD_LEFT) . ":59:59";
$bloque_label = str_pad($bloque_ini, 2, "0", STR_PAD_LEFT) . ":00 - " . str_pad($bloque_ini + 3, 2, "0", STR_PAD_LEFT) . ":59";
$proximo_bloque = str_pad(($bloque_ini + 4) % 24, 2, "0", STR_PAD_LEFT) . ":00";

$stmt_ya = $db->prepare("SELECT COUNT(*) FROM registros_diarios_calentadores WHERE equipo = ? AND fecha = ? AND hora >= ? AND hora <= ?");
$stmt_ya->execute([$nombre_equipo, $ahora_c->format('Y-m-d'), $bloque_ini_fmt, $bloque_fin_fmt]);
$bloque_ya_guardado = ($stmt_ya->fetchColumn() > 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro Calentador Cleaver Brooks</title>
    <link rel="stylesheet" href="../estilos_globales.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #eef2f5; padding: 20px; font-family: 'Segoe UI', sans-serif; }
        .contenedor-registro {
            max-width: 800px;
            margin: 40px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .grid-form { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px; }
        .form-group label { font-weight: bold; display: block; margin-bottom: 5px; color: #19355C; }
        .form-group input { width: 100%; padding: 10px; border-radius: 4px; border: 1px solid #ccc; box-sizing: border-box; }
        .btn-guardar { margin-top: 25px; background-color: #28a745; color: white; padding: 12px 20px; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; width: 100%; font-weight: bold; transition: 0.3s; }
        .btn-guardar:hover { background-color: #218838; }
        
        .btn-regresar {
            display: inline-block;
            margin-bottom: 20px;
            background-color: #6c757d;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .btn-regresar:hover { background-color: #5a6268; }
        .input-readonly { background-color: #e9ecef !important; color: #666; cursor: not-allowed; }

        .btn-fo {
            width: 100%;
            padding: 15px;
            background: #f39c12;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-bottom: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: 0.2s;
        }
        .btn-fo:active {
            transform: scale(0.98);
            background: #e67e22;
        }

        .extemp-box {
            background: #eef6ff;
            border: 2px solid #1a73e8;
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 18px;
        }
        .extemp-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            font-weight: bold;
            color: #1558b0;
            font-size: 14px;
            margin: 0;
        }
        .extemp-toggle input[type="checkbox"] { width: 18px; height: 18px; margin: 0; cursor: pointer; }
        .extemp-fields { display: none; margin-top: 12px; padding-top: 12px; border-top: 1px solid #bfdbfe; }
        .bloques-rapidos { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
        .btn-bloque { background: #fff; color: #1558b0; border: 1px solid #1a73e8; border-radius: 6px; padding: 6px 12px; font-size: 13px; font-weight: bold; cursor: pointer; }
        .btn-bloque:hover { background: #1a73e8; color: #fff; }
    </style>
    <?php if ($puede_extemporaneo): ?>
        <script src="extemp_ui.js?v=<?php echo time(); ?>"></script>
    <?php endif; ?>
</head>
<body>

    <div class="contenedor-registro">
        
        <a href="menu.php" class="btn-regresar"><i class="fas fa-arrow-left"></i> Regresar al Menú</a>
        
        <h1><i class="fas fa-water"></i> Calentador Cleaver Brooks CB400-300</h1>
        <p style="color: #666;">Ingresa los parámetros químicos y operativos (registro cada 4 horas).</p>

        <?php if ($bloque_ya_guardado): ?>
            <div id="alerta_bloqueado" style="background:#fee2e2; border:2px solid #dc2626; color:#991b1b; padding:14px 16px; border-radius:10px; margin-bottom:16px; font-weight:bold; font-size:14px;">
                🔒 Ya se guardó el registro de este calentador para el bloque actual (<?php echo $bloque_label; ?>).<br>
                <span style="font-weight:normal; font-size:13px;">No se puede volver a guardar en este horario. El próximo registro se habilitará a las <b><?php echo $proximo_bloque; ?></b>.<?php if ($puede_extemporaneo): ?> (Puedes activar el <b>Modo Captura Extemporánea</b> abajo para subir otro horario faltante).<?php endif; ?></span>
            </div>
        <?php endif; ?>

        <button type="button" id="btn_fo" class="btn-fo" onclick="setFueraDeOperacion()" <?php echo $bloque_ya_guardado ? 'disabled style="opacity:0.5; cursor:not-allowed;"' : ''; ?>>MARCAR COMO FUERA DE OPERACIÓN</button>

        <div class="card-section">
            <form action="guardar_calentadores.php" method="POST" id="formRegistro">
                
                <input type="hidden" name="fuera_operacion" id="fo_flag" value="0">
                <input type="hidden" name="equipo" value="CALENTADOR CLEAVER BROOKS CB400-300">

                <?php if ($puede_extemporaneo): ?>
                    <input type="hidden" name="modo_extemporaneo" id="modo_extemporaneo" value="0">
                    <div class="extemp-box">
                        <label class="extemp-toggle">
                            <input type="checkbox" id="chk_extemporaneo" onchange="toggleModoExtemporaneo()">
                            <span>Modo Captura Extemporánea (Solo Nómina 3732) — Subir fecha/hora faltante</span>
                        </label>
                        <div id="panel_extemp_campos" class="extemp-fields">
                            <div class="form-group" style="margin-bottom: 10px;">
                                <label for="input_fecha">Fecha del registro faltante:</label>
                                <input type="date" name="fecha" id="input_fecha" value="<?php echo $ahora_c->format('Y-m-d'); ?>" max="<?php echo $ahora_c->format('Y-m-d'); ?>" disabled onchange="if (typeof cargarBloquesExtemp === 'function') cargarBloquesExtemp();">
                            </div>
                            <div class="form-group" style="margin-bottom: 10px;">
                                <label for="input_hora">Hora del registro faltante:</label>
                                <input type="time" name="hora" id="input_hora" value="<?php echo $ahora_c->format('H:i'); ?>" disabled onchange="if (typeof actualizarResumenExtemp === 'function') actualizarResumenExtemp();" oninput="if (typeof actualizarResumenExtemp === 'function') actualizarResumenExtemp();">
                            </div>
                            <div>
                                <label style="font-size:13px; color:#1558b0;">Estado de bloques del día (clic en un bloque faltante):</label>
                                <div id="estado_bloques_extemp" class="estado-bloques-lbl"></div>
                                <div id="contenedor_bloques_extemp" class="bloques-rapidos"></div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label>Nómina del Operador:</label>
                    <input type="text" name="nomina" value="<?php echo htmlspecialchars($_SESSION['nomina']); ?>" class="input-readonly" readonly required>
                </div>

                <div class="grid-form">
                    <div class="form-group">
                        <label>Presión de Trabajo (kg/cm²) [Ref: 2]:</label>
                        <input type="number" step="0.01" name="presion_trabajo" required>
                    </div>
                    <div class="form-group">
                        <label>Temperatura del agua (°C) [Ref: 100]:</label>
                        <input type="number" step="0.01" name="temperatura" required>
                    </div>
                    <div class="form-group">
                        <label>pH Agua de Alimentación [Ref: 8.5 - 9.5]:</label>
                        <input type="number" step="0.01" name="ph_alimentacion" required>
                    </div>
                    <div class="form-group">
                        <label>pH Agua de Caldera [Ref: 10.5 - 11.5]:</label>
                        <input type="number" step="0.01" name="ph_caldera" required>
                    </div>
                    <div class="form-group">
                        <label>Sólidos Disueltos (TDS) [Ref: 1000 - 1500]:</label>
                        <input type="number" step="0.01" name="tds" required>
                    </div>
                    <div class="form-group">
                        <label>Dureza Total (ppm) [Ref: 0]:</label>
                        <input type="number" step="0.01" name="dureza" required>
                    </div>
                    <div class="form-group">
                        <label>Sulfitos Residuales (ppm) [Ref: 20 - 40]:</label>
                        <input type="number" step="0.01" name="sulfitos" required>
                    </div>
                    <div class="form-group">
                        <label>Fosfatos Residuales (ppm) [Ref: 30 - 60]:</label>
                        <input type="number" step="0.01" name="fosfatos" required>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Oxígeno Disuelto (ppm) [Ref: < 0.007]:</label>
                        <input type="number" step="0.001" name="oxigeno" required>
                    </div>
                </div>
                
                <?php if ($puede_extemporaneo): ?>
                    <div id="resumen_extemp" class="resumen-extemp"></div>
                <?php endif; ?>
                <button type="submit" id="btn_guardar" class="btn-guardar" <?php echo $bloque_ya_guardado ? 'disabled style="opacity:0.5; cursor:not-allowed;"' : ''; ?>><?php echo $bloque_ya_guardado ? 'Registro ya guardado en este bloque' : 'Guardar Registro Cleaver Brooks'; ?></button>
            </form>
        </div>
    </div>

    <script>
        const BLOQUE_YA_GUARDADO = <?php echo $bloque_ya_guardado ? 'true' : 'false'; ?>;
        window.EXTEMP_CFG = { tipo: 'calentador', equipo: <?php echo json_encode($nombre_equipo); ?> };

        function esModoExtempActivo() {
            const chk = document.getElementById('chk_extemporaneo');
            return !!(chk && chk.checked);
        }

        function aplicarBloqueoFormulario() {
            const bloquear = BLOQUE_YA_GUARDADO && !esModoExtempActivo();
            const btnGuardar = document.getElementById('btn_guardar');
            const btnFo = document.getElementById('btn_fo');
            const alerta = document.getElementById('alerta_bloqueado');
            if (alerta) alerta.style.display = bloquear ? 'block' : 'none';
            if (btnGuardar) {
                btnGuardar.disabled = bloquear;
                btnGuardar.style.opacity = bloquear ? '0.5' : '1';
                btnGuardar.style.cursor = bloquear ? 'not-allowed' : 'pointer';
                btnGuardar.textContent = bloquear ? 'Registro ya guardado en este bloque' : 'Guardar Registro Cleaver Brooks';
            }
            if (btnFo) {
                btnFo.disabled = bloquear;
                btnFo.style.opacity = bloquear ? '0.5' : '1';
                btnFo.style.cursor = bloquear ? 'not-allowed' : 'pointer';
            }
            document.querySelectorAll('#formRegistro .grid-form input').forEach(el => {
                el.disabled = bloquear;
            });
        }

        function toggleModoExtemporaneo() {
            const activo = esModoExtempActivo();
            const panel = document.getElementById('panel_extemp_campos');
            const inpFecha = document.getElementById('input_fecha');
            const inpHora = document.getElementById('input_hora');
            const flagModo = document.getElementById('modo_extemporaneo');
            if (flagModo) flagModo.value = activo ? '1' : '0';
            if (panel) panel.style.display = activo ? 'block' : 'none';
            if (inpFecha) { inpFecha.disabled = !activo; inpFecha.required = activo; }
            if (inpHora) { inpHora.disabled = !activo; inpHora.required = activo; }
            aplicarBloqueoFormulario();
            if (typeof cargarBloquesExtemp === 'function') cargarBloquesExtemp();
        }

        function fijarHoraExtemp(horaStr) {
            const inpHora = document.getElementById('input_hora');
            if (inpHora) inpHora.value = horaStr;
        }

        function setFueraDeOperacion() {
            if (BLOQUE_YA_GUARDADO && !esModoExtempActivo()) return;
            if (confirm("¿Estás seguro de registrar el calentador como FUERA DE OPERACIÓN?")) {
                document.getElementById('fo_flag').value = '1';
                let requeridos = document.querySelectorAll('input[required]:not(#input_fecha):not(#input_hora)');
                requeridos.forEach(s => s.removeAttribute('required'));
                document.getElementById('formRegistro').submit();
            }
        }

        document.addEventListener('DOMContentLoaded', aplicarBloqueoFormulario);
        document.getElementById('formRegistro').addEventListener('submit', function(e) {
            if (BLOQUE_YA_GUARDADO && !esModoExtempActivo()) {
                e.preventDefault();
                alert('Ya se guardó el registro de este calentador en el bloque actual.');
                return false;
            }
            const btnGuardar = document.getElementById('btn_guardar');
            if (btnGuardar) {
                btnGuardar.disabled = true;
                btnGuardar.textContent = 'Guardando...';
            }
        });
    </script>
</body>
</html>
