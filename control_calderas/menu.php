<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");
if (!isset($_SESSION['nomina'])) {
    header("Location: ../index.php");
    exit();
}

// DEFINIMOS QUIÉNES SON ADMINS
$admins_autorizados = ['3767', '3469', '99973', '3552'];
$es_admin = in_array($_SESSION['nomina'], $admins_autorizados);

// Consultar estatus del bloque actual de 4 horas para calderas y calentadores
include("../db.php");
$ahora_m = get_fecha_hora_centro();
$hoy_m = $ahora_m->format('Y-m-d');
$bloque_ini_m = (int)(floor((int)$ahora_m->format('H') / 4) * 4);
$b_ini_fmt = str_pad($bloque_ini_m, 2, "0", STR_PAD_LEFT) . ":00:00";
$b_fin_fmt = str_pad($bloque_ini_m + 3, 2, "0", STR_PAD_LEFT) . ":59:59";
$b_txt = str_pad($bloque_ini_m, 2, "0", STR_PAD_LEFT) . ":00";

$st_cal = $db->prepare("SELECT DISTINCT caldera FROM registros WHERE fecha = ? AND hora >= ? AND hora <= ? AND presion IS NOT NULL AND presion != ''");
$st_cal->execute([$hoy_m, $b_ini_fmt, $b_fin_fmt]);
$calderas_guardadas = $st_cal->fetchAll(PDO::FETCH_COLUMN);

$st_cnt = $db->prepare("SELECT DISTINCT equipo FROM registros_diarios_calentadores WHERE fecha = ? AND hora >= ? AND hora <= ?");
$st_cnt->execute([$hoy_m, $b_ini_fmt, $b_fin_fmt]);
$calentadores_guardados = $st_cnt->fetchAll(PDO::FETCH_COLUMN);

$myrggo_ok = in_array('Caldera Myrggo', $calderas_guardadas, true);
$cleaver_ok = in_array('Caldera Cleaver Brooks', $calderas_guardadas, true);
$kewanee_ok = in_array('CALENTADOR KEWANEE L3S-300-GO', $calentadores_guardados, true);
$cal_cleaver_ok = in_array('CALENTADOR CLEAVER BROOKS CB400-300', $calentadores_guardados, true);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menú Principal - Calderas</title>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <link rel="stylesheet" href="menu.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="../alertas.js"></script>
    <style>
        .container {
            max-width: 900px !important;
            padding: 30px 20px;
            margin: auto;
        }
        .seccion-titulo {
            font-size: 17px;
            color: #475569;
            margin-top: 30px;
            margin-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 6px;
            text-align: left;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .grid-menu {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }
        .btn-app {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: white;
            color: #1e293b;
            padding: 25px 20px;
            text-decoration: none;
            border-radius: 14px;
            font-weight: bold;
            font-size: 16px;
            border: 2px solid #e2e8f0;
            transition: all 0.25s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.04);
            margin: 0 !important; 
            min-height: 125px;
            text-align: center;
        }
        .btn-app i {
            font-size: 28px;
            margin-bottom: 10px;
        }
        .btn-app span.desc {
            font-size: 12px;
            font-weight: normal;
            color: #64748b;
            margin-top: 4px;
        }
        .btn-app:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.08);
        }
        
        /* Colores Específicos por Botón */
        .btn-myrggo { border-color: #38bdf8; color: #0284c7; }
        .btn-myrggo:hover { background: #f0f9ff; border-color: #0284c7; }
        
        .btn-cleaver { border-color: #4ade80; color: #16a34a; }
        .btn-cleaver:hover { background: #f0fdf4; border-color: #16a34a; }

        .btn-calentador-kewanee { border-color: #fb923c; color: #c2410c; }
        .btn-calentador-kewanee:hover { background: #fff7ed; border-color: #c2410c; }

        .btn-calentador-cleaver { border-color: #c084fc; color: #7e22ce; }
        .btn-calentador-cleaver:hover { background: #faf5ff; border-color: #7e22ce; }

        .btn-gas { border-color: #f87171; color: #dc2626; }
        .btn-gas:hover { background: #fef2f2; border-color: #dc2626; }

        .btn-purga { border-color: #38bdf8; color: #0284c7; }
        .btn-purga:hover { background: #f0f9ff; border-color: #0284c7; }

        .btn-reporte { border-color: #94a3b8; color: #334155; }
        .btn-reporte:hover { background: #f8fafc; border-color: #334155; }

        .btn-admin { border-color: #fdba74; color: #c2410c; background-color: #fffaf0; }
        .btn-admin:hover { background-color: #ffedd5; border-color: #ea580c; }

        /* Aviso oficial cambio a 4 horas */
        .aviso-4h {
            background: linear-gradient(135deg, #eff6ff 0%, #e0f2fe 100%);
            border: 2px solid #0284c7;
            border-left: 6px solid #0369a1;
            border-radius: 12px;
            padding: 16px 20px;
            margin: 18px 0 24px 0;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.12);
            color: #0c4a6e;
        }
        .aviso-4h-titulo {
            font-size: 16px;
            font-weight: 800;
            color: #0369a1;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }
        .aviso-4h-texto {
            margin: 0 0 10px 0;
            font-size: 13.5px;
            line-height: 1.5;
            color: #1e3a5f;
        }
        .aviso-horarios {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 8px;
        }
        .chip-hora {
            background: #0284c7;
            color: #ffffff;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: bold;
            letter-spacing: 0.3px;
        }
        .aviso-nota {
            font-size: 12px;
            color: #475569;
            margin: 0;
        }
        .badge-estado {
            margin-top: 8px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: bold;
        }
        .estado-ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .estado-pend { background: #fef9c3; color: #854d0e; border: 1px solid #fde047; }
    </style>
</head>

<body>
    <div class="header">
        <span><i class="fas fa-user-circle me-1"></i> Operador: <b><?php echo htmlspecialchars($_SESSION['nomina']); ?></b></span>
        <div style="display:flex; gap:10px; align-items:center;">
            <a href="../index.php" style="background:#19355C; color:white; padding:8px 14px; border-radius:6px; text-decoration:none; font-weight:bold; font-size:13px;"><i class="fas fa-th-large me-1"></i> PORTAL</a>
            <a href="../index.php?logout=1" class="btn-salir"><i class="fas fa-sign-out-alt me-1"></i> CERRAR SESIÓN</a>
        </div>
    </div>
    
    <div class="container">
        <h2 style="text-align:center; color:#1e293b; margin-bottom: 4px;">Panel de Control - Cuarto de Máquinas</h2>
        <p style="text-align:center; color:#64748b; margin-top: 0; font-size: 14px;">Selecciona el módulo al que deseas ingresar</p>

        <!-- AVISO OFICIAL DE CAMBIO A CADA 4 HORAS -->
        <div class="aviso-4h">
            <div class="aviso-4h-titulo">
                <i class="fas fa-bullhorn"></i> AVISO IMPORTANTE: Nuevo horario de registro cada 4 horas
            </div>
            <p class="aviso-4h-texto">
                A partir de ahora, el registro operativo de <b>Calderas y Calentadores</b> pasa a ser <b>cada 4 horas</b> en los siguientes bloques horarios:
            </p>
            <div class="aviso-horarios">
                <span class="chip-hora">08:00</span>
                <span class="chip-hora">12:00</span>
                <span class="chip-hora">16:00</span>
                <span class="chip-hora">20:00</span>
                <span class="chip-hora">00:00</span>
                <span class="chip-hora">04:00</span>
            </div>
            <p class="aviso-nota">
                <i class="fas fa-info-circle"></i> Los registros históricos hasta el <b>29/11/2026</b> (Rev. 000) se conservan en su formato anterior (cada 2 horas). Desde el <b>30/11/2026</b> aplica <b>Rev. 001</b> (cada 4 horas). Para subir un horario faltante, solicitar apoyo con <b>Reyna</b>.
            </p>
        </div>

        <!-- CATEGORÍA 1 -->
        <div class="seccion-titulo">
            <i class="fas fa-sm fa-fire-alt text-danger"></i> Control de Calderas (Cada 4 horas)
        </div>
        <div class="grid-menu">
            <a href="caldera_myrggo.php" class="btn-app btn-myrggo">
                <i class="fas fa-industry"></i>
                CALDERA MYRGGO
                <span class="desc">Registro cada 4 horas — vapor y parámetros químicos</span>
                <span class="badge-estado <?php echo $myrggo_ok ? 'estado-ok' : 'estado-pend'; ?>"><?php echo $myrggo_ok ? "✅ Guardado (bloque $b_txt)" : "⏳ Pendiente (bloque $b_txt)"; ?></span>
            </a>
            <a href="caldera_cleaver.php" class="btn-app btn-cleaver">
                <i class="fas fa-industry"></i>
                CALDERA CLEAVER BROOKS
                <span class="desc">Registro cada 4 horas — vapor y parámetros químicos</span>
                <span class="badge-estado <?php echo $cleaver_ok ? 'estado-ok' : 'estado-pend'; ?>"><?php echo $cleaver_ok ? "✅ Guardado (bloque $b_txt)" : "⏳ Pendiente (bloque $b_txt)"; ?></span>
            </a>
        </div>

        <!-- CATEGORÍA 2 -->
        <div class="seccion-titulo">
            <i class="fas fa-sm fa-temperature-high text-warning"></i> Control de Calentadores (Cada 4 horas)
        </div>
        <div class="grid-menu">
            <a href="calentador_kewanee.php" class="btn-app btn-calentador-kewanee">
                <i class="fas fa-water"></i>
                Calentador Kewanee L3S-300-GO
                <span class="desc">Registro cada 4 horas — control operativo y agua</span>
                <span class="badge-estado <?php echo $kewanee_ok ? 'estado-ok' : 'estado-pend'; ?>"><?php echo $kewanee_ok ? "✅ Guardado (bloque $b_txt)" : "⏳ Pendiente (bloque $b_txt)"; ?></span>
            </a>
            <a href="calentador_cleaver.php" class="btn-app btn-calentador-cleaver">
                <i class="fas fa-water"></i>
                Calentador Cleaver CB400-300
                <span class="desc">Registro cada 4 horas — control operativo y agua</span>
                <span class="badge-estado <?php echo $cal_cleaver_ok ? 'estado-ok' : 'estado-pend'; ?>"><?php echo $cal_cleaver_ok ? "✅ Guardado (bloque $b_txt)" : "⏳ Pendiente (bloque $b_txt)"; ?></span>
            </a>
        </div>

        <!-- CATEGORÍA 3 -->
        <div class="seccion-titulo">
            <i class="fas fa-sm fa-gas-pump text-danger"></i> Control de Gas
        </div>
        <div class="grid-menu">
            <a href="captura_gas.php" class="btn-app btn-gas">
                <i class="fas fa-tachometer-alt"></i>
                REGISTRO DE GAS (7:00 - 9:00 AM / PM)
                <span class="desc">Medidor General y Calderas</span>
            </a>
        </div>

        <!-- CATEGORÍA 4 -->
        <div class="seccion-titulo">
            <i class="fas fa-sm fa-chart-line text-primary"></i> Monitoreo y Gestión
        </div>
        <div class="grid-menu">
            <a href="reporte.php" class="btn-app btn-reporte">
                <i class="fas fa-file-invoice"></i>
                BITÁCORA Y REPORTES
                <span class="desc">Sábanas cada 4h, gráficas de gas y calentadores</span>
            </a>
            <?php if ($es_admin): ?>
                <a href="admin_panel.php" class="btn-app btn-admin">
                    <i class="fas fa-user-shield"></i>
                    PANEL ADMINISTRADOR
                    <span class="desc">Gestión de personal y límites de alarma</span>
                </a>
            <?php endif; ?>
        </div>

    </div>

    <?php if (isset($_GET['res']) && $_GET['res'] === 'ok'): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (typeof exito === 'function') {
                    exito('¡Registro guardado exitosamente!');
                }
                window.history.replaceState({}, document.title, window.location.pathname);
            });
        </script>
    <?php endif; ?>
</body>

</html>
