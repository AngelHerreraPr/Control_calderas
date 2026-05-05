<?php
session_start();

date_default_timezone_set('America/Mazatlan'); 

include("../db.php");

if (!isset($_SESSION['nomina'])) { 
    header("Location: index.php"); 
    exit(); 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $caldera = $_POST['caldera'];
    $fecha = date('Y-m-d');
    
    $hora_entera = (int)date('H'); 
    $inicio_bloque = (floor($hora_entera / 2) * 2); 
    
    $inicio_fmt = str_pad($inicio_bloque, 2, "0", STR_PAD_LEFT) . ":00:00";
    $fin_fmt = str_pad($inicio_bloque + 1, 2, "0", STR_PAD_LEFT) . ":59:59";

    $sql_check = "SELECT COUNT(*) FROM registros 
                  WHERE caldera = :caldera 
                  AND fecha = :fecha 
                  AND hora >= :inicio AND hora <= :fin";
                  
    $stmt_check = $db->prepare($sql_check);
    $stmt_check->execute([
        ':caldera' => $caldera,
        ':fecha' => $fecha,
        ':inicio' => $inicio_fmt,
        ':fin' => $fin_fmt
    ]);
    
    $check = $stmt_check->fetchColumn();

    if ($check > 0) {
        $hora_mostrar = str_pad($inicio_bloque, 2, "0", STR_PAD_LEFT) . ":00";
        echo "<script>
                alert('ERROR: Ya se realizó el registro de esta caldera para el horario de las $hora_mostrar. ¡No se puede sobreescribir!');
                window.location.href = 'menu.php';
              </script>";
        exit(); 
    }

    $is_fo = (isset($_POST['fuera_operacion']) && $_POST['fuera_operacion'] == '1');

    // =========================================================
    // CANDADO PHP: BLOQUEO ESTRICTO POR BLOQUES DE 2 HORAS
    // Esto asegura que de 14:00 a 15:59 y de 02:00 a 03:59 sea obligatorio
    // =========================================================
    if (!$is_fo && ($inicio_bloque == 2 || $inicio_bloque == 14)) {
        if (empty($_POST['verif_flama']) || empty($_POST['verif_fugas']) || empty($_POST['verif_alarmas'])) {
            $hora_txt = str_pad($inicio_bloque, 2, "0", STR_PAD_LEFT) . ":00";
            echo "<script>
                    alert('ERROR DE CAPTURA: Es obligatorio llenar la Verificación de Mitad de Turno (Flama, Fugas y Alarmas) para el bloque de las $hora_txt.');
                    window.history.back();
                  </script>";
            exit();
        }
    }
    // =========================================================

    $sql = "INSERT INTO registros (
        nomina, caldera, fecha, hora, presion, 
        nivel_caldera, nivel_condensados, temp_agua, 
        sdd, ph, dureza, conductividad, oxigeno,
        verif_flama, verif_fugas, verif_alarmas
    ) VALUES (
        :nom, :cal, :fec, :hor, :pre, 
        :n_cal, :n_con, :t_agu, 
        :sdd, :ph, :dur, :con, :oxi,
        :v_fla, :v_fug, :v_ala
    )";

    $stmt = $db->prepare($sql);
    
    function checkNumber($post_val, $is_fo) {
        if ($is_fo) return null;
        if (!isset($post_val) || $post_val === '') return null;
        return floatval($post_val);
    }

    $exito = $stmt->execute([
        ':nom'   => $_SESSION['nomina'],
        ':cal'   => $caldera,
        ':fec'   => $fecha, 
        ':hor'   => date('H:i:s'), 
        
        ':pre'   => checkNumber($_POST['presion'] ?? '', $is_fo),
        ':n_cal' => checkNumber($_POST['nivel_caldera'] ?? '', $is_fo),
        ':n_con' => checkNumber($_POST['nivel_condensados'] ?? '', $is_fo),
        ':t_agu' => checkNumber($_POST['temp_agua'] ?? '', $is_fo),
        ':sdd'   => checkNumber($_POST['sdd'] ?? '', $is_fo),
        ':ph'    => checkNumber($_POST['ph'] ?? '', $is_fo),
        ':dur'   => checkNumber($_POST['dureza'] ?? '', $is_fo),
        ':con'   => checkNumber($_POST['conductividad'] ?? '', $is_fo),
        ':oxi'   => checkNumber($_POST['oxigeno'] ?? '', $is_fo),

        ':v_fla' => $is_fo ? 'F.O.' : ($_POST['verif_flama'] ?? ''),
        ':v_fug' => $is_fo ? 'F.O.' : ($_POST['verif_fugas'] ?? ''),
        ':v_ala' => $is_fo ? 'F.O.' : ($_POST['verif_alarmas'] ?? '')
    ]);

    if($exito) {
        $webhook_url = "https://progelmexic.webhook.office.com/webhookb2/e93cb990-9930-4401-bfec-20dd272dfa02@28a9eec6-7db5-4994-a8e1-6ca14948f6b7/IncomingWebhook/80dc04b928ab4ce3a5b05e01939df088/a1bc6bce-f135-4cf5-bf06-73caa1622f11/V2ZmQJ0PwyEs8DmL8ISmVTyQJxa_ALoz-XaiHSjDDjCzw1";

        $operador = $_SESSION['nombre_usuario'] ?? $_SESSION['nomina'];
        $estado = $is_fo ? "FUERA DE OPERACIÓN ❌" : "OPERANDO NORMAL ✅";
        
        $color_tarjeta = $is_fo ? "E74C3C" : "009688"; 

        $mensaje_teams = [
            "@type" => "MessageCard",
            "@context" => "http://schema.org/extensions",
            "themeColor" => $color_tarjeta,
            "summary" => "Registro de Bitácora - " . $caldera,
            "title" => "📋 Actualización de Bitácora",
            "sections" => [
                [
                    "activityTitle" => "🏭 **" . $caldera . "**",
                    "activitySubtitle" => "👤 Registrado por: **" . $operador . "**",
                    "facts" => [
                        ["name" => "Estatus del Equipo:", "value" => $estado],
                        ["name" => "Fecha:", "value" => date('d/m/Y')],
                        ["name" => "Hora de captura:", "value" => date('H:i')]
                    ],
                    "markdown" => true
                ]
            ]
        ];

        $json_payload = json_encode($mensaje_teams);

        $opciones = [
            'http' => [
                'header'  => "Content-type: application/json\r\n",
                'method'  => 'POST',
                'content' => $json_payload
            ]
        ];
        $contexto = stream_context_create($opciones);
        @file_get_contents($webhook_url, false, $contexto); 

        header("Location: menu.php?res=ok");
    } else {
        echo "<script>alert('Error al guardar el registro en MySQL.'); window.history.back();</script>";
    }
}
?>