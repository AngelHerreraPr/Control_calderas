<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");
date_default_timezone_set('America/Mexico_City');
include("../db.php");
if (!isset($_SESSION['nomina'])) { header("Location: ../index.php"); exit(); }

$ahora_c = get_fecha_hora_centro();
$hora_actual = (int)$ahora_c->format('H');
$fecha_hoy = $ahora_c->format('Y-m-d');

// Evaluar si estamos en ventana permitida (7:00-8:59 o 19:00-20:59)
$es_ventana_valida = ($hora_actual == 7 || $hora_actual == 8 || $hora_actual == 9 || $hora_actual == 19 || $hora_actual == 20 || $hora_actual == 21);
$rango_inicio = ($hora_actual < 12) ? '07:00:00' : '19:00:00';
$rango_fin = ($hora_actual < 12) ? '09:59:59' : '21:59:59';

$stmt = $db->prepare("SELECT COUNT(*) FROM registros WHERE (control_gas IS NOT NULL OR (verif_flama = 'F.O.' AND (presion IS NULL OR presion = ''))) AND fecha = ? AND hora BETWEEN ? AND ?");
$stmt->execute([$fecha_hoy, $rango_inicio, $rango_fin]);
$ya_capturado = ($stmt->fetchColumn() > 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Captura de Gas General e Individual</title>
    <link rel="stylesheet" href="menu.css">
    <style>
        .card { background: white; padding: 30px; border-radius: 15px; max-width: 550px; margin: 40px auto; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .field { margin-bottom: 20px; }
        label { font-weight: bold; color: #555; display: block; margin-bottom: 8px; }
        input[type="number"] { width: 100%; padding: 12px; border: 2px solid #c62828; border-radius: 8px; font-size: 18px; text-align: center; box-sizing: border-box; background: #ffebee; color: #c62828; font-weight: bold;}
        .btn-save { background: #c62828; color: white; padding: 15px; width: 100%; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; margin-top: 10px;}
        .btn-save:hover { background: #b71c1c; }
        .fo-toggle { cursor: pointer; display: flex; align-items: center; font-size: 14px; font-weight: bold; color: #f39c12; background: #fff; border: 2px solid #f39c12; padding: 8px 12px; border-radius: 8px; margin-left: 10px; width: 90px; justify-content: center;}
        .fo-toggle:hover { background: #fdf5e6; }
    </style>
    <script>
        function toggleFO(idInput, chk) {
            let input = document.getElementById(idInput);
            if(chk.checked) {
                input.value = '';
                input.disabled = true;
                input.required = false;
                input.style.backgroundColor = '#e0e0e0';
                input.style.borderColor = '#999';
            } else {
                input.disabled = false;
                input.required = true;
                input.style.backgroundColor = '#ffebee';
                input.style.borderColor = '#c62828';
            }
        }
    </script>
    <script src="../alertas.js"></script>
</head>
<body>
    <div class="card">
        <a href="menu.php" style="text-decoration: none; color: #1a73e8; font-weight: bold;">⬅ Volver al Menú</a>
        <h2 style="color: #c62828; text-align: center;">🔥 LECTURA DE GAS (INICIO DE TURNO)</h2>
        
        <?php if (!$es_ventana_valida): ?>
            <div style="background: #fff3cd; padding: 15px; border-left: 5px solid #ffc107; margin-top: 20px;">
                <b>⚠️ Fuera de horario:</b> El registro de gas solo está habilitado de 7:00 a 9:30 444444444444444(AM y PM).
            </div>
        <?php elseif ($ya_capturado): ?>
            <div style="background: #d4edda; padding: 15px; border-left: 5px solid #28a745; margin-top: 20px; color: #155724;">
                <b>✅ ¡Listo!</b> Ya se registró el gas en este turno. Vuelve en la siguiente jornada.
            </div>
        <?php else: ?>
            <form action="guardar_gas.php" method="POST" style="margin-top: 20px;">
                
                <!-- GAS GENERAL -->
                <div class="field" style="border-bottom: 2px dashed #ddd; padding-bottom: 15px; margin-bottom: 15px;">
                    <label style="color: #b71c1c;">Medidor - GAS GENERAL (Planta) (m³):</label>
                    <div style="display: flex; align-items: center;">
                        <input type="number" step="any" name="gas_general" id="gas_g" required autofocus>
                        <label class="fo-toggle">
                            <input type="checkbox" name="fo_general" value="1" onchange="toggleFO('gas_g', this)" style="margin-right: 8px;"> F.O.
                        </label>
                    </div>
                </div>

                <div class="field">
                    <label>Medidor - CALDERA MYRGGO (m³):</label>
                    <div style="display: flex; align-items: center;">
                        <input type="number" step="any" name="gas_myrggo" id="gas_m" required>
                        <label class="fo-toggle">
                            <input type="checkbox" name="fo_myrggo" value="1" onchange="toggleFO('gas_m', this)" style="margin-right: 8px;"> F.O.
                        </label>
                    </div>
                </div>

                <div class="field">
                    <label>Medidor - CALDERA CLEAVER BROOKS (m³):</label>
                    <div style="display: flex; align-items: center;">
                        <input type="number" step="any" name="gas_cleaver" id="gas_c" required>
                        <label class="fo-toggle">
                            <input type="checkbox" name="fo_cleaver" value="1" onchange="toggleFO('gas_c', this)" style="margin-right: 8px;"> F.O.
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn-save">GUARDAR LECTURAS DE GAS</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>