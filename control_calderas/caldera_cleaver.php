<?php
session_start();
date_default_timezone_set('America/Mazatlan');
include("../db.php");

if (!isset($_SESSION['nomina'])) {
    header("Location: index.php");  
    exit();
}

// AQUÍ CAMBIA EL NOMBRE PARA QUE SE GUARDE EN LA CLEAVER BROOKS
$nombre_caldera = "Caldera Cleaver Brooks";

// --- OBTENER LA ÚLTIMA LECTURA DE GAS ---
$query_gas = $db->prepare("SELECT control_gas FROM registros WHERE caldera = ? AND control_gas IS NOT NULL ORDER BY fecha DESC, hora DESC LIMIT 1");
$query_gas->execute([$nombre_caldera]);
$res_gas = $query_gas->fetch(PDO::FETCH_ASSOC);
$ultimo_gas = $res_gas ? $res_gas['control_gas'] : 0;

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
    </style>
</head>

<body>

    <div class="card">
        <div class="header-form">
            <a href="menu.php" class="btn-back">Volver</a>
            <span style="color: #888; font-size: 14px;">Operador: <b><?php echo $_SESSION['nomina']; ?></b></span>
        </div>

        <h2 style="margin: 0; color: #333; margin-bottom: 20px;"> <?php echo $nombre_caldera; ?></h2>

        <button type="button" class="btn-fo" onclick="setFueraDeOperacion()">MARCAR COMO FUERA DE OPERACIÓN</button>

        <form action="guardar.php" method="POST" id="formRegistro">
            <input type="hidden" name="caldera" value="<?php echo $nombre_caldera; ?>">
            <input type="hidden" name="fuera_operacion" id="fo_flag" value="0">

            <div class="grid-container">

                <div class="field">
                    <label>Hora del registro</label>
                    <input type="time" name="hora" value="<?php echo date('H:i'); ?>" readonly style="background-color: #e9ecef; color: #666; pointer-events: none;">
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
                $fecha_leon = new DateTime('now', new DateTimeZone('America/Mexico_City'));
                $hora_actual = (int)$fecha_leon->format('H');
                $fecha_hoy = $fecha_leon->format('Y-m-d');
                
                // ==========================================
                // 1. LÓGICA DE GAS (Sólo 7 AM y 7 PM)
                // ==========================================
                // Ventanas exactas de 2 horas (7:00 a 8:59 y 19:00 a 20:59)
                $es_ventana_gas_manana = ($hora_actual == 7 || $hora_actual == 8);
                $es_ventana_gas_noche  = ($hora_actual == 19 || $hora_actual == 20);
                
                $mostrar_gas = false;
                
                if ($es_ventana_gas_manana) {
                    // Buscar si ya se guardó gas entre 07:00:00 y 08:59:59 de HOY
                    $query_gas_manana = $db->prepare("SELECT COUNT(*) FROM registros WHERE caldera = ? AND control_gas IS NOT NULL AND fecha = ? AND hora >= '07:00:00' AND hora <= '08:59:59'");
                    $query_gas_manana->execute([$nombre_caldera, $fecha_hoy]);
                    
                    // Si el conteo es 0, significa que NO lo han llenado, entonces lo mostramos
                    if ($query_gas_manana->fetchColumn() == 0) {
                        $mostrar_gas = true; 
                    }
                } else if ($es_ventana_gas_noche) {
                    // Buscar si ya se guardó gas entre 19:00:00 y 20:59:59 de HOY
                    $query_gas_noche = $db->prepare("SELECT COUNT(*) FROM registros WHERE caldera = ? AND control_gas IS NOT NULL AND fecha = ? AND hora >= '19:00:00' AND hora <= '20:59:59'");
                    $query_gas_noche->execute([$nombre_caldera, $fecha_hoy]);
                    
                    // Si el conteo es 0, significa que NO lo han llenado, entonces lo mostramos
                    if ($query_gas_noche->fetchColumn() == 0) {
                        $mostrar_gas = true; 
                    }
                }
                ?>
                
                <?php if ($mostrar_gas): ?>
                    <div class="full-width" style="background-color: #c62828; border: 3px solid #900000; padding: 15px; border-radius: 8px; margin-top: 15px;">
                        <h3 style="margin-top: 0; color: white; font-size: 16px; text-align: center;">🚨 REGISTRO CRÍTICO DE GAS - INICIO DE TURNO 🚨</h3>
                        <div class="field">
                            <label style="color: white; font-weight: bold; text-align: center;">Lectura de Medidor de Gas (m³):</label>
                            <div style="text-align: center; font-size: 12px; color: #fff; margin-bottom: 5px;">
                                <i class="fas fa-history"></i> Lectura anterior: <b><?php echo number_format($ultimo_gas, 2); ?> m³</b>
                            </div>
                            <input type="number" step="any" name="control_gas" placeholder="Ingresa la lectura actual" id="control_gas_critical"
                                   style="border: 3px solid #fff; background-color: #ffebee; color: #c62828; font-weight: bold; text-align: center; font-size: 16px;" required>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php
                // ==========================================
                // 2. LÓGICA DE VERIFICACIONES (Sólo 2 AM y 2 PM)
                // ==========================================
                // Verificaciones visibles entre 2:00-3:59 AM y 14:00-15:59 (2PM-3:59PM)
                $es_hora_verificacion = ($hora_actual == 2 || $hora_actual == 3 || $hora_actual == 14 || $hora_actual == 15);
                if ($es_hora_verificacion):
                ?>
                    <div class="full-width" style="background-color: #fff3cd; border: 2px solid #ffc107; padding: 15px; border-radius: 8px; margin-top: 15px;">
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
                <?php endif; ?>

                <div class="full-width">
                    <button type="submit" class="btn-save">GUARDAR REGISTRO</button>
                </div>
            </div>
        </form>
    </div>

    <script>
        window.onload = function() {
            let hora_actual = new Date().getHours();
            // Verificaciones obligatorias entre 2-3:59 AM y 14-15:59 (2PM-3:59PM)
            let es_ventana_verificacion = (hora_actual === 2 || hora_actual === 3 || hora_actual === 14 || hora_actual === 15);
            if (es_ventana_verificacion) {
                let f1 = document.getElementById('v_flama');
                let f2 = document.getElementById('v_fugas');
                let f3 = document.getElementById('v_alarmas');
                if (f1) f1.required = true;
                if (f2) f2.required = true;
                if (f3) f3.required = true;
            }
        };

        function setFueraDeOperacion() {
                let gasImput = document.getElementById('control_gas_critical');
                
                if (gasInput && gasInput.value.trim() === '') {
                alert("OBLIGATORIO: La caldera puede estar apagada, pero debes ingresar la lectura del Medidor de Gas antes de ponerla Fuera de Operación.");
                gasInput.focus(); 
                return; 
            }
            if (confirm("¿Estás seguro de registrar la caldera como FUERA DE OPERACIÓN?")) {
                document.getElementById('fo_flag').value = '1';
                
                // Le quitamos lo obligatorio a todos los campos (presión, agua, etc.) EXCEPTO al gas
                let requeridos = document.querySelectorAll('select[required], input[required]');
                requeridos.forEach(s => {
                    if (s.id !== 'control_gas_critical') {
                        s.removeAttribute('required');
                    }
                });
                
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