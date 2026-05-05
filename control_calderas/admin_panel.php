<?php
session_start();
include("../db.php");

if (!isset($_SESSION['nomina']) || !in_array($_SESSION['nomina'], ['3767','3469','99973','3552'])) {
    header("Location: menu.php");
    exit();
}


if (isset($_POST['add_user'])) {
    $nom = $_POST['nom'];
    $name = $_POST['name'];
    $stmt = $db->prepare("INSERT INTO personal (nomina, nombre) VALUES (?, ?)");
    $stmt->execute([$nom, $name]);
}

if (isset($_GET['del_user'])) {
    $stmt = $db->prepare("DELETE FROM personal WHERE nomina = ?");
    $stmt->execute([$_GET['del_user']]);
}

// --- LÓGICA PARÁMETROS DINÁMICOS MIN Y MAX ---
if (isset($_POST['update_params'])) {
    foreach ($_POST['p_min'] as $slug => $val_min) {
        $val_max = $_POST['p_max'][$slug];
        
        $v_min = ($val_min === '') ? 0 : (float)$val_min;
        $v_max = ($val_max === '') ? 0 : (float)$val_max;

        $stmt = $db->prepare("UPDATE configuracion_parametros SET valor_minimo = ?, valor_maximo = ? WHERE parametro_slug = ?");
        $stmt->execute([$v_min, $v_max, $slug]);
    }
    echo "<script>alert('Parámetros actualizados con éxito en todo el sistema.'); window.location.href='admin_panel.php';</script>";
}

$usuarios = $db->query("SELECT * FROM personal ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
$parametros = $db->query("SELECT * FROM configuracion_parametros ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Control Admin</title>
    <style>
        body { font-family: sans-serif; background: #f0f2f5; padding: 20px; }
        .container { max-width: 900px; margin: auto; display: grid; grid-template-columns: 1fr 1.5fr; gap: 20px; }
        .card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { color: #d35400; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #eee; font-size: 14px;}
        input { padding: 6px; border-radius: 4px; border: 1px solid #ccc; width: 70px; text-align: center; }
        .input-name { width: 90%; text-align: left; }
        .btn { padding: 10px; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; width: 100%;}
        .btn-add { background: #27ae60; color: white; margin-top: 10px; }
        .btn-save { background: #1a73e8; color: white; margin-top: 15px; font-size: 16px; padding: 15px;}
        .btn-del { color: #e74c3c; text-decoration: none; font-weight: bold;}
    </style>
</head>
<body>
    <div style="text-align:center; margin-bottom: 20px;">
        <h1>Panel de Administración</h1>
        <a href="menu.php" style="font-weight:bold; color:#1a73e8; text-decoration: none; border: 1px solid #1a73e8; padding: 5px 15px; border-radius: 5px;">← Volver al Menú Principal</a>
    </div>

    <div class="container">
            <div class="card">
            <h2>Gestionar Personal</h2>
            <form method="POST">
                <input type="number" name="nom" class="input-name" placeholder="Nómina" required style="margin-bottom:5px;"><br>
                <input type="text" name="name" class="input-name" placeholder="Nombre completo" required>
                <button type="submit" name="add_user" class="btn btn-add">Registrar Usuario</button>
            </form>
            <table>
                <tr><th>Nómina</th><th>Nombre</th><th>Acción</th></tr>
                <?php foreach($usuarios as $u): ?>
                <tr>
                    <td><b><?php echo $u['nomina']; ?></b></td>
                    <td style="font-size:12px;"><?php echo $u['nombre']; ?></td>
                    <td><a href="?del_user=<?php echo $u['nomina']; ?>" class="btn-del" onclick="return confirm('¿Borrar a este usuario?')">Eliminar</a></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="card">
            <h2>Límites de Calderas</h2>
            <p style="font-size:12px; color:#666;">Define el mínimo y máximo aceptable. El sistema usará estos valores para las alarmas en verde o rojo en las capturas y reportes.</p>
            <form method="POST">
                <table>
                    <tr>
                        <th>Parámetro</th>
                        <th style="text-align:center;">Mínimo</th>
                        <th style="text-align:center;">Máximo</th>
                    </tr>
                    <?php foreach($parametros as $p): ?>
                    <tr>
                        <td style="font-weight:bold; color:#555;"><?php echo $p['nombre_visible']; ?></td>
                        <td style="text-align:center;"><input type="number" step="any" name="p_min[<?php echo $p['parametro_slug']; ?>]" value="<?php echo $p['valor_minimo']; ?>"></td>
                        <td style="text-align:center;"><input type="number" step="any" name="p_max[<?php echo $p['parametro_slug']; ?>]" value="<?php echo $p['valor_maximo']; ?>"></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <button type="submit" name="update_params" class="btn btn-save">Guardar Parametros nuevos</button>
            </form>
        </div>
    </div>
</body>
</html>