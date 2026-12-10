<?php
session_start();
include("../db.php");

// Lista de columnas que se pueden editar
$columnas_permitidas = ['accion_mantenimiento', 'fecha_compromiso', 'responsable', 'numero_ot'];

if (isset($_POST['registros']) && is_array($_POST['registros'])) {
    
    try {
        $db->beginTransaction();

        foreach ($_POST['registros'] as $id => $campos) {
            $id_historial = intval($id);
            if ($id_historial <= 0) continue;

            foreach ($campos as $campo => $valor) {
                // Doble verificación: el campo debe estar en nuestra lista blanca
                if (in_array($campo, $columnas_permitidas)) {
                    $val_limpio = trim((string)$valor);
                    if ($campo === 'fecha_compromiso' && ($val_limpio === '' || $val_limpio === '0000-00-00')) {
                        $val_limpio = null;
                    }
                    $stmt = $db->prepare("UPDATE historial_duales SET `$campo` = ? WHERE id = ?");
                    $stmt->execute([$val_limpio, $id_historial]);
                }
            }
        }

        $db->commit();
        echo "ok"; // Respuesta simple para el fetch

    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500); // Error de servidor
        echo "Error de BD: " . $e->getMessage();
    }
} else {
    http_response_code(400); // Bad Request
    echo "Faltan datos o el formato es incorrecto.";
}
?>