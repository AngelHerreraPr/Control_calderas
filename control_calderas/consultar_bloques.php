<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
date_default_timezone_set('America/Mexico_City');

if (!isset($_SESSION['nomina']) || (string)$_SESSION['nomina'] !== '3732') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'No autorizado']);
    exit();
}

include("../db.php");

$tipo = $_GET['tipo'] ?? '';
$equipo = trim((string)($_GET['equipo'] ?? ''));
$fecha = trim((string)($_GET['fecha'] ?? ''));

if (!in_array($tipo, ['caldera', 'calentador'], true) || $equipo === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Parámetros inválidos']);
    exit();
}

$fecha_cambio_4h = '2026-11-30';
$intervalo = ($fecha >= $fecha_cambio_4h) ? 4 : 2;
$horas_lista = ($intervalo === 4)
    ? ["08:00", "12:00", "16:00", "20:00", "00:00", "04:00"]
    : ["08:00", "10:00", "12:00", "14:00", "16:00", "18:00", "20:00", "22:00", "00:00", "02:00", "04:00", "06:00"];

$guardados = [];

if ($tipo === 'caldera') {
    $stmt = $db->prepare("
        SELECT hora, nomina
        FROM registros
        WHERE caldera = ? AND fecha = ? AND presion IS NOT NULL AND presion != ''
        ORDER BY id DESC
    ");
    $stmt->execute([$equipo, $fecha]);
} else {
    $stmt = $db->prepare("
        SELECT hora, nomina
        FROM registros_diarios_calentadores
        WHERE equipo = ? AND fecha = ?
        ORDER BY id DESC
    ");
    $stmt->execute([$equipo, $fecha]);
}

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $h_num = (int)substr((string)$row['hora'], 0, 2);
    $bloque = str_pad((int)(floor($h_num / $intervalo) * $intervalo), 2, "0", STR_PAD_LEFT) . ":00";
    if (!isset($guardados[$bloque])) {
        $guardados[$bloque] = [
            'hora_real' => substr((string)$row['hora'], 0, 5),
            'nomina'    => (string)($row['nomina'] ?? '')
        ];
    }
}

$bloques = [];
foreach ($horas_lista as $h) {
    $h_ini = (int)substr($h, 0, 2);
    $h_fin = $h_ini + $intervalo - 1;
    $rango = str_pad($h_ini, 2, "0", STR_PAD_LEFT) . ":00 - " . str_pad($h_fin, 2, "0", STR_PAD_LEFT) . ":59";
    $esta_guardado = isset($guardados[$h]);
    $bloques[] = [
        'hora'      => $h,
        'rango'     => $rango,
        'guardado'  => $esta_guardado,
        'hora_real' => $esta_guardado ? $guardados[$h]['hora_real'] : null,
        'nomina'    => $esta_guardado ? $guardados[$h]['nomina'] : null,
    ];
}

echo json_encode([
    'ok'        => true,
    'fecha'     => $fecha,
    'intervalo' => $intervalo,
    'bloques'   => $bloques
]);
