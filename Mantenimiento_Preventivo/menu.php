<?php
session_start();
if (!isset($_SESSION['nomina'])) {
    header("Location: ../index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menú Principal - Mantenimiento</title>
    <style>
        body {
            font-family: sans-serif;
            margin: 0;
            background: #f4f7f6;
        }

        .header {
            background: #333;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        /* 1. CAMBIO PRINCIPAL: De Flexbox a Grid para hacer las 2 columnas */
        .container {
            padding: 40px 20px;
            display: grid;
            grid-template-columns: repeat(2, 1fr); /* Crea 2 columnas del mismo tamaño */
            gap: 20px; /* Espacio uniforme entre los botones */
            max-width: 750px; /* Hacemos el contenedor un poco más ancho */
            margin: auto;
        }

        .titulo {
            grid-column: 1 / -1; /* Hace que el título ocupe todo el ancho superior */
            text-align: center;
            color: #444;
            margin-bottom: 10px;
        }

        .btn-app {
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            color: #333;
            padding: 35px 20px;
            text-align: center;
            text-decoration: none;
            border-radius: 12px;
            font-weight: bold;
            font-size: 16px;
            border: 2px solid #ddd;
            border-left-width: 8px; /* Mantenemos tus colores laterales */
            transition: all 0.2s ease-in-out;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }

        /* Efecto al pasar el ratón (flotar) */
        .btn-app:hover {
            background: #fdfdfd;
            border-color: #bbb;
            transform: translateY(-4px); 
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        .btn-app:active {
            transform: scale(0.98);
        }

        /* 2. Clase especial para que el botón de reportes abarque las 2 columnas abajo */
        .btn-reportes {
            grid-column: 1 / -1; 
            padding: 25px;
            background: #eceff1;
            color: #34495e;
            border: 2px solid #34495e;
            border-left-width: 2px; /* A este le quitamos el borde grueso izquierdo */
            margin-top: 10px;
            font-size: 18px;
        }

        .btn-reportes:hover {
            background: #cfd8dc;
            border-color: #2c3e50;
            color: #1a252f;
        }

        .btn-salir {
            background: #ff4d4d;
            color: white;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            transition: 0.2s;
        }
        
        .btn-salir:hover {
            background: #cc0000;
        }
        
        /* 3. Responsivo: Si lo abren en un celular pequeño, se vuelve 1 sola columna */
        @media (max-width: 600px) {
            .container {
                grid-template-columns: 1fr; 
            }
        }
    </style>
    <script src="../alertas.js"></script>
</head>

<body>

    <div class="header">
        <span>Operador: <b><?php echo htmlspecialchars($_SESSION['nomina']); ?></b></span>
        <div style="display:flex; gap:10px; align-items:center;">
            <a href="../index.php" style="background:#19355C; color:white; padding:8px 14px; border-radius:6px; text-decoration:none; font-weight:bold; font-size:13px;">← PORTAL</a>
            <a href="../index.php?logout=1" class="btn-salir">CERRAR SESIÓN</a>
        </div>
    </div>

    <div class="container">
        <h2 class="titulo">Selecciona la frecuencia de Mantenimiento</h2>


        <a href="rutinas/rutina_semanal.php" class="btn-app" style="border-left-color: #F4C542;">
            RUTINA SEMANAL
        </a>

        <a href="rutinas/rutina_mensual.php" class="btn-app" style="border-left-color: #2D6CDF;">
            RUTINA MENSUAL
        </a>

        <a href="rutinas/rutina_trimestral.php" class="btn-app" style="border-left-color: #2FBF71;">
            RUTINA TRIMESTRAL
        </a>
        
        <a href="rutinas/rutina_semestral.php" class="btn-app" style="border-left-color: #9B59B6;">
            RUTINA SEMESTRAL
        </a>

        <a href="rutinas/rutina_anual.php" class="btn-app" style="border-left-color: #E5533D;">
            RUTINA ANUAL
        </a>

        <a href="historial.php" class="btn-app btn-reportes">
            REPORTES
        </a>

        <a href="programa_anual.php" class="btn-app btn-reportes">
            VER CRONOGRAMA ANUAL
        </a>
    </div>

</body>

</html>