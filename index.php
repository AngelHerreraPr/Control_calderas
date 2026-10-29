<?php
session_start();
require_once 'db.php';

// Lógica de logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// =======================================================
// BLOQUE 1: PANTALLA DE LOGIN (Si no ha iniciado sesión)
// =======================================================
if (!isset($_SESSION['nomina'])) {
    $error_login = '';
    if (isset($_POST['login'])) {
        $nomina = trim($_POST['nomina']);
        if (!empty($nomina)) {
            try {
                $stmt = $db->prepare("SELECT nombre FROM personal WHERE nomina = ?");
                $stmt->execute([$nomina]);
                $nombre_usuario = $stmt->fetchColumn();
                
                if ($nombre_usuario) {
                    $_SESSION['nomina'] = $nomina;
                    $_SESSION['nombre_usuario'] = $nombre_usuario;

                    $nominas_solo_lectura = ['353'];
                    if (in_array($_SESSION['nomina'], $nominas_solo_lectura, true)) {
                        header("Location: control_calderas/reporte_lectura.php");
                    } else {
                        header("Location: control_calderas/menu.php");
                    }
                    exit();
                } else {
                    $error_login = 'Número de empleado no autorizado.';
                }
            } catch (Exception $e) {
                $error_login = "Error de conexión con la base de datos.";
            }
        } else {
            $error_login = "Por favor ingresa un número de empleado.";
        }
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Área de Mantenimiento</title>
    <link rel="stylesheet" href="estilos_globales.css">
    <style>
        body { display: flex; justify-content: center; align-items: center; height: 100vh; background: white; margin: 0; font-family: 'Segoe UI', Tahoma, sans-serif;}
        .login-container { width: 100%; max-width: 400px; padding: 20px; }
        .login-card { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3); border-top: 5px solid #19355C; }
        .login-header { text-align: center; margin-bottom: 30px; }
        .login-header h2 { color: #19355C; font-size: 28px; margin: 0 0 10px 0; font-weight: 700; }
        .login-header p { color: #999; font-size: 14px; margin: 0; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #19355C; font-weight: 600; font-size: 14px; }
        .form-group input { width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; font-size: 16px; box-sizing: border-box; }
        .btn-login { width: 100%; padding: 12px; background: #19355C; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 700; cursor: pointer; transition: 0.3s; }
        .btn-login:hover { background: #122a47; transform: translateY(-2px); }
        .alert-error { background: #f8d7da; border: 2px solid #dc3545; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h2>Acceso</h2>
            <p>Área de Mantenimiento - Progel</p>
        </div>
        <div class="login-card">
            <?php if($error_login): ?>
                <div class="alert-error"><?= htmlspecialchars($error_login) ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label for="nomina">Número de Empleado</label>
                    <input type="text" id="nomina" name="nomina" placeholder="Ej: *****" required autocomplete="off" autofocus>
                </div>
                <button type="submit" name="login" class="btn-login">ACCEDER</button>
            </form>
        </div>
    </div>
</body>
</html>
<?php
    exit(); 
}

$nomina_actual = $_SESSION['nomina'];
$nombre_usuario = $_SESSION['nombre_usuario'] ?? $nomina_actual;


$nominas_duales = ['3767', '3469', '99973', '3552','3732']; 
$tiene_permiso_duales = in_array($nomina_actual, $nominas_duales);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Área de Mantenimiento - Progel</title>
    <link rel="stylesheet" href="estilos_globales.css">
    <style>
        body { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; background: #eef2f5; margin: 0; padding: 20px; font-family: 'Segoe UI', Tahoma, sans-serif;}
        .portal-container { width: 100%; max-width: 1200px; }
        .portal-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; background: white; padding: 20px 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border-left: 5px solid #19355C; }
        .portal-title h1 { margin: 0; color: #19355C; font-size: 32px; }
        .portal-title p { margin: 5px 0 0 0; color: #666; font-size: 14px; }
        .portal-user { text-align: right; margin-right: 20px; }
        .portal-user p { margin: 0 0 5px 0; color: #666; font-size: 14px; }
        .portal-user strong { color: #19355C; font-size: 16px; display: block; }
        .btn-logout { background: #dc3545; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; transition: 0.3s; display: inline-block; margin-top: 10px; }
        .btn-logout:hover { background: #c82333; transform: translateY(-2px); }
        .portal-header { text-align: center; color: #19355C; margin-bottom: 40px; }
        
        .container-portal { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px; margin-bottom: 40px; }
        .portal-card { background: white; padding: 40px 30px; border-radius: 10px; text-align: center; text-decoration: none; color: #333; box-shadow: 0 8px 25px rgba(0,0,0,0.15); transition: 0.3s; border-top: 5px solid #19355C; position: relative; overflow: hidden; }
        .portal-card:hover { transform: translateY(-15px) scale(1.02); box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
        .portal-card.dual { border-top-color: #17a2b8; }
        .portal-card.preventivo { border-top-color: #28a745; }
        .portal-icon { font-size: 60px; margin-bottom: 15px; display: inline-block; animation: float 3s ease-in-out infinite; }
        @keyframes float { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-10px); } }
        .portal-card h3 { color: #19355C; font-size: 22px; margin: 15px 0; font-weight: 700; }
        .portal-card p { color: #666; font-size: 14px; line-height: 1.6; margin: 0; }
        
        /* --- ESTILOS PARA LA TARJETA BLOQUEADA --- */
        .portal-card.bloqueada { opacity: 0.6; filter: grayscale(80%); cursor: not-allowed; border-top-color: #999; }
        .portal-card.bloqueada:hover { transform: none; box-shadow: 0 8px 25px rgba(0,0,0,0.15); }
        .portal-card.bloqueada .portal-icon { animation: none; }
        
        @media (max-width: 768px) {
            .portal-top { flex-direction: column; text-align: center; gap: 15px; }
            .portal-user { margin-right: 0; }
            .container-portal { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="portal-container">
        <div class="portal-top">
            <div class="portal-title">
                <h1>Área de Mantenimiento</h1>
                <p>Sistema Integrado de Calderas - Progel</p>
            </div>
            <div class="portal-user">
                <p>Bienvenido:</p>
                <strong><?= htmlspecialchars($nombre_usuario) ?></strong>
                <a href="index.php?logout=1" class="btn-logout">Cerrar Sesión</a>
            </div>
        </div>

        <div class="portal-header">
            <h2>Selecciona un Módulo</h2>
        </div>

        <div class="container-portal">
            <a href="control_calderas/menu.php" class="portal-card">
                <div class="portal-icon">📋</div>
                <h3>Control Diario</h3>
                <p>Registro de parámetros y reportes por turno.</p>
            </a>

            <a href="Mantenimiento_Preventivo/menu.php" class="portal-card preventivo">
                <div class="portal-icon">🛠️</div>
                <h3>Mantenimiento Preventivo</h3>
                <p>Bitácoras semanales, mensuales y semáforo.</p>
            </a>

            <?php if ($tiene_permiso_duales): ?>
                <a href="Duales/index.php" class="portal-card dual">
                    <div class="portal-icon">⚙️</div>
                    <h3>Sistema de Equipos Duales</h3>
                    <p>Gestión y monitoreo de equipos duales.</p>
                </a>
            <?php else: ?>
                <div class="portal-card dual bloqueada" onclick="alert('🔒 ACCESO DENEGADO:\n\nTu número de nómina (<?= $nomina_actual ?>) no cuenta con los permisos necesarios para ingresar al Sistema de Equipos Duales.');">
                    <div class="portal-icon">🔒</div>
                    <h3 style="color: #666;">Sistema de Equipos Duales</h3>
                    <p>Módulo de acceso restringido.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>