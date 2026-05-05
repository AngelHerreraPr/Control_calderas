<?php
session_start();

// LÓGICA DE CIERRE DE SESIÓN
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// LÓGICA DE INICIO DE SESIÓN CON VALIDACIÓN EN MYSQL
if (isset($_POST['login'])) {
    $nomina = trim($_POST['nomina']);
    
    if (!empty($nomina)) {
        try {
            // MAGIA AQUÍ: Ahora apuntamos al archivo maestro de la carpeta principal
            include("../db.php"); 
            
            // Buscar si la nómina existe en la tabla de personal autorizada
            $stmt = $db->prepare("SELECT nombre FROM personal WHERE nomina = ?");
            $stmt->execute([$nomina]);
            $nombre_usuario = $stmt->fetchColumn();
            
            if ($nombre_usuario) {
                // Si existe, se crean las sesiones con los datos reales
                $_SESSION['nomina'] = $nomina;
                $_SESSION['nombre_usuario'] = $nombre_usuario; 
                header("Location: menu.php");
                exit();
            } else {
                // Si no está en la lista de los usuarios, se deniega el acceso
                echo "<script>alert('Número de empleado no autorizado para Mantenimiento');</script>";
            }
        } catch (Exception $e) {
            echo "<script>alert('Error de conexión con la base de datos');</script>";
        }
    } else {
        echo "<script>alert('Por favor ingresa un número de empleado');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mantenimiento Calderas</title>
    <style>
        body { font-family: sans-serif; background: #d3d6d563; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; flex-direction: column; }
        .login-card { background: white; padding: 40px 20px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 90%; max-width: 350px; text-align: center; border: 1px solid #b1b1b1 ; border-left: 5px solid #00796b;}
        input { width: 100%; padding: 15px; margin-bottom: 20px; border: 1px solid #ccc; border-radius: 8px; font-size: 18px; box-sizing: border-box; text-align: center;}
        button { width: 100%; padding: 15px; background: #009688; color: white; border: none; border-radius: 8px; font-size: 18px; font-weight: bold; cursor: pointer; transition: 0.2s; margin-bottom: 10px; }
        button:hover { background: #00796b; }
        .btn-regresar { display: block; text-decoration: none; color: #666; font-size: 14px; margin-top: 15px; font-weight: bold; }
        .btn-regresar:hover { color: #00796b; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2 style="color:#009688; margin-bottom:25px;">MANTENIMIENTO PREVENTIVO</h2>
        <form method="POST">
            <input type="number" name="nomina" placeholder="No. Empleado" required autofocus autocomplete="off">
            <button type="submit" name="login">ACCEDER</button>
        </form>
        
        <a href="../index.php" class="btn-regresar">Volver al Portal Principal</a>
    </div>
</body>
</html>