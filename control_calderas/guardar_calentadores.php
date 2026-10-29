<?php
session_start();
date_default_timezone_set('America/Mexico_City'); 
include("../db.php");
if (!isset($_SESSION['nomina'])) { 
    header("Location: ../index.php"); 
    exit(); 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ahora_c = get_fecha_hora_centro();
    $fecha = !empty($_POST['fecha']) ? $_POST['fecha'] : $ahora_c->format('Y-m-d');
    $hora = !empty($_POST['hora']) ? trim($_POST['hora']) : $ahora_c->format('H:i:s');
    
    // Recibimos los datos del operador y el identificador del equipo
    $nomina = $_POST['nomina'] ?? $_SESSION['nomina'];
    $equipo = $_POST['equipo'] ?? 'CALENTADOR DESCONOCIDO';

    // Verificamos si se marcó como "Fuera de Operación"
    $is_fo = (isset($_POST['fuera_operacion']) && $_POST['fuera_operacion'] == '1');

    // Recibimos los parámetros. Si es F.O., se guarda el texto 'F.O.'.
    $presion_trabajo = $is_fo ? 'F.O.' : ($_POST['presion_trabajo'] ?? null);
    $temperatura     = $is_fo ? 'F.O.' : ($_POST['temperatura'] ?? null);
    $ph_alimentacion = $is_fo ? 'F.O.' : ($_POST['ph_alimentacion'] ?? null);
    $ph_caldera      = $is_fo ? 'F.O.' : ($_POST['ph_caldera'] ?? null);
    $dureza          = $is_fo ? 'F.O.' : ($_POST['dureza'] ?? null);
    $tds             = $is_fo ? 'F.O.' : ($_POST['tds'] ?? null);
    $sulfitos        = $is_fo ? 'F.O.' : ($_POST['sulfitos'] ?? null);
    $fosfatos        = $is_fo ? 'F.O.' : ($_POST['fosfatos'] ?? null);
    $oxigeno         = $is_fo ? 'F.O.' : ($_POST['oxigeno'] ?? null);

    // NUEVA CONSULTA: Apunta a registros_diarios_calentadores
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
    
    // Ejecutamos pasando el orden exacto de los parámetros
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

    // Mantenemos tus SweetAlerts impecables para avisar al operador
    if ($exito) {
        echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'>";
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
        echo "<style>body { background-color: #f0f2f5; }</style></head><body>";
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Guardado!',
                        text: 'El registro operativo del calentador se guardó correctamente.',
                        showConfirmButton: false,
                        timer: 2000
                    }).then(() => { window.location.href = 'menu.php'; });
                });
              </script></body></html>";
    } else {
        echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'>";
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
        echo "<style>body { background-color: #f0f2f5; }</style></head><body>";
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Hubo un problema al guardar los parámetros químicos en la base de datos.',
                        showConfirmButton: true
                    }).then(() => { window.history.back(); });
                });
              </script></body></html>";
    }
}
?>