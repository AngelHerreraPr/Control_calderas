<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");
date_default_timezone_set('America/Mexico_City');
include("../db.php");

if (!isset($_SESSION['nomina'])) {
    header("Location: ../index.php");
    exit();
}

// AQUÍ CAMBIA EL NOMBRE PARA QUE SE GUARDE EN LA CLEAVER BROOKS
$nombre_caldera = "Caldera Cleaver Brooks";
$puede_extemporaneo = ((string)$_SESSION['nomina'] === '3732');
$ahora_c = get_fecha_hora_centro();

// Verificar si ya existe registro en el bloque actual de 4 horas
$hora_act_int = (int)$ahora_c->format('H');
$bloque_ini = (int)(floor($hora_act_int / 4) * 4);
$bloque_ini_fmt = str_pad($bloque_ini, 2, "0", STR_PAD_LEFT) . ":00:00";
$bloque_fin_fmt = str_pad($bloque_ini + 3, 2, "0", STR_PAD_LEFT) . ":59:59";
$bloque_label = str_pad($bloque_ini, 2, "0", STR_PAD_LEFT) . ":00 - " . str_pad($bloque_ini + 3, 2, "0", STR_PAD_LEFT) . ":59";
$proximo_bloque = str_pad(($bloque_ini + 4) % 24, 2, "0", STR_PAD_LEFT) . ":00";

$stmt_ya = $db->prepare("SELECT COUNT(*) FROM registros WHERE caldera = ? AND fecha = ? AND hora >= ? AND hora <= ? AND presion IS NOT NULL AND presion != ''");
$stmt_ya->execute([$nombre_caldera, $ahora_c->format('Y-m-d'), $bloque_ini_fmt, $bloque_fin_fmt]);
$bloque_ya_guardado = ($stmt_ya->fetchColumn() > 0);

$config = [];
$query_params = $db->query("SELECT parametro_slug, valor_minimo, valor_maximo FROM configuracion_parametros");
while ($r = $query_params->fetch(PDO::FETCH_ASSOC)) {
    $config[$r['parametro_slug']] = ['min' => $r['valor_minimo'], 'max' => $r['valor_maximo']];
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - <?php echo $nombre_caldera; ?></title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f0f2f5;
            margin: 0;
            padding: 15px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            max-width: 800px;
            margin: auto;
        }

        .header-form {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }

        .grid-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px 25px;
        }

        @media (min-width: 600px) {
            .grid-container {
                grid-template-columns: 1fr 1fr;
            }

            .full-width {
                grid-column: span 2;
            }
        }

        .field {
            display: flex;
            flex-direction: column;
        }

        label {
            font-weight: bold;
            color: #555;
            font-size: 13px;
            margin-bottom: 5px;
        }

        input,
        select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
            transition: 0.3s;
            background: #fff;
        }

        .rango-ok {
            border-color: #27ae60 !important;
            background-color: #d4edda !important;
            color: #155724;
        }

        .rango-error {
            border-color: #e74c3c !important;
            background-color: #f8d7da !important;
            color: #721c24;
        }

        .btn-save {
            width: 100%;
            padding: 18px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: bold;
            margin-top: 10px;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .btn-save:active {
            transform: scale(0.98);
        }

        .btn-back {
            text-decoration: none;
            color: #1a73e8;
            font-weight: bold;
        }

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

        .extemp-toggle input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin: 0;
            cursor: pointer;
        }

        .extemp-fields {
            display: none;
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid #bfdbfe;
        }

        .bloques-rapidos {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
        }

        .btn-bloque {
            background: #ffffff;
            color: #1558b0;
            border: 1px solid #1a73e8;
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-bloque:hover {
            background: #1a73e8;
            color: #ffffff;
        }
    </style>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <script src="../alertas.js?v=<?php echo time(); ?>"></script>
    <?php if ($puede_extemporaneo): ?>
        <script src="extemp_ui.js?v=<?php echo time(); ?>"></script>
    <?php endif; ?>
</head>

<body>

    <div class="card">
        <div class="header-form">
            <a href="menu.php" class="btn-back">Volver</a>
            <span style="color: #888; font-size: 14px;">Operador: <b><?php echo $_SESSION['nomina']; ?></b></span>
        </div>

        <h2 style="margin: 0; color: #333; margin-bottom: 20px;"> <?php echo $nombre_caldera; ?></h2>

        <?php if ($bloque_ya_guardado): ?>
            <div id="alerta_bloqueado" style="background:#fee2e2; border:2px solid #dc2626; color:#991b1b; padding:14px 16px; border-radius:10px; margin-bottom:16px; font-weight:bold; font-size:14px;">
                🔒 Ya se guardó el registro de esta caldera para el bloque actual (<?php echo $bloque_label; ?>).<br>
                <span style="font-weight:normal; font-size:13px;">No se puede volver a guardar en este horario. El próximo registro se habilitará a las <b><?php echo $proximo_bloque; ?></b>.<?php if ($puede_extemporaneo): ?> (Puedes activar el <b>Modo Captura Extemporánea</b> abajo para subir otro horario faltante).<?php endif; ?></span>
            </div>
        <?php endif; ?>

        <button type="button" id="btn_fo" class="btn-fo" onclick="setFueraDeOperacion()" <?php echo $bloque_ya_guardado ? 'disabled style="opacity:0.5; cursor:not-allowed;"' : ''; ?>>MARCAR COMO FUERA DE OPERACIÓN</button>

        <form action="guardar.php" method="POST" id="formRegistro">
            <input type="hidden" name="caldera" value="<?php echo $nombre_caldera; ?>">
            <input type="hidden" name="fuera_operacion" id="fo_flag" value="0">

            <?php if ($puede_extemporaneo): ?>
                <input type="hidden" name="modo_extemporaneo" id="modo_extemporaneo" value="0">
                <div class="extemp-box">
                    <label class="extemp-toggle">
                        <input type="checkbox" id="chk_extemporaneo" onchange="toggleModoExtemporaneo()">
                        <span>Modo Captura Extemporánea (Solo Nómina 3732) — Subir fecha/hora faltante</span>
                    </label>
                    <div id="panel_extemp_campos" class="extemp-fields">
                        <div class="field" style="margin-bottom: 10px;">
                            <label for="input_fecha">Fecha del registro faltante:</label>
                            <input type="date" name="fecha" id="input_fecha" value="<?php echo $ahora_c->format('Y-m-d'); ?>" max="<?php echo $ahora_c->format('Y-m-d'); ?>" disabled onchange="actualizarSeccionesPorHora(); if (typeof cargarBloquesExtemp === 'function') cargarBloquesExtemp();">
                        </div>
                        <div>
                            <label>Estado de bloques del día (clic en un bloque faltante):</label>
                            <div id="estado_bloques_extemp" class="estado-bloques-lbl"></div>
                            <div id="contenedor_bloques_extemp" class="bloques-rapidos"></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid-container">

                <div class="field">
                    <label>Hora del registro</label>
                    <input type="time" name="hora" id="input_hora" value="<?php echo $ahora_c->format('H:i'); ?>" readonly style="background-color: #e9ecef; color: #666; pointer-events: none;" onchange="actualizarSeccionesPorHora(); if (typeof actualizarResumenExtemp === 'function') actualizarResumenExtemp();" oninput="actualizarSeccionesPorHora(); if (typeof actualizarResumenExtemp === 'function') actualizarResumenExtemp();">
                </div>

                <div class="field">
                    <label>Presión Vapor (<?php echo $config['presion']['min']; ?> - <?php echo $config['presion']['max']; ?> bar):</label>
                    <input type="number" step="any" name="presion" placeholder="<?php echo $config['presion']['min']; ?>-<?php echo $config['presion']['max']; ?>" oninput="validar(this, <?php echo $config['presion']['min']; ?>, <?php echo $config['presion']['max']; ?>)" required>
                </div>

                <div class="field">
                    <label>Nivel agua Caldera (<?php echo $config['nivel_caldera']['min']; ?> - <?php echo $config['nivel_caldera']['max']; ?>%):</label>
                    <input type="number" step="any" name="nivel_caldera" placeholder="<?php echo $config['nivel_caldera']['min']; ?>-<?php echo $config['nivel_caldera']['max']; ?>" oninput="validar(this, <?php echo $config['nivel_caldera']['min']; ?>, <?php echo $config['nivel_caldera']['max']; ?>)" required>
                </div>

                <div class="field">
                    <label>Nivel Tqe condensados (<?php echo $config['nivel_condensados']['min']; ?> - <?php echo $config['nivel_condensados']['max']; ?>%):</label>
                    <input type="number" step="any" name="nivel_condensados" placeholder="<?php echo $config['nivel_condensados']['min']; ?>-<?php echo $config['nivel_condensados']['max']; ?>" oninput="validar(this, <?php echo $config['nivel_condensados']['min']; ?>, <?php echo $config['nivel_condensados']['max']; ?>)" required>
                </div>

                <div class="field">
                    <label>Temp Agua alimentación (<?php echo $config['temp_agua']['min']; ?> - <?php echo $config['temp_agua']['max']; ?> °C):</label>
                    <input type="number" step="any" name="temp_agua" placeholder="<?php echo $config['temp_agua']['min']; ?>-<?php echo $config['temp_agua']['max']; ?>" oninput="validar(this, <?php echo $config['temp_agua']['min']; ?>, <?php echo $config['temp_agua']['max']; ?>)" required>
                </div>

                <div class="field">
                    <label>SDD (<?php echo $config['sdd']['min']; ?> - <?php echo $config['sdd']['max']; ?> ppm):</label>
                    <input type="number" step="any" name="sdd" placeholder="<?php echo $config['sdd']['min']; ?>-<?php echo $config['sdd']['max']; ?>" oninput="validar(this, <?php echo $config['sdd']['min']; ?>, <?php echo $config['sdd']['max']; ?>)" required>
                </div>

                <div class="field">
                    <label>pH (<?php echo $config['ph']['min']; ?> - <?php echo $config['ph']['max']; ?>):</label>
                    <input type="number" step="any" name="ph" placeholder="<?php echo $config['ph']['min']; ?>-<?php echo $config['ph']['max']; ?>" oninput="validar(this, <?php echo $config['ph']['min']; ?>, <?php echo $config['ph']['max']; ?>)" required>
                </div>

                <div class="field">
                    <label>Dureza (<?php echo $config['dureza']['max']; ?> ppm):</label>
                    <input type="number" step="any" name="dureza" placeholder="<?php echo $config['dureza']['max']; ?>" oninput="validar(this, <?php echo $config['dureza']['max']; ?>, <?php echo $config['dureza']['max']; ?>, 'igual')" required>
                </div>

                <div class="field">
                    <label>Conductividad (< <?php echo $config['conductividad']['max']; ?> µS/cm):</label>
                    <input type="number" step="any" name="conductividad" placeholder="<<?php echo $config['conductividad']['max']; ?>" oninput="validar(this, 0, <?php echo $config['conductividad']['max']; ?>, 'menor')" required>
                </div>

                <div class="field">
                    <label>Oxígeno disuelto (< <?php echo $config['oxigeno']['max']; ?> ppm):</label>
                    <input type="number" step="any" name="oxigeno" placeholder="<<?php echo $config['oxigeno']['max']; ?>" oninput="validar(this, 0, <?php echo $config['oxigeno']['max']; ?>, 'menor')" required>
                </div>

                <?php
                // OBTENEMOS LA HORA DE LEÓN SÓLO PARA MOSTRAR/OCULTAR (Sin afectar al servidor en Mazatlán)
                $fecha_leon = get_fecha_hora_centro();
                $hora_actual = (int)$fecha_leon->format('H');
                $fecha_hoy = $fecha_leon->format('Y-m-d');
                ?>

                <?php
                // ==========================================
                // 2. LÓGICA DE VERIFICACIONES (Bloques 00:00-03:59 y 12:00-15:59)
                // ==========================================
                $es_hora_verificacion = ($hora_actual >= 0 && $hora_actual <= 3) || ($hora_actual >= 12 && $hora_actual <= 15);
                // Renderizamos siempre el contenedor y controlamos display + required en PHP y JS
                ?>
                <div id="seccion_verificacion" class="full-width" style="background-color: #fff3cd; border: 2px solid #ffc107; padding: 15px; border-radius: 8px; margin-top: 15px; display: <?php echo $es_hora_verificacion ? 'block' : 'none'; ?>;">
                    <h3 style="margin-top: 0; color: #d35400; font-size: 16px; text-align: center;">⚠️ VERIFICACIÓN DE MITAD DE TURNO (Obligatorio)</h3>

                    <div style="display: grid; grid-template-columns: 1fr; gap: 15px;">
                        <div class="field">
                            <label>Verificar Flama / Combustión Visual:</label>
                            <select name="verif_flama" id="v_flama" style="border-color: #ffc107;">
                                <option value="">-- SELECCIONAR --</option>
                                <option value="OK">OK - Normal</option>
                                <option value="Falla">Falla / Anormal</option>
                            </select>
                        </div>

                        <div class="field">
                            <label>Revisar Fugas de Gas / Vapor:</label>
                            <select name="verif_fugas" id="v_fugas" style="border-color: #ffc107;">
                                <option value="">-- SELECCIONAR --</option>
                                <option value="Sin Fugas">Sin fugas</option>
                                <option value="Con Fugas">Se detectó fuga</option>
                            </select>
                        </div>

                        <div class="field">
                            <label>Verificar Alarmas Activas:</label>
                            <select name="verif_alarmas" id="v_alarmas" style="border-color: #ffc107;">
                                <option value="">-- SELECCIONAR --</option>
                                <option value="Ninguna">Ninguna</option>
                                <option value="Activas">Alarmas encendidas</option>
                            </select>
                        </div>
                    </div>
                </div>

                <?php
                // Purgas obligatorias en todos los bloques de 4 horas (toda la ventana)
                $es_hora_purga = true;
                // Renderizamos siempre el contenedor de purga y controlamos display + required en PHP y JS
                ?>
                <div id="seccion_purga" class="full-width" style="background-color: #e0f2fe; border: 2px solid #0284c7; padding: 15px; border-radius: 8px; margin-top: 15px; display: <?php echo $es_hora_purga ? 'block' : 'none'; ?>;">
                    <h3 style="margin-top: 0; color: #0369a1; font-size: 16px; text-align: center;">💧 CONTROL DE PURGAS</h3>

                    <div style="display: grid; grid-template-columns: 1fr; gap: 15px;">
                        <div class="field">
                            <label>¿Se realizó la purga de caldera?:</label>
                            <select name="purga_realizada" id="p_realizada" style="border-color: #0284c7;" <?php echo $es_hora_purga ? 'required' : ''; ?>>
                                <option value="">-- SELECCIONAR --</option>
                                <option value="SI">Sí</option>
                                <option value="NO">No</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="full-width">
                    <?php if ($puede_extemporaneo): ?>
                        <div id="resumen_extemp" class="resumen-extemp"></div>
                    <?php endif; ?>
                    <button type="submit" id="btn_guardar" class="btn-save" <?php echo $bloque_ya_guardado ? 'disabled style="opacity:0.5; cursor:not-allowed;"' : ''; ?>><?php echo $bloque_ya_guardado ? 'REGISTRO YA GUARDADO EN ESTE BLOQUE' : 'GUARDAR REGISTRO'; ?></button>
                </div>
            </div>
        </form>
    </div>

    <script>
        const FECHA_CAMBIO_4H = '2026-11-30';
        const BLOQUE_YA_GUARDADO = <?php echo $bloque_ya_guardado ? 'true' : 'false'; ?>;
        window.EXTEMP_CFG = { tipo: 'caldera', equipo: <?php echo json_encode($nombre_caldera); ?> };

        function aplicarBloqueoFormulario() {
            const bloquear = BLOQUE_YA_GUARDADO && !esModoExtemporaneoActivo();
            const btnGuardar = document.getElementById('btn_guardar');
            const btnFo = document.getElementById('btn_fo');
            const alerta = document.getElementById('alerta_bloqueado');
            if (alerta) alerta.style.display = bloquear ? 'block' : 'none';
            if (btnGuardar) {
                btnGuardar.disabled = bloquear;
                btnGuardar.style.opacity = bloquear ? '0.5' : '1';
                btnGuardar.style.cursor = bloquear ? 'not-allowed' : 'pointer';
                btnGuardar.textContent = bloquear ? 'REGISTRO YA GUARDADO EN ESTE BLOQUE' : 'GUARDAR REGISTRO';
            }
            if (btnFo) {
                btnFo.disabled = bloquear;
                btnFo.style.opacity = bloquear ? '0.5' : '1';
                btnFo.style.cursor = bloquear ? 'not-allowed' : 'pointer';
            }
            document.querySelectorAll('#formRegistro .grid-container input:not(#input_hora), #formRegistro .grid-container select').forEach(el => {
                if (bloquear) {
                    el.disabled = true;
                } else if (el.id !== 'v_flama' && el.id !== 'v_fugas' && el.id !== 'v_alarmas' && el.id !== 'p_realizada') {
                    el.disabled = false;
                }
            });
        }

        function obtenerHoraCentro() {
            const ahora = new Date();
            const opciones = { timeZone: 'America/Mexico_City', hour12: false, hour: '2-digit', minute: '2-digit' };
            const partes = new Intl.DateTimeFormat('es-MX', opciones).formatToParts(ahora);
            let h = '00', m = '00';
            partes.forEach(p => {
                if (p.type === 'hour') h = p.value;
                if (p.type === 'minute') m = p.value;
            });
            return {
                h: parseInt(h, 10),
                horaCorta: `${h}:${m}`
            };
        }

        function esModoExtemporaneoActivo() {
            const chk = document.getElementById('chk_extemporaneo');
            return !!(chk && chk.checked);
        }

        function toggleModoExtemporaneo() {
            const activo = esModoExtemporaneoActivo();
            const panel = document.getElementById('panel_extemp_campos');
            const inpFecha = document.getElementById('input_fecha');
            const inpHora = document.getElementById('input_hora');
            const flagModo = document.getElementById('modo_extemporaneo');

            if (flagModo) flagModo.value = activo ? '1' : '0';
            if (panel) panel.style.display = activo ? 'block' : 'none';
            if (inpFecha) {
                inpFecha.disabled = !activo;
                inpFecha.required = activo;
            }
            if (inpHora) {
                if (activo) {
                    inpHora.removeAttribute('readonly');
                    inpHora.style.backgroundColor = '#ffffff';
                    inpHora.style.color = '#111111';
                    inpHora.style.pointerEvents = 'auto';
                } else {
                    inpHora.setAttribute('readonly', 'readonly');
                    inpHora.style.backgroundColor = '#e9ecef';
                    inpHora.style.color = '#666';
                    inpHora.style.pointerEvents = 'none';
                }
            }
            actualizarSeccionesPorHora();
            aplicarBloqueoFormulario();
            if (typeof cargarBloquesExtemp === 'function') cargarBloquesExtemp();
        }

        function fijarHoraExtemp(horaStr) {
            const inpHora = document.getElementById('input_hora');
            if (inpHora) {
                inpHora.value = horaStr;
                actualizarSeccionesPorHora();
            }
        }

        function obtenerEstadoHorario() {
            const tCentro = obtenerHoraCentro();
            const inpHora = document.getElementById('input_hora') || document.querySelector('input[name="hora"]');
            const inpFecha = document.getElementById('input_fecha');
            const modoExtemp = esModoExtemporaneoActivo();

            let hora_actual = tCentro.h;
            let fecha_ref = FECHA_CAMBIO_4H;

            if (modoExtemp) {
                if (inpHora && inpHora.value) {
                    const partesHora = inpHora.value.split(':');
                    if (partesHora.length >= 1 && !isNaN(parseInt(partesHora[0], 10))) {
                        hora_actual = parseInt(partesHora[0], 10);
                    }
                }
                if (inpFecha && inpFecha.value) {
                    fecha_ref = inpFecha.value;
                }
            } else {
                if (inpHora) inpHora.value = tCentro.horaCorta;
            }

            const esEsquema4h = (fecha_ref >= FECHA_CAMBIO_4H);
            const es_ventana_verificacion = esEsquema4h
                ? ((hora_actual >= 0 && hora_actual <= 3) || (hora_actual >= 12 && hora_actual <= 15))
                : (hora_actual === 2 || hora_actual === 3 || hora_actual === 14 || hora_actual === 15);
            const es_ventana_purga = esEsquema4h
                ? true
                : [0, 4, 8, 12, 16, 20].includes(hora_actual);

            return { hora_actual, es_ventana_verificacion, es_ventana_purga };
        }

        function actualizarSeccionesPorHora() {
            const { es_ventana_verificacion, es_ventana_purga } = obtenerEstadoHorario();

            const secVerif = document.getElementById('seccion_verificacion');
            const f1 = document.getElementById('v_flama');
            const f2 = document.getElementById('v_fugas');
            const f3 = document.getElementById('v_alarmas');
            if (secVerif) secVerif.style.display = es_ventana_verificacion ? 'block' : 'none';
            [f1, f2, f3].forEach(el => {
                if (el) {
                    el.required = es_ventana_verificacion;
                    el.disabled = !es_ventana_verificacion;
                    if (!es_ventana_verificacion) el.value = '';
                }
            });

            const secPurga = document.getElementById('seccion_purga');
            const p = document.getElementById('p_realizada');
            if (secPurga) secPurga.style.display = es_ventana_purga ? 'block' : 'none';
            if (p) {
                p.required = es_ventana_purga;
                p.disabled = !es_ventana_purga;
                if (!es_ventana_purga) p.value = '';
            }
        }

        window.addEventListener('DOMContentLoaded', function() {
            actualizarSeccionesPorHora();
            aplicarBloqueoFormulario();
            setInterval(actualizarSeccionesPorHora, 10000);
        });

        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.reload();
            } else {
                actualizarSeccionesPorHora();
            }
        });

        document.getElementById('formRegistro').addEventListener('submit', function(e) {
            if (BLOQUE_YA_GUARDADO && !esModoExtemporaneoActivo()) {
                e.preventDefault();
                alert('Ya se guardó el registro de esta caldera en el bloque actual.');
                return false;
            }
            if (document.getElementById('fo_flag').value !== '1') {
                actualizarSeccionesPorHora();
                const { es_ventana_purga } = obtenerEstadoHorario();
                if (es_ventana_purga) {
                    let p = document.getElementById('p_realizada');
                    if (!p || !p.value) {
                        e.preventDefault();
                        alert('Es obligatorio indicar si se realizó la purga de caldera (Sí / No).');
                        if (p) p.focus();
                        return false;
                    }
                }
            }
            const btnGuardar = document.getElementById('btn_guardar');
            if (btnGuardar) {
                btnGuardar.disabled = true;
                btnGuardar.textContent = 'GUARDANDO...';
            }
        });

        function setFueraDeOperacion() {
            if (confirm("¿Estás seguro de registrar la caldera como FUERA DE OPERACIÓN?")) {
                document.getElementById('fo_flag').value = '1';
                let requeridos = document.querySelectorAll('select[required], input[required]');
                requeridos.forEach(s => s.removeAttribute('required'));
                document.getElementById('formRegistro').submit();
            }
        }

        function validar(input, min, max, tipo = 'rango') {
            let valor = parseFloat(input.value);
            if (isNaN(valor)) {
                input.classList.remove('rango-ok', 'rango-error');
                return;
            }
            let esValido = false;
            if (tipo === 'rango') esValido = (valor >= min && valor <= max);
            else if (tipo === 'igual') esValido = (valor === min);
            else if (tipo === 'menor') esValido = (valor <= max);

            if (esValido) {
                input.classList.add('rango-ok');
                input.classList.remove('rango-error');
            } else {
                input.classList.add('rango-error');
                input.classList.remove('rango-ok');
            }
        }
    </script>
</body>

</html>
