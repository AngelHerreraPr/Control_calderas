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
    include("../db.php"); // Asegúrate de que la ruta a tu archivo db.php es correcta
    
    // Buscar si la nómina existe en la tabla de personal
    $user = $db->query("SELECT nombre FROM personal WHERE nomina = '$nomina'")->fetchColumn();
    
    // Si la nómina sí existe en la base de datos, lo deja pasar
    if ($user) {
        $_SESSION['nomina'] = $nomina;
        $_SESSION['nombre_usuario'] = $user; // Guardamos el nombre real
        header("Location: menu.php");
        exit();
    } else {
        // Si no existe, le sale esta alerta y NO entra
        echo "<script>alert('Número de empleado no autorizado o incorrecto');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Calderas</title>
    <style>
        body { font-family: sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-card { background: white; padding: 40px 20px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 90%; max-width: 350px; text-align: center; border: 1px solid #ddd; }
        input { width: 100%; padding: 15px; margin-bottom: 20px; border: 1px solid #ccc; border-radius: 8px; font-size: 18px; box-sizing: border-box; text-align: center;}
        
        button { width: 100%; padding: 15px; background: #1a73e8; color: white; border: none; border-radius: 8px; font-size: 18px; font-weight: bold; cursor: pointer; transition: 0.2s;}
        button:hover { background: #1557b0; }
        
        /* ESTILOS PARA EL BOTÓN DE REGRESAR */
        .btn-regresar { display: block; text-decoration: none; color: #666; font-size: 14px; margin-top: 15px; font-weight: bold; transition: 0.2s; }
        .btn-regresar:hover { color: #1a73e8; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2 style="color:#1a73e8; margin-bottom:25px;">CENTRO DE CALDERAS</h2>
        <form method="POST">
            <input type="number" name="nomina" placeholder="No. Empleado" required autofocus autocomplete="off">
            <button type="submit" name="login">ENTRAR</button>

            <a href="../index.php" class="btn-regresar">Volver al Portal Principal</a>
        </form>
    </div>
</body>
</html>
