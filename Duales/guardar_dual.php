<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../db.php';
require_once '../config.php'; 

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
        
    // Guardado de foto
    if (isset($_FILES['evidencia_foto']) && $_FILES['evidencia_foto']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['evidencia_foto']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
            $carpeta_destino = NAS_DUALES . "$folderArea/$folderEquipo/$folderMes/$folderDia/";
            if (!file_exists($carpeta_destino)) mkdir($carpeta_destino, 0777, true);
            $nombre_foto = 'evidencia_' . time() . '.' . $ext;
            $rutaArchivo = $carpeta_destino . $nombre_foto;
            move_uploaded_file($_FILES['evidencia_foto']['tmp_name'], $rutaArchivo);
            $foto_bd = "$folderArea/$folderEquipo/$folderMes/$folderDia/$nombre_foto";
        }
    } else { $foto_bd = null; }
    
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
        if ($rutaArchivo && is_file($rutaArchivo)) @unlink($rutaArchivo);
        mostrarAlerta('error', 'Error interno: ' . addslashes($e->getMessage()));
    }
}
?>