<?php
session_start();
date_default_timezone_set('America/Mexico_City');
include("../db.php");

if (!isset($_SESSION['nomina'])) {
    header("Location: ../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_SESSION['nomina'];
    $ahora_c = get_fecha_hora_centro();
    $fecha = $ahora_c->format('Y-m-d');
    $hora_leon = (int)$ahora_c->format('H');

    // Anclaje de horario para reporte (7 AM o 7 PM)
    if ($hora_leon < 15) {
        $hora_guardar = '07:00:00';
        $rango_inicio = '07:00:00';
        $rango_fin = '09:59:59'; // Ampliado para cubrir hasta las 9:59 AM
    } else {
        $hora_guardar = '19:00:00';
        $rango_inicio = '19:00:00';
        $rango_fin = '21:59:59'; // Ampliado para cubrir hasta las 9:59 PM
    }

    // 🔒 CANDADO ESTRICTO EN EL SERVIDOR: Evita registros duplicados si ya se guardó en este turno
    $stmt_check = $db->prepare("SELECT COUNT(*) FROM registros WHERE (control_gas IS NOT NULL OR (verif_flama = 'F.O.' AND (presion IS NULL OR presion = ''))) AND fecha = ? AND hora BETWEEN ? AND ?");
    $stmt_check->execute([$fecha, $rango_inicio, $rango_fin]);
    if ($stmt_check->fetchColumn() > 0) {
        echo "<script src='../alertas.js'></script><script>error('¡Acción bloqueada! Ya se registró el gas en este turno. No se permiten registros dobles.'); setTimeout(() => { window.location.href = 'menu.php'; }, 2500);</script>";
        exit();
    }

    // Recibir Gas General
    $gas_g = $_POST['gas_general'] ?? '';
    $fo_g = isset($_POST['fo_general']);

    // Recibir Caldera Myrggo
    $gas_m = $_POST['gas_myrggo'] ?? '';
    $fo_m = isset($_POST['fo_myrggo']);

    // Recibir Caldera Cleaver Brooks
    $gas_c = $_POST['gas_cleaver'] ?? '';
    $fo_c = isset($_POST['fo_cleaver']);

    $sql = "INSERT INTO registros (nomina, caldera, fecha, hora, control_gas, verif_flama) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($sql);

    // 1. Guardar Gas General
    if ($fo_g) {
        $stmt->execute([$nom, 'Gas General', $fecha, $hora_guardar, null, 'F.O.']);
    } else if ($gas_g !== '') {
        $stmt->execute([$nom, 'Gas General', $fecha, $hora_guardar, $gas_g, null]);
    }

    // 2. Guardar Caldera Myrggo
    if ($fo_m) {
        $stmt->execute([$nom, 'Caldera Myrggo', $fecha, $hora_guardar, null, 'F.O.']);
    } else if ($gas_m !== '') {
        $stmt->execute([$nom, 'Caldera Myrggo', $fecha, $hora_guardar, $gas_m, null]);
    }

    // 3. Guardar Caldera Cleaver Brooks
    if ($fo_c) {
        $stmt->execute([$nom, 'Caldera Cleaver Brooks', $fecha, $hora_guardar, null, 'F.O.']);
    } else if ($gas_c !== '') {
        $stmt->execute([$nom, 'Caldera Cleaver Brooks', $fecha, $hora_guardar, $gas_c, null]);
    }

    header("Location: menu.php?res=ok");
    exit();
}
