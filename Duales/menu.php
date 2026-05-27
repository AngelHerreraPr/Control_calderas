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
    <title>Duales - Control de Equipos</title>
    <link rel="stylesheet" href="duales.css">
</head>
<body>
    <div class="header">
        <span>Operador: <b><?php echo $_SESSION['nomina']; ?></b> - <?php echo $_SESSION['nombre_usuario']; ?></span>
        <a href="index.php?logout=1" class="btn-salir">CERRAR SESIÓN</a>
    </div>

    <div class="container">
        <h2 style="text-align:center; color:#333; margin-top:20px;">Control de Equipos Duales</h2>
        
        <!-- TABLERO DE ÁREAS Y EQUIPOS -->
        <div class="tablero-duales">
            <?php
            $query_areas = $db->query("SELECT * FROM areas_duales ORDER BY id");
            while($area = $query_areas->fetch(PDO::FETCH_ASSOC)) {
                ?>
                <div class="seccion-area">
                    <h3 class="titulo-area"><?php echo strtoupper($area['nombre_area']); ?></h3>
                    
                    <!-- TABLA DE EQUIPOS -->
                    <table class="tabla-equipos">
                        <thead>
                            <tr>
                                <th>Equipo Dual</th>
                                <th>Equipo A</th>
                                <th>Equipo B</th>
                                <th>Estado A</th>
                                <th>Estado B</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $area_id = $area['id'];
                            $query_equipos = $db->prepare("SELECT * FROM equipos_duales WHERE area_id = ? ORDER BY id");
                            $query_equipos->execute([$area_id]);
                            
                            while($equipo = $query_equipos->fetch(PDO::FETCH_ASSOC)) {
                                $clase_a = $equipo['estado_a'] == 'Verde' ? 'estado-verde' : ($equipo['estado_a'] == 'Amarillo' ? 'estado-amarillo' : 'estado-rojo');
                                $clase_b = $equipo['estado_b'] == 'Verde' ? 'estado-verde' : ($equipo['estado_b'] == 'Amarillo' ? 'estado-amarillo' : 'estado-rojo');
                            ?>
                                <tr>
                                    <td><strong><?php echo $equipo['nombre_grupo']; ?></strong></td>
                                    <td><?php echo $equipo['equipo_a']; ?></td>
                                    <td><?php echo $equipo['equipo_b']; ?></td>
                                    <td><span class="indicador <?php echo $clase_a; ?>"><?php echo $equipo['estado_a']; ?></span></td>
                                    <td><span class="indicador <?php echo $clase_b; ?>"><?php echo $equipo['estado_b']; ?></span></td>
                                    <td>
                                        <a href="registro_evento.php?id=<?php echo $equipo['id']; ?>" class="btn-accion">Registrar</a>
                                        <a href="historial.php?id=<?php echo $equipo['id']; ?>" class="btn-accion btn-secundario">Historial</a>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <?php
            }
            ?>
        </div>
    </div>
</body>
</html>
