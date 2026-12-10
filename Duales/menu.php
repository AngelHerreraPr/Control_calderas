<?php
session_start();
if (!isset($_SESSION['nomina'])) {
    header("Location: index.php");
    exit();
}
include("../db.php");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Control Dual</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="duales.css">
    <script src="../alertas.js"></script>
</head>
<body>
    <div class="header">
        <span>👋 Hola, <b><?php echo $_SESSION['nombre_usuario']; ?></b> (<?php echo $_SESSION['nomina']; ?>)</span>
        <a href="index.php?logout=1" class="btn-salir">🚪 Cerrar Sesión</a>
    </div>

    <div class="container">
        <style>
            .equipos-lista {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
                gap: 1.5rem;
                margin-top: 2rem;
            }
            
            .tarjeta-equipo {
                background: white;
                border-radius: 1rem;
                padding: 1.5rem;
                box-shadow: 0 2px 8px rgba(0,0,0,0.08);
                border-left: 4px solid #667eea;
                transition: all 0.3s ease;
            }
            
            .tarjeta-equipo:hover {
                transform: translateY(-5px);
                box-shadow: 0 8px 16px rgba(0,0,0,0.12);
            }
            
            .equipo-titulo {
                font-size: 1.1rem;
                font-weight: 700;
                color: #333;
                margin-bottom: 0.75rem;
            }
            
            .equipo-detalle {
                font-size: 0.9rem;
                color: #666;
                margin-bottom: 0.5rem;
                padding: 0.5rem 0;
            }
            
            .equipo-detalle strong {
                color: #667eea;
            }
            
            .estado-badge {
                display: inline-block;
                padding: 0.25rem 0.75rem;
                border-radius: 0.5rem;
                font-size: 0.85rem;
                font-weight: 600;
                margin-right: 0.5rem;
                margin-top: 0.5rem;
            }
            
            .estado-verde {
                background: #d1fae5;
                color: #065f46;
            }
            
            .estado-amarillo {
                background: #fef3c7;
                color: #92400e;
            }
            
            .estado-rojo {
                background: #fee2e2;
                color: #991b1b;
            }
            
            .acciones-equipo {
                display: flex;
                gap: 0.75rem;
                margin-top: 1rem;
                padding-top: 1rem;
                border-top: 1px solid #e5e7eb;
            }
            
            .btn-equipo {
                flex: 1;
                padding: 0.6rem 0.75rem;
                background: #667eea;
                color: white;
                border: none;
                border-radius: 0.6rem;
                font-weight: 600;
                font-size: 0.85rem;
                cursor: pointer;
                text-decoration: none;
                text-align: center;
                transition: all 0.2s;
                display: inline-block;
            }
            
            .btn-equipo:hover {
                background: #5568d3;
            }
            
            .btn-equipo.secundario {
                background: #e5e7eb;
                color: #374151;
            }
            
            .btn-equipo.secundario:hover {
                background: #d1d5db;
            }
            
            .sin-equipos {
                text-align: center;
                padding: 3rem;
                color: #999;
            }
        </style>
        
        <div style="margin-bottom: 2rem;">
            <h1 style="font-size: 1.875rem; color: var(--gray-800);">📋 Lista de Equipos</h1>
            <p style="color: var(--gray-600);">Selecciona un equipo para registrar una revisión o ver su historial</p>
        </div>

        <div class="equipos-lista">
            <?php
            try {
                $query_equipos = $db->query("SELECT * FROM equipos_duales ORDER BY nombre_grupo");
                $equipos = $query_equipos->fetchAll(PDO::FETCH_ASSOC);
                
                if(count($equipos) == 0) {
                    echo '<div class="sin-equipos">📭 No hay equipos registrados en el sistema</div>';
                } else {
                    foreach($equipos as $equipo) {
                        $clase_a = $equipo['estado_a'] == 'Verde' ? 'estado-verde' : ($equipo['estado_a'] == 'Amarillo' ? 'estado-amarillo' : 'estado-rojo');
                        $clase_b = $equipo['estado_b'] == 'Verde' ? 'estado-verde' : ($equipo['estado_b'] == 'Amarillo' ? 'estado-amarillo' : 'estado-rojo');
                        ?>
                        <div class="tarjeta-equipo">
                            <div class="equipo-titulo">🔧 <?php echo htmlspecialchars($equipo['nombre_grupo']); ?></div>
                            
                            <div class="equipo-detalle">
                                <strong>Equipo A:</strong> <?php echo htmlspecialchars($equipo['equipo_a']); ?>
                            </div>
                            
                            <div class="equipo-detalle">
                                <strong>Equipo B:</strong> <?php echo htmlspecialchars($equipo['equipo_b']); ?>
                            </div>
                            
                            <div>
                                <span class="estado-badge <?php echo $clase_a; ?>">A: <?php echo $equipo['estado_a']; ?></span>
                                <span class="estado-badge <?php echo $clase_b; ?>">B: <?php echo $equipo['estado_b']; ?></span>
                            </div>
                            
                            <div class="acciones-equipo">
                                <a href="equipos.php?id_area=<?= (int)$equipo['area_id'] ?>" class="btn-equipo">📊 Ver Detalles</a>
                            </div>
                        </div>
                        <?php
                    }
                }
            } catch(Exception $e) {
                echo '<div class="sin-equipos">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
            ?>
        </div>
    </div>
</body>
</html>