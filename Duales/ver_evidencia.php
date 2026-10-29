<?php
session_start();
require_once '../config.php'; 

if (!isset($_GET['foto']) || empty($_GET['foto'])) {
    die("Error: No se especificó ninguna imagen.");
}

$foto_bd = $_GET['foto'];
$foto_bd = str_replace(array('../', '..\\'), '', $foto_bd);

// 1. Unimos la constante con la ruta de la BD
$ruta_completa = NAS_DUALES . $foto_bd;

// 2. ¡LA LÍNEA MÁGICA! Convertimos todas las diagonales a barras invertidas de Windows
$ruta_completa = str_replace('/', DIRECTORY_SEPARATOR, $ruta_completa);

// Verificar físicamente si el archivo existe
if (file_exists($ruta_completa)) {
    
    $ext = strtolower(pathinfo($ruta_completa, PATHINFO_EXTENSION));
    
    if ($ext === 'png') {
        header("Content-Type: image/png");
    } else {
        header("Content-Type: image/jpeg");
    }
    
    readfile($ruta_completa);
    exit();
} else {
    // Si falla, este mensaje te dirá EXACTAMENTE dónde la está buscando PHP
    die("Error: La fotografía no existe en la ruta física: <br><strong>" . htmlspecialchars($ruta_completa) . "</strong>");
}
?>