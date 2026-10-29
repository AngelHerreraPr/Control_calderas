<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");
if (!isset($_SESSION['nomina'])) {
    header("Location: index.php");
    exit();
}

// DEFINIMOS QUIÉNES SON ADMINS
$admins_autorizados = ['3767', '3469', '99973', '3552'];
$es_admin = in_array($_SESSION['nomina'], $admins_autorizados);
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
    </style>
</head>

<body>
    <div class="header">
        <span><i class="fas fa-user-circle me-1"></i> Operador: <b><?php echo htmlspecialchars($_SESSION['nomina']); ?></b></span>
        <a href="../index.php" class="btn-salir"><i class="fas fa-sign-out-alt me-1"></i> CERRAR SESIÓN</a>
    </div>
    
    <div class="container">
        <h2 style="text-align:center; color:#1e293b; margin-bottom: 4px;">Panel de Control - Cuarto de Máquinas</h2>
        <p style="text-align:center; color:#64748b; margin-top: 0; font-size: 14px;">Selecciona el módulo al que deseas ingresar</p>

        <!-- CATEGORÍA 1 -->
        <div class="seccion-titulo">
            <i class="fas fa-sm fa-fire-alt text-danger"></i> Control de Calderas
        </div>
        <div class="grid-menu">
            <a href="caldera_myrggo.php" class="btn-app btn-myrggo">
                <i class="fas fa-industry"></i>
                CALDERA MYRGGO
                <span class="desc">Registro de vapor y parámetros químicos</span>
            </a>
            <a href="caldera_cleaver.php" class="btn-app btn-cleaver">
                <i class="fas fa-industry"></i>
                CALDERA CLEAVER BROOKS
                <span class="desc">Registro de vapor y parámetros químicos</span>
            </a>
        </div>

        <!-- CATEGORÍA 2 -->
        <div class="seccion-titulo">
            <i class="fas fa-sm fa-temperature-high text-warning"></i> Control de Calentadores
        </div>
        <div class="grid-menu">
            <a href="calentador_kewanee.php" class="btn-app btn-calentador-kewanee">
                <i class="fas fa-water"></i>
                Calentador Kewanee L3S-300-GO
                <span class="desc">Control operativo y análisis de agua</span>
            </a>
            <a href="calentador_cleaver.php" class="btn-app btn-calentador-cleaver">
                <i class="fas fa-water"></i>
                Calentador Cleaver CB400-300
                <span class="desc">Control operativo y análisis de agua</span>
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
                <span class="desc">Sábanas, gráficas de gas y calentadores</span>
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