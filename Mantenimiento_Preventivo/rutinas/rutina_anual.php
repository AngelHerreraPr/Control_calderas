<?php
session_start();

// 1. CONEXIÓN A LA BASE DE DATOS MYSQL
// Como este archivo está en Mantenimiento_Preventivo/rutinas/, damos dos saltos hacia atrás
try {
    include("../../db.php");
} catch (Exception $e) {
    die("Error conectando a la base de datos: " . $e->getMessage());
}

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
        
        .btn-app:hover {
            background: #f9f9f9;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    
    <div class="header">
        <div>
            <a href="../menu.php" style="color: white; text-decoration: none; margin-right: 15px; font-size: 14px;">⬅ Regreso</a>
            
            <span>Operador: <b><?php echo htmlspecialchars($_SESSION['nombre_usuario'] ?? $_SESSION['nomina']); ?></b></span>
        </div>
        <a href="../index.php?logout=1" class="btn-salir">CERRAR SESIÓN</a>
    </div>

    <div class="container">
        <h2 style="text-align:center; color:#555; margin-top:30px;">Selecciona la caldera</h2>
        
        <a href="formulario.php?f=Anual&caldera=CALDERA MYRGGO" class="btn-app">
            CALDERA MYRGGO
        </a>

        <a href="formulario.php?f=Anual&caldera=CALDERA CLEAVER BROOKS" class="btn-app">
            CALDERA CLEAVER BROOKS
        </a>
    </div>
</body>
</html>