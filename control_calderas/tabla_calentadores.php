<?php
// Consulta para traer los datos de los calentadores
$sql_cal = "SELECT * FROM registros_diarios_calentadores ORDER BY fecha DESC, hora DESC";
$resultado = $db->query($sql_cal);
?>

<div class="title-caldera" style="border-bottom: 2px solid #d35400; margin-top: 20px;">
    <span style="color: #d35400;">🔥 Reporte de Registros de Calentadores</span>
</div>

<table class="tabla-reporte">
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Equipo</th>
            <th>pH Alim.</th>
            <th>TDS</th>
            <th>Sulfitos</th>
        </tr>
    </thead>
    <tbody>
        <?php while($fila = $resultado->fetch(PDO::FETCH_ASSOC)): ?>
        <tr>
            <td><?php echo $fila['fecha']; ?></td>
            <td><?php echo $fila['equipo']; ?></td>
            <td><?php echo $fila['ph_alimentacion']; ?></td>
            <td><?php echo $fila['tds']; ?></td>
            <td><?php echo $fila['sulfitos']; ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>