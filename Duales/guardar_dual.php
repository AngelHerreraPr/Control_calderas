<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../db.php';
require_once '../config.php';
require_once 'evidencia_helper.php';

function mostrarAlerta($tipo, $mensaje, $url_destino = '') {
    echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'>";
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
    echo "<style>body { background-color: #eef2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }</style></head><body>";
    echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: '" . ($tipo === 'exito' ? 'success' : 'error') . "',
                    title: '" . ($tipo === 'exito' ? '¡Éxito!' : 'Oops...') . "',
                    text: '" . str_replace("'", "\\'", $mensaje) . "',
                    showConfirmButton: false, timer: 2000
                }).then(() => { " . ($url_destino ? "window.location.href = '$url_destino';" : "window.history.back();") . " });
            });
          </script></body></html>";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id_equipo = isset($_POST['id_equipo']) ? (int)$_POST['id_equipo'] : 0;
    $area_id = isset($_POST['area_id']) ? (int)$_POST['area_id'] : 0;
    $responsable = $_POST['responsable'] ?? 'Sin Asignar';
    
    // Capturamos los datos separados
    $estado_a = $_POST['estado_a'] ?? 'Verde';
    $estado_b = $_POST['estado_b'] ?? 'Verde';
    $comentarios_a = trim($_POST['comentarios_a'] ?? '');
    $comentarios_b = trim($_POST['comentarios_b'] ?? '');
    $numero_ot = !empty($_POST['numero_ot']) ? trim($_POST['numero_ot']) : 'N/A';
    $accion = ''; 

    $nombre_foto = null;
    $rutaArchivo = null;

    try {
        $stmtInfo = $db->prepare("SELECT a.nombre_area, e.equipo_a, e.equipo_b FROM equipos_duales e JOIN areas_duales a ON e.area_id = a.id WHERE e.id = ?");
        $stmtInfo->execute([$id_equipo]);
        $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

        $folderArea = preg_replace('/[^\w\.-]/u', '_', $info['nombre_area']);
        $folderEquipo = preg_replace('/[^\w\.-]/u', '_', $info['equipo_a'].'_'.$info['equipo_b']);
        $folderMes = date('Y_m'); $folderDia = 'Dia_' . date('d'); 
        
    } catch (Exception $e) { mostrarAlerta('error', 'Error BD: ' . addslashes($e->getMessage())); }
        
    // Guardado de fotos (soporta foto_a, foto_b y evidencia_foto; usa NAS y si no responde usa Duales/evidencias/)
    $ext_permitidas = ['png', 'jpg', 'jpeg', 'webp', 'gif'];
    $carpeta_rel = "$folderArea/$folderEquipo/$folderMes/$folderDia/";
    $base_destino = obtenerRutaBaseEvidencias(true);
    $carpeta_destino = $base_destino
        . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, $carpeta_rel);

    $archivos_subidos = [];
    $rutas_fisicas_subidas = [];
    $inputs_foto = [
        'foto_a' => 'A',
        'foto_b' => 'B',
        'evidencia_foto' => 'E'
    ];

    foreach ($inputs_foto as $campo_file => $etiqueta) {
        if (isset($_FILES[$campo_file]) && $_FILES[$campo_file]['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES[$campo_file]['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $ext_permitidas, true)) {
                if (!file_exists($carpeta_destino)) {
                    @mkdir($carpeta_destino, 0777, true);
                }
                $nombre_foto = 'evidencia_' . $etiqueta . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
                $ruta_fisica = $carpeta_destino . $nombre_foto;
                if (@move_uploaded_file($_FILES[$campo_file]['tmp_name'], $ruta_fisica)) {
                    $archivos_subidos[] = $nombre_foto;
                    $rutas_fisicas_subidas[] = $ruta_fisica;
                }
            }
        }
    }

    if (count($archivos_subidos) === 1) {
        $foto_bd = $carpeta_rel . $archivos_subidos[0];
    } elseif (count($archivos_subidos) > 1) {
        // Guarda la ruta completa del primero y solo el nombre de los demás separados por "|" para caber en varchar(255)
        $primera = $carpeta_rel . array_shift($archivos_subidos);
        $foto_bd = $primera . '|' . implode('|', $archivos_subidos);
    } else {
        $foto_bd = null;
    }
    
    // Transacción BD
    try {
        $db->beginTransaction();

        $sqlHistorial = "INSERT INTO historial_duales (equipo_dual_id, accion_mantenimiento, responsable, evidencia_foto, comentarios_a, comentarios_b, numero_ot) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmtH = $db->prepare($sqlHistorial);
        $stmtH->execute([$id_equipo, $accion, $responsable, $foto_bd, $comentarios_a, $comentarios_b, $numero_ot]);

        $stmtU_A = $db->prepare("UPDATE equipos_duales SET estado_a = ? WHERE id = ?");
        $stmtU_A->execute([$estado_a, $id_equipo]);
        
        $stmtU_B = $db->prepare("UPDATE equipos_duales SET estado_b = ? WHERE id = ?");
        $stmtU_B->execute([$estado_b, $id_equipo]);

        $db->commit();
        mostrarAlerta('exito', 'Mantenimiento registrado', "equipos.php?id_area=$area_id");

    } catch (Exception $e) {
        $db->rollBack();
        foreach ($rutas_fisicas_subidas as $rf) {
            if (is_file($rf)) @unlink($rf);
        }
        mostrarAlerta('error', 'Error interno: ' . addslashes($e->getMessage()));
    }
}
?>