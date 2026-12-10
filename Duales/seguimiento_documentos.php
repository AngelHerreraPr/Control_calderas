<?php
session_start();
include("../db.php");
if (!isset($_SESSION['nomina'])) { header("Location: index.php"); exit(); }

$stmt = $db->query("SELECT * FROM documentos_seguimiento ORDER BY fecha_creacion DESC");
$documentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Archivero de Seguimiento</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #f4f6f9; margin: 0; padding: 20px; color: #333; }
        .container { max-width: 1000px; margin: auto; background: white; padding: 25px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .header-top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #19355C; padding-bottom: 15px; margin-bottom: 20px; }
        h1 { color: #19355C; margin: 0; font-size: 24px; }
        .btn-volver { background: #6c757d; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th { background-color: #19355C; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        tr:hover { background-color: #f8f9fa; }
        .btn-ver { background: #28a745; color: white; text-decoration: none; padding: 6px 12px; border-radius: 4px; font-weight: bold; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-top">
            <h1>🗄️ Archivero de Documentos Generados</h1>
            <a href="index.php" class="btn-volver">⬅ Volver al Menú</a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha del Reporte</th>
                    <th>Área</th>
                    <th>Generado por</th>
                    <th>Fecha de Creación</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($documentos as $doc): ?>
                <tr>
                    <td><strong>#<?= str_pad($doc['id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                    <td style="color: #d35400; font-weight: bold;"><?= htmlspecialchars($doc['fecha_origen']) ?></td>
                    <td><?= htmlspecialchars($doc['area_nombre']) ?></td>
                    <td><?= htmlspecialchars($doc['generado_por']) ?></td>
                    <td style="color: #888; font-size: 12px;"><?= date('d/m/Y H:i', strtotime($doc['fecha_creacion'])) ?></td>
                    <td><a href="Ver_documento.php?id=<?= $doc['id'] ?>" class="btn-ver">📄 Ver / Imprimir</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>