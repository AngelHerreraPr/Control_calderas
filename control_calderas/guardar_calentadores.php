<?php
session_start();
date_default_timezone_set('America/Mexico_City'); 
include("../db.php");
if (!isset($_SESSION['nomina'])) { 
    header("Location: ../index.php"); 
    exit(); 
}

function alertaCalentador($icono, $titulo, $mensaje, $destino = '') {
    echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'>";
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
    echo "<style>body { background-color: #f0f2f5; }</style></head><body>";
    echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: '" . $icono . "',
                    title: '" . addslashes($titulo) . "',
                    text: '" . addslashes($mensaje) . "',
                    showConfirmButton: " . ($icono === 'success' ? 'false' : 'true') . ",
                    " . ($icono === 'success' ? 'timer: 2000' : '') . "
                }).then(() => { " . ($destino ? "window.location.href = '$destino';" : "window.history.back();") . " });
            });
          </script></body></html>";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ahora_c = get_fecha_hora_centro();
    $hoy_str = $ahora_c->format('Y-m-d');
    $fecha_cambio_4h = '2026-11-30';

    // Permiso exclusivo para nómina 3732 (Reyna) de subir registros extemporáneos
    $puede_extemporaneo = ((string)$_SESSION['nomina'] === '3732');
    $es_captura_extemporanea = ($puede_extemporaneo && isset($_POST['modo_extemporaneo']) && $_POST['modo_extemporaneo'] === '1');

    if ($es_captura_extemporanea) {
        $fecha_post = trim((string)($_POST['fecha'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_post) && $fecha_post <= $hoy_str) {
            $fecha = $fecha_post;
        } else {
            alertaCalentador('error', 'Fecha inválida', 'La fecha seleccionada no es válida o es futura.');
        }

        $hora_post = trim((string)($_POST['hora'] ?? ''));
        if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $hora_post)) {
            $hora = (strlen($hora_post) === 5) ? ($hora_post . ':00') : $hora_post;
            $hora_entera = (int)substr($hora, 0, 2);
            if ($hora_entera < 0 || $hora_entera > 23) {
                alertaCalentador('error', 'Hora inválida', 'La hora seleccionada no es válida.');
            }
        } else {
            alertaCalentador('error', 'Hora requerida', 'Debes indicar una hora válida para la captura extemporánea.');
        }
    } else {
        $fecha = $hoy_str;
        $hora = $ahora_c->format('H:i:s');
        $hora_entera = (int)$ahora_c->format('H');
    }

    // Recibimos los datos del operador y el identificador del equipo
    $nomina = $_SESSION['nomina'];
    $equipo = $_POST['equipo'] ?? 'CALENTADOR DESCONOCIDO';

    // Bloqueo anti-duplicados: cada 4 horas desde 2026-12-05, cada 2 horas para historial anterior
    $intervalo_horas = ($fecha >= $fecha_cambio_4h) ? 4 : 2;
    $inicio_bloque = (int)(floor($hora_entera / $intervalo_horas) * $intervalo_horas);
    $inicio_fmt = str_pad($inicio_bloque, 2, "0", STR_PAD_LEFT) . ":00:00";
    $fin_fmt = str_pad($inicio_bloque + $intervalo_horas - 1, 2, "0", STR_PAD_LEFT) . ":59:59";

    $stmt_check = $db->prepare("
        SELECT COUNT(*) FROM registros_diarios_calentadores
        WHERE equipo = ? AND fecha = ? AND hora >= ? AND hora <= ?
    ");
    $stmt_check->execute([$equipo, $fecha, $inicio_fmt, $fin_fmt]);
    if ($stmt_check->fetchColumn() > 0) {
        $hora_mostrar = str_pad($inicio_bloque, 2, "0", STR_PAD_LEFT) . ":00";
        alertaCalentador('warning', 'Bloque ya registrado', "Ya se realizó el registro de este calentador para el bloque de las $hora_mostrar ($fecha). ¡No se puede sobreescribir!", 'menu.php');
    }

    // Verificamos si se marcó como "Fuera de Operación"
    $is_fo = (isset($_POST['fuera_operacion']) && $_POST['fuera_operacion'] == '1');

    // En la BD las columnas de calentadores son DECIMAL; cuando es F.O. guardamos 0 (reporte.php lo interpreta como F.O.)
    $presion_trabajo = $is_fo ? 0 : ($_POST['presion_trabajo'] ?? null);
    $temperatura     = $is_fo ? 0 : ($_POST['temperatura'] ?? null);
    $ph_alimentacion = $is_fo ? 0 : ($_POST['ph_alimentacion'] ?? null);
    $ph_caldera      = $is_fo ? 0 : ($_POST['ph_caldera'] ?? null);
    $dureza          = $is_fo ? 0 : ($_POST['dureza'] ?? null);
    $tds             = $is_fo ? 0 : ($_POST['tds'] ?? null);
    $sulfitos        = $is_fo ? 0 : ($_POST['sulfitos'] ?? null);
    $fosfatos        = $is_fo ? 0 : ($_POST['fosfatos'] ?? null);
    $oxigeno         = $is_fo ? 0 : ($_POST['oxigeno'] ?? null);

    $sql = "INSERT INTO registros_diarios_calentadores (
                equipo, nomina, fecha, hora, 
                presion_trabajo, temperatura, ph_alimentacion, ph_caldera, 
                dureza, tds, sulfitos, fosfatos, oxigeno
            ) VALUES (
                ?, ?, ?, ?, 
                ?, ?, ?, ?, 
                ?, ?, ?, ?, ?
            )";

    $stmt = $db->prepare($sql);
    
    $exito = $stmt->execute([
        $equipo,
        $nomina,
        $fecha,
        $hora,
        $presion_trabajo,
        $temperatura,
        $ph_alimentacion,
        $ph_caldera,
        $dureza,
        $tds,
        $sulfitos,
        $fosfatos,
        $oxigeno
    ]);

    if ($exito) {
        alertaCalentador('success', '¡Guardado!', 'El registro operativo del calentador se guardó correctamente.', 'menu.php');
    } else {
        alertaCalentador('error', 'Error', 'Hubo un problema al guardar los parámetros químicos en la base de datos.');
    }
}
?>
