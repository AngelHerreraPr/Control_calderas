<?php
session_start();

// LÓGICA DE CIERRE DE SESIÓN
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// SI YA ESTÁ LOGUEADO, MANDAR AL MENÚ
if (isset($_SESSION['nomina'])) {
    header("Location: menu.php");
    exit();
}

// LÓGICA DE INICIO DE SESIÓN CON VALIDACIÓN DE PERSONAL
if (isset($_POST['login'])) {
    $nomina = trim($_POST['nomina']);
    
    if (!empty($nomina)) {
        try {
            include("../db.php"); 
            
            // Buscar si la nómina existe en la tabla de personal
            $stmt = $db->prepare("SELECT nombre FROM personal WHERE nomina = ?");
            $stmt->execute([$nomina]);
            $nombre_usuario = $stmt->fetchColumn();
            
            if ($nombre_usuario) {
                $_SESSION['nomina'] = $nomina;
                $_SESSION['nombre_usuario'] = $nombre_usuario;
                header("Location: menu.php");
                exit();
            } else {
                echo "<script>alert('Número de empleado no autorizado o incorrecto');</script>";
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
    <title>Acceso Duales</title>
    <style>
        body { 
            font-family: sans-serif; 
            background: #f0f2f5; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0; 
        }
        .login-card { 
            background: white; 
            padding: 40px 20px; 
            border-radius: 15px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.1); 
            width: 90%; 
            max-width: 350px; 
            text-align: center; 
            border: 1px solid #ddd; 
        }
        h2 {
            color: #333;
            margin-top: 0;
        }
        input { 
            width: 100%; 
            padding: 15px; 
            margin-bottom: 20px; 
            border: 1px solid #ccc; 
            border-radius: 8px; 
            font-size: 18px; 
            box-sizing: border-box; 
            text-align: center;
        }
        button { 
            width: 100%; 
            padding: 15px; 
            background: #1a73e8; 
            color: white; 
            border: none; 
            border-radius: 8px; 
            font-size: 18px; 
            font-weight: bold; 
            cursor: pointer; 
            transition: 0.2s;
        }
        button:hover { 
            background: #1557b0; 
        }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>Duales</h2>
        <form method="POST">
            <input type="text" name="nomina" placeholder="Número de empleado" required>
            <button type="submit" name="login">INGRESAR</button>
        </form>
    </div>
</body>
</html>