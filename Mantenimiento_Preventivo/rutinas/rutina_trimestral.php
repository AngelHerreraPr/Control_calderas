<?php
session_start();
if (!isset($_SESSION['nomina'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menú Principal</title>
    <style>
        body { 
            font-family: sans-serif; 
            margin: 0; 
            background: #f4f7f6; 
        }

        .header { 
            background: #333; 
            color: white; 
            padding: 15px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            
        }
        
        .btn-salir { 
            background: #ff4d4d; 
            color: white; 
            padding: 10px 18px; 
            border-radius: 8px; 
            text-decoration: none; 
            font-weight: bold; 
            font-size: 14px; 
        }

        .container { 
            padding: 20px; 
            display: flex; 
            flex-direction: column; 
            gap: 15px; 
            max-width: 500px; 
            margin: auto; 
        }

        .titulo {
            text-align: center;
        }

        .btn-app { 
            display: flex; 
            align-items: center; 
            justify-content: center;
            background: white; 
            color: #333; 
            padding: 60px; 
            text-decoration: none; 
            border-radius: 15px; 
            font-weight: bold; 
            font-size: 20px; 
            border: 2px solid #ddd; 
            border-left-color: #3bff34; 
            border-left-width: 10px;
            transition: 0.2s;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        </style>
        <div class="header">
    <div>
        <a href="../menu.php" style="color: white; text-decoration: none; margin-right: 15px; font-size: 14px;">regreso</a>
        <span>Operador: <b><?php echo htmlspecialchars($_SESSION['nomina']); ?></b></span>
    </div>
    <a href="../index.php" class="btn-salir">CERRAR SESIÓN</a>
</div>
</head>
<body>


    <div class="container">
        <h2 style="text-align:center; color:#555; margin-top:30px;">Selecciona la caldera</h2>
        
        <a href="formulario.php?f=Trimestral&caldera=CALDERA MYRGGO" class="btn-app">
            <span></span> CALDERA MYRGGO
        </a>

        <a href="formulario.php?f=Trimestral&caldera=CALDERA CLEAVER BROOKS" class="btn-app">
            <span></span> CALDERA CLEAVER BROOKS
        </a>
    </div>
        
    </div>
</body>
</html>