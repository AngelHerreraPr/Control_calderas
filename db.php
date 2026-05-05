<?php
$host = 'localhost';
$username = 'root';
$password = ''; 
$dbname = 'sistema_calderas';

try {
    // Conexión a MySQL usando PDO
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) { 
    die("Error de conexión a la Base de Datos MySQL: " . $e->getMessage()); 
}
?>