<?php
session_start();
include("../../db.php");

if (!isset($_SESSION['nomina'])) {
    header("Location: ../index.php");
    exit();
}

date_default_timezone_set('America/Mexico_City');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $caldera = $_POST['caldera'];
    $nomina = $_SESSION['nomina'];

    
    $fecha_hoy_matematica = date('Y-m-d');
    $fecha_hora_ejecucion = date('Y-m-d H:i:s');

    try {
      
        $stmt_frec = $db->prepare("SELECT frecuencia_nombre FROM tareas_catalogo WHERE id = ?");

        $stmt_insert = $db->prepare("INSERT INTO ejecucion_mantenimiento 
            (id_tarea, caldera, fecha_ejecucion, fecha_vencimiento, resultado, responsable_nomina, observaciones) 
            VALUES (?, ?, ?, ?, ?, ?, ?)");

        if (isset($_POST['res'])) {
            foreach ($_POST['res'] as $id_tarea => $resultado) {
                $obs = $_POST['obs'][$id_tarea] ?? '';

                $stmt_frec->execute([$id_tarea]);
                $frecuencia_nombre = $stmt_frec->fetchColumn();

                if ($frecuencia_nombre) {

                    
                    $modificador = "";
                    switch ($frecuencia_nombre) {
                        case 'Semanal':
                            $modificador = "+1 week";
                            break;
                        case 'Mensual':
                            $modificador = "+1 month";
                            break;

                        case 'Trimestral':
                            $modificador = "+3 months";
                            break;
                        case 'Semestral':
                            $modificador = "+6 months";
                            break;
                        case 'Anual':
                            $modificador = "+1 year";
                            break;
                        default:
                            $modificador = "+0 days";
                            break;
                    }

                    $proxima_fecha = date('Y-m-d', strtotime($fecha_hoy_matematica . " " . $modificador));

                    $stmt_insert->execute([
                        $id_tarea,
                        $caldera,
                        $fecha_hora_ejecucion,
                        $proxima_fecha,
                        $resultado,
                        $nomina,
                        $obs
                    ]);
                }
            }
        }

        
        echo "<script>
            alert('¡Datos guardados! La rutina se ha bloqueado para este periodo y las próximas fechas se ajustaron al calendario real.');
            window.location.href = '../historial.php?c=$caldera';
        </script>";
    } catch (PDOException $e) {
        echo "<script>alert('Error: " . $e->getMessage() . "'); window.history.back();</script>";
    }
}
