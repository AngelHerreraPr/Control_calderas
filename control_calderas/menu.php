<?php 
session_start(); 
if (!isset($_SESSION['nomina'])) {     
    header("Location: index.php");     
    exit(); 
}

// DEFINIMOS QUIÉNES SON ADMINS (puedes agregar más nóminas separadas por coma)
$admins_autorizados = ['3767','3469','99973','3552'];
$es_admin = in_array($_SESSION['nomina'], $admins_autorizados);
?>

<!DOCTYPE html> 
<html lang="es"> 
<head>     
    <meta charset="UTF-8">     
    <meta name="viewport" content="width=device-width, initial-scale=1.0">     
    <title>Menú Principal</title>     
    <link rel="stylesheet" href="menu.css"> 
    <style>
        .btn-admin {
            border-color: #e67e22 !important; /* Color naranja distintivo */
            color: #d35400 !important;
            background-color: #fff5e6 !important;
            margin-top: 20px;
        }
        .btn-admin:hover {
            background-color: #ffe0b2 !important;
        }
    </style>
</head> 
<body>     
    <div class="header">         
        <span>Operador: <b><?php echo $_SESSION['nomina']; ?></b></span>         
        <a href="index.php?logout=1" class="btn-salir">CERRAR SESIÓN</a>     
    </div>     
    <div class="container">         
        <h2 style="text-align:center; color:#555; margin-top:30px;">Selecciona la caldera</h2>                  
        
        <a href="caldera_myrggo.php" class="btn-app">             
            <span></span> CALDERA MYRGGO         
        </a>                  
        
        <a href="caldera_cleaver.php" class="btn-app">             
            <span></span> CALDERA CLEAVER BROOKS         
        </a>                  
        
        <a href="reporte.php" class="btn-app" style="border-color: #34495e; color: #34495e; margin-top: 10px;">             
            <span></span> REPORTE DE CALDERAS         
        </a>

        <!-- MODULO SOLO PARA ADMINS (NÓMINA 3767) -->
        <?php if ($es_admin): ?>
            <a href="admin_panel.php" class="btn-app btn-admin">
                <span></span> PANEL ADMINISTRADOR
            </a>
        <?php endif; ?>
              
    </div> 
</body> 
</html>