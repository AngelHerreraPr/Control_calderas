<?php
session_start();
require_once '../config.php'; 

if (!isset($_GET['foto']) || empty($_GET['foto'])) {
    die("Error: No se especificó ninguna imagen.");
}

$foto_bd = trim((string)$_GET['foto']);
$foto_bd = str_replace(array('../', '..\\'), '', $foto_bd);
$foto_bd = ltrim(str_replace('/', DIRECTORY_SEPARATOR, $foto_bd), DIRECTORY_SEPARATOR);

// 1. Buscar primero en NAS_DUALES y si no está ahí, buscar en Duales/evidencias/ (respaldo local)
$base_nas = rtrim(str_replace('/', DIRECTORY_SEPARATOR, NAS_DUALES), DIRECTORY_SEPARATOR);
$ruta_nas = $base_nas . DIRECTORY_SEPARATOR . $foto_bd;
$ruta_local = __DIR__ . DIRECTORY_SEPARATOR . 'evidencias' . DIRECTORY_SEPARATOR . $foto_bd;

$ruta_completa = file_exists($ruta_nas) ? $ruta_nas : $ruta_local;

// Verificar físicamente si el archivo existe
if (file_exists($ruta_completa)) {
    
    $ext = strtolower(pathinfo($ruta_completa, PATHINFO_EXTENSION));
    $mimes = [
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
    ];
    header("Content-Type: " . ($mimes[$ext] ?? 'image/jpeg'));
    
    readfile($ruta_completa);
    exit();
} else {
    // Si falla, este mensaje te dirá EXACTAMENTE dónde la está buscando PHP
    die("Error: La fotografía no existe en la ruta física: <br><strong>" . htmlspecialchars($ruta_completa) . "</strong>");
}
?>