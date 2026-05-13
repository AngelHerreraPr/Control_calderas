<?php
session_start();
date_default_timezone_set('America/Mexico_City'); 
include("../db.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_SESSION['nomina'];
    $fecha = date('Y-m-d');
    
    $hora_leon = (int)date('H'); 

    // ANCLAJE MÁGICO: Todo lo capturado en la primera mitad del día se etiqueta como '07:00:00'
    // Todo lo de la tarde se etiqueta como '19:00:00'. Así el reporte siempre lo encontrará perfecto.
    if ($hora_leon < 15) {
        $hora_guardar = '07:00:00';
    } else {
        $hora_guardar = '19:00:00';
    }

    $gas_m = $_POST['gas_myrggo'] ?? '';
    $fo_m = isset($_POST['fo_myrggo']);

    $gas_c = $_POST['gas_cleaver'] ?? '';
    $fo_c = isset($_POST['fo_cleaver']);

    $sql = "INSERT INTO registros (nomina, caldera, fecha, hora, control_gas, verif_flama) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($sql);

    // Registro Myrggo
    if ($fo_m) {
        $stmt->execute([$nom, 'Caldera Myrggo', $fecha, $hora_guardar, null, 'F.O.']);
    } else if ($gas_m !== '') {
        $stmt->execute([$nom, 'Caldera Myrggo', $fecha, $hora_guardar, floatval($gas_m), null]);
    }

    // Registro Cleaver
    if ($fo_c) {
        $stmt->execute([$nom, 'Caldera Cleaver Brooks', $fecha, $hora_guardar, null, 'F.O.']);
    } else if ($gas_c !== '') {
        $stmt->execute([$nom, 'Caldera Cleaver Brooks', $fecha, $hora_guardar, floatval($gas_c), null]);
    }

    header("Location: menu.php?res=ok");
}
?>