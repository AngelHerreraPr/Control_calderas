<?php
session_start();
include("../db.php");
if (!isset($_GET['id'])) { exit(); }

$stmt = $db->prepare("SELECT contenido_html FROM documentos_seguimiento WHERE id = ?");
$stmt->execute([$_GET['id']]);
$doc = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Documento</title>
    <style>
        body { 
            background: #525659;
            margin: 0; 
            padding: 20px; 
            display: flex; 
            flex-direction: column; 
            align-items: center;
        }
        .botones { width: 100%; max-width: 29.7cm; margin-bottom: 20px; }
        @media print { body { background: white; padding: 0; } .botones { display: none; } }
    </style>
</head>
<body>
    <div class="botones">
        <a href="seguimiento_documentos.php" style="background:#6c757d; color:white; padding:10px; text-decoration:none;">⬅ Volver</a>
        <button onclick="window.print()" style="background:#007bff; color:white; padding:10px; border:none; cursor:pointer;">🖨️ Imprimir</button>
    </div>
    
    <?= $doc ?>
</body>
</html>