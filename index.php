<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Portal de Control - Progel</title>
    <style>
        body { font-family: sans-serif; background: #f0f2f5; display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .container { display: flex; gap: 20px; }
        .card { 
            background: white; padding: 40px; border-radius: 15px; 
            text-align: center; text-decoration: none; color: #333; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 250px;
            transition: 0.3s; border-top: 10px solid #1a73e8;
        }
        .card:hover { transform: translateY(-10px); }
        .card.mantenimiento { border-top-color: #009688; }
        h2 { margin-top: 10px; }
    </style>
</head>
<body>
    <h1 style="margin-bottom: 40px; color: #444;">Sistemas de Calderas</h1>
    <div class="container">
        <a href="control_calderas/index.php" class="card">
            <div style="font-size: 40px;">📋</div>
            <h2>Control Diario</h2>
            <p>Registro de parámetros y reportes por turno.</p>
        </a>

        <a href="Mantenimiento_Preventivo/index.php" class="card mantenimiento">
            <div style="font-size: 40px;">🛠️</div>
            <h2>Mantenimiento Preventivo</h2>
            <p>Bitácoras semanales, mensuales y semáforo.</p>
        </a>
    </div>
</body>
</html>