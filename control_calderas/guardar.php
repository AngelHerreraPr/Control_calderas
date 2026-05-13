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

    // LA MAGIA 1: Agregamos "AND presion IS NOT NULL AND presion != ''" 
    // Para que ignore completamente el registro del gas y te deje guardar tu caldera a las 6
    $sql_check = "SELECT COUNT(*) FROM registros 
                  WHERE caldera = :caldera 
                  AND fecha = :fecha 
                  AND hora >= :inicio AND hora <= :fin
                  AND presion IS NOT NULL AND presion != ''";
                  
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
                alert('ERROR: Ya se realizó el registro normal para el horario de las $hora_mostrar. ¡No se puede sobreescribir!');
                window.location.href = 'menu.php';
              </script>";
        exit(); 
    }

    $is_fo = (isset($_POST['fuera_operacion']) && $_POST['fuera_operacion'] == '1');

    // Verificaciones obligatorias solo entre 2-3:59 AM y 14-15:59 (2PM-3:59PM)
    if (!$is_fo && (($hora_entera >= 2 && $hora_entera <= 3) || ($hora_entera >= 14 && $hora_entera <= 15))) {
        if (empty($_POST['verif_flama']) || empty($_POST['verif_fugas']) || empty($_POST['verif_alarmas'])) {
            $hora_txt = str_pad($hora_entera, 2, "0", STR_PAD_LEFT) . ":00";
            echo "<script>
                    alert('ERROR DE CAPTURA: Es obligatorio llenar la Verificación de Turno para las $hora_txt.');
                    window.history.back();
                  </script>";
            exit();
        }
    }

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
    
    function checkValueText($post_val, $is_fo) {
        if ($is_fo) return 'F.O.';
        if (!isset($post_val) || $post_val === '') return null;
        return $post_val;
    }

    $exito = $stmt->execute([
        ':nom'   => $_SESSION['nomina'],
        ':cal'   => $caldera,
        ':fec'   => $fecha, 
        ':hor'   => date('H:i:s'), 
        ':pre'   => checkValueText($_POST['presion'] ?? '', $is_fo),
        ':n_cal' => checkValueText($_POST['nivel_caldera'] ?? '', $is_fo),
        ':n_con' => checkValueText($_POST['nivel_condensados'] ?? '', $is_fo),
        ':t_agu' => checkValueText($_POST['temp_agua'] ?? '', $is_fo),
        ':sdd'   => checkValueText($_POST['sdd'] ?? '', $is_fo),
        ':ph'    => checkValueText($_POST['ph'] ?? '', $is_fo),
        ':dur'   => checkValueText($_POST['dureza'] ?? '', $is_fo),
        ':con'   => checkValueText($_POST['conductividad'] ?? '', $is_fo),
        ':oxi'   => checkValueText($_POST['oxigeno'] ?? '', $is_fo),
        ':v_fla' => $is_fo ? 'F.O.' : ($_POST['verif_flama'] ?? ''),
        ':v_fug' => $is_fo ? 'F.O.' : ($_POST['verif_fugas'] ?? ''),
        ':v_ala' => $is_fo ? 'F.O.' : ($_POST['verif_alarmas'] ?? '')
    ]);

    if($exito) {
        $webhook_url = "htt"; // TEAMS WEBHOOK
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

        $opciones = [
            'http' => [
                'header'  => "Content-type: application/json\r\n",
                'method'  => 'POST',
                'content' => json_encode($mensaje_teams)
            ]
        ];
        @file_get_contents($webhook_url, false, stream_context_create($opciones)); 

        header("Location: menu.php?res=ok");
    } else {
        $error_db = $stmt->errorInfo();
        echo "<script>alert('Error MySQL: " . str_replace("'", "\"", $error_db[2]) . "'); window.history.back();</script>";
    }
}
?>