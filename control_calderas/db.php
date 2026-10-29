<?php
date_default_timezone_set('America/Mexico_City');
$host = 'localhost';
$username = 'root';
$password = 'Pr0gel+2024'; 
$dbname = 'sistema_calderas';

try {
    // Conexión a MySQL usando PDO
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("SET time_zone = '-06:00'");
} catch(PDOException $e) { 
    die("Error de conexión a la Base de Datos MySQL: " . $e->getMessage()); 
}
?>
