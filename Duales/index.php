<?php
session_start();
include("../db.php");

// LÓGICA DE LOGIN
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

$error_login = "";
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
                header("Location: index.php");
                exit();
            } else {
                $error_login = "❌ Número de empleado no autorizado o incorrecto.";
            }
        } catch (Exception $e) {
            $error_login = "Error de conexión con la base de datos.";
        }
    }
}

// PANTALLA DE LOGIN
if (!isset($_SESSION['nomina'])) {
?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Sistema de Equipos Duales - Login</title>
        <link rel="stylesheet" href="../estilos_globales.css">
        <style>
            body {
                background: white;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                padding: 20px;
            }

            .login-container {
                width: 100%;
                max-width: 450px;
            }

            .login-header {
                text-align: center;
                color: var(--color-primary);
                margin-bottom: 30px;
            }

            .login-header h1 {
                font-size: 32px;
                font-weight: 700;
                margin: 0;
                text-shadow: none;
            }

            .login-header p {
                font-size: 14px;
                opacity: 0.95;
                margin-top: 8px;
            }

            .login-card {
                background: white;
                padding: 40px;
                border-radius: var(--radius);
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
                border-top: 5px solid var(--color-secondary);
            }

            .form-group {
                margin-bottom: 25px;
            }

            .form-group label {
                display: block;
                margin-bottom: 8px;
                color: var(--color-primary);
                font-weight: 600;
                font-size: 14px;
            }

            .form-group input {
                width: 100%;
                padding: 12px;
                border: 2px solid var(--color-border);
                border-radius: var(--radius);
                font-size: 16px;
                transition: border-color var(--transition);
            }

            .form-group input:focus {
                outline: none;
                border-color: var(--color-secondary);
                box-shadow: 0 0 0 3px rgba(23, 162, 184, 0.1);
            }

            .btn-login {
                width: 100%;
                padding: 12px;
                background: linear-gradient(135deg, var(--color-secondary) 0%, #138496 100%);
                color: white;
                border: none;
                border-radius: var(--radius);
                font-size: 16px;
                font-weight: 700;
                cursor: pointer;
                transition: transform var(--transition), box-shadow var(--transition);
                text-transform: uppercase;
                letter-spacing: 1px;
            }

            .btn-login:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(23, 162, 184, 0.4);
            }

            .alert-error {
                background: #f8d7da;
                border: 2px solid var(--color-danger);
                color: #721c24;
                padding: 12px;
                border-radius: var(--radius);
                margin-bottom: 20px;
                font-size: 14px;
                animation: slideIn 0.3s ease;
            }

            .btn-back {
                width: 100%;
                padding: 12px;
                background: white;
                color: var(--color-secondary);
                border: 2px solid var(--color-secondary);
                border-radius: var(--radius);
                font-size: 14px;
                font-weight: 700;
                cursor: pointer;
                transition: all var(--transition);
                text-decoration: none;
                display: block;
                text-align: center;
                margin-top: 15px;
                text-transform: uppercase;
                letter-spacing: 1px;
            }

            .btn-back:hover {
                background: var(--color-secondary);
                color: white;
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(23, 162, 184, 0.4);
            }

            @keyframes slideIn {
                from {
                    opacity: 0;
                    transform: translateY(-10px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <div class="login-header">
                <h1>⚙️ Equipos Duales</h1>
                <p>Sistema de Gestión - Área de Mantenimiento</p>
            </div>

            <div class="login-card">
                <?php if($error_login): ?>
                    <div class="alert-error">
                        <?= htmlspecialchars($error_login) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="nomina">👤 Número de Empleado</label>
                        <input type="text" id="nomina" name="nomina" placeholder="Ej: 12345" required autocomplete="off" autofocus>
                    </div>
                    <button type="submit" name="login" class="btn-login">✓ ACCEDER AL SISTEMA</button>
                </form>
                
                <a href="../index.php" class="btn-back">← VOLVER AL PORTAL</a>
            </div>
        </div>

        <script src="../alertas.js"></script>
    </body>
    </html>
<?php
    exit();
}

try {
    // 1. Traer todas las áreas ordenadas limpiamente por ID
    $stmt_areas = $db->query("SELECT id, nombre_area FROM areas_duales ORDER BY id ASC");
    $areas = $stmt_areas->fetchAll(PDO::FETCH_ASSOC);

    // 2. Traer todos los equipos usando 'nombre_grupo' que es el real en tu tabla
    $stmt_equipos = $db->query("SELECT area_id, nombre_grupo FROM equipos_duales");
    $todos_equipos = $stmt_equipos->fetchAll(PDO::FETCH_ASSOC);

    // Organizar los equipos por su ID de área para no repetir bloques HTML
    $equipos_por_area = [];
    foreach($todos_equipos as $eq) {
        if (!empty($eq['nombre_grupo'])) {
            $equipos_por_area[$eq['area_id']][] = $eq['nombre_grupo'];
        }
    }

} catch (Exception $e) {
    die("Error al cargar datos: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Equipos Duales - Menú</title>
    <link rel="stylesheet" href="../estilos_globales.css">
    <style>
        body {
            background: #eef2f5;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 25px 30px;
            border-radius: var(--radius);
            box-shadow: var(--shadow-md);
            margin-bottom: 40px;
            border-left: 5px solid var(--color-secondary);
        }

        .header h1 {
            color: var(--color-primary);
            margin: 0;
            font-size: 28px;
            font-weight: 700;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            font-size: 14px;
            color: #666;
            text-align: right;
        }

        .user-info strong {
            color: var(--color-primary);
            font-size: 16px;
        }

        .btn-logout {
            background: var(--color-danger);
            color: white;
             padding: 8px 16px;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            transition: all var(--transition);
            font-size: 13px;
        }

        .btn-logout:hover {
            background: #c82333;
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .btn-reporte {
            background: #17a2b8;
            color: white;
            padding: 8px 16px;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            transition: all var(--transition);
            font-size: 13px;
        }

        .btn-reporte:hover {
            background: #138496;
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .btn-archivero {
            background-color: #8e44ad;
            color: white;
            padding: 8px 16px;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            transition: all var(--transition);
            font-size: 13px;
        }

        .btn-archivero:hover {
            background-color: #732d91; /* Un morado más oscuro */
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        .grid-areas {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 25px;
        }

        .tarjeta-area {
            background: white;
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow-md);
            border-left: 5px solid var(--color-secondary);
            transition: all var(--transition);
            display: flex;
            flex-direction: column;
        }

        .tarjeta-area:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .tarjeta-area h2 {
            color: var(--color-primary);
            font-size: 20px;
            margin: 0 0 15px 0;
            font-weight: 700;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
        }

        .area-info {
            font-size: 13px;
            color: #888;
            margin-bottom: 12px;
            font-weight: 600;
        }

        .lista-equipos {
            list-style: none;
            padding: 0;
            margin: 15px 0;
            flex-grow: 1;
        }

        .lista-equipos li {
            padding: 8px 0;
            padding-left: 20px;
            color: #555;
            font-size: 14px;
            position: relative;
        }

        .lista-equipos li::before {
            content: '⚙️';
            position: absolute;
            left: 0;
            margin-right: 8px;
        }

        .lista-equipos li em {
            color: #aaa;
            font-style: italic;
        }

        .btn-entrar {
            background: var(--color-secondary);
            color: white;
            text-align: center;
            display: block;
            padding: 12px;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 700;
            transition: all var(--transition);
            margin-top: auto;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-entrar:hover {
            background: #138496;
            box-shadow: var(--shadow-md);
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .header-right {
                width: 100%;
                flex-direction: column;
                align-items: flex-start;
            }

            .user-info {
                text-align: left;
            }

            .grid-areas {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Sistema de Equipos Duales</h1>
            <div class="header-right">
                <div class="user-info">
                    Usuario: <strong><?= htmlspecialchars($_SESSION['nombre_usuario']) ?></strong>
                </div>
                <a href="reporte_diario.php" class="btn-reporte">Reporte del Día</a>
                <a href="seguimiento_documentos.php" class="btn-archivero">Archivero</a>
                <a href="galeria_evidencias.php" class="btn-reporte" style="background:#17a2b8;">📸 Evidencias</a>
                <a href="../index.php" class="btn-reporte" style="background:#19355C;">← Portal</a>
                <a href="../index.php?logout=1" class="btn-logout">Cerrar Sesión</a>
            </div>
        </div>

        <div class="grid-areas">
            <?php foreach($areas as $area): ?>
                <?php 
                    $id_area = $area['id'];
                    $lista_equipos_area = isset($equipos_por_area[$id_area]) ? $equipos_por_area[$id_area] : [];
                ?>
                <div class="tarjeta-area">
                    <h2><?= htmlspecialchars($area['nombre_area']) ?></h2>
                    <p class="area-info">Equipos asignados (<?= count($lista_equipos_area) ?>)</p>
                    
                    <ul class="lista-equipos">
                        <?php if(count($lista_equipos_area) > 0): ?>
                            <?php foreach($lista_equipos_area as $nombre_eq): ?>
                                <li><?= htmlspecialchars($nombre_eq) ?></li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li><em>Sin equipos registrados aún</em></li>
                        <?php endif; ?>
                    </ul>
                    
                    <a href="equipos.php?id_area=<?= $id_area ?>" class="btn-entrar">📊 Revisar Equipos</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="../alertas.js"></script>
</body>

</html>