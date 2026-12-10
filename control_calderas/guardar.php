<?php
session_start();
date_default_timezone_set('America/Mexico_City'); 

include("../db.php");

if (!isset($_SESSION['nomina'])) { 
    header("Location: ../index.php"); 
    exit(); 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $caldera = $_POST['caldera'];
    $ahora_c = get_fecha_hora_centro();
    $hoy_str = $ahora_c->format('Y-m-d');
    $fecha_cambio_4h = '2026-11-30';

    // Permiso exclusivo para nómina 3732 de subir registros extemporáneos (fecha/hora faltante)
    $puede_extemporaneo = ((string)$_SESSION['nomina'] === '3732');
    $es_captura_extemporanea = ($puede_extemporaneo && isset($_POST['modo_extemporaneo']) && $_POST['modo_extemporaneo'] === '1');

    if ($es_captura_extemporanea) {
        $fecha_post = trim((string)($_POST['fecha'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_post) && $fecha_post <= $hoy_str) {
            $fecha = $fecha_post;
        } else {
            echo "<script src='../alertas.js'></script><script>error('La fecha seleccionada no es válida o es futura.'); setTimeout(() => { window.history.back(); }, 2000);</script>";
            exit();
        }

        $hora_post = trim((string)($_POST['hora'] ?? ''));
        if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $hora_post)) {
            $hora_registro = (strlen($hora_post) === 5) ? ($hora_post . ':00') : $hora_post;
            $hora_entera = (int)substr($hora_registro, 0, 2);
            if ($hora_entera < 0 || $hora_entera > 23) {
                echo "<script src='../alertas.js'></script><script>error('La hora seleccionada no es válida.'); setTimeout(() => { window.history.back(); }, 2000);</script>";
                exit();
            }
        } else {
            echo "<script src='../alertas.js'></script><script>error('Debes indicar una hora válida para la captura extemporánea.'); setTimeout(() => { window.history.back(); }, 2000);</script>";
            exit();
        }
    } else {
        // Para todos los demás usuarios (o 3732 en modo normal): siempre fecha y hora actual del Centro
        $fecha = $hoy_str;
        $hora_registro = $ahora_c->format('H:i:s');
        $hora_entera = (int)$ahora_c->format('H');
    }

    // Esquema de bloques: cada 4 horas a partir del 2026-12-07, cada 2 horas para fechas anteriores
    $es_esquema_4h = ($fecha >= $fecha_cambio_4h);
    $intervalo_horas = $es_esquema_4h ? 4 : 2;
    $inicio_bloque = (int)(floor($hora_entera / $intervalo_horas) * $intervalo_horas);
    
    $inicio_fmt = str_pad($inicio_bloque, 2, "0", STR_PAD_LEFT) . ":00:00";
    $fin_fmt = str_pad($inicio_bloque + $intervalo_horas - 1, 2, "0", STR_PAD_LEFT) . ":59:59";

    // LA MAGIA 1: Agregamos "AND presion IS NOT NULL AND presion != ''" 
    // Para que ignore completamente el registro del gas y deje guardar la caldera en su bloque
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
        echo "<script src='../alertas.js'></script><script>error('Ya se realizó el registro para el bloque de las $hora_mostrar ($fecha). ¡No se puede sobreescribir!'); setTimeout(() => { window.location.href = 'menu.php'; }, 2500);</script>";
        exit(); 
    }

    $is_fo = (isset($_POST['fuera_operacion']) && $_POST['fuera_operacion'] == '1');

    // Todos los datos operativos son obligatorios si no está Fuera de Operación
    if (!$is_fo) {
        $campos_obligatorios = ['presion', 'nivel_caldera', 'nivel_condensados', 'temp_agua', 'sdd', 'ph', 'dureza', 'conductividad', 'oxigeno'];
        foreach ($campos_obligatorios as $campo_req) {
            if (!isset($_POST[$campo_req]) || trim((string)$_POST[$campo_req]) === '') {
                echo "<script src='../alertas.js'></script><script>error('Todos los parámetros de la caldera son obligatorios.'); setTimeout(() => { window.history.back(); }, 2000);</script>";
                exit();
            }
        }
    }

    // Verificaciones de turno obligatorias:
    // Esquema 4h: bloques 00:00-03:59 y 12:00-15:59 | Esquema 2h anterior: 02:00-03:59 y 14:00-15:59
    $es_ventana_verif = $es_esquema_4h
        ? (($hora_entera >= 0 && $hora_entera <= 3) || ($hora_entera >= 12 && $hora_entera <= 15))
        : (($hora_entera >= 2 && $hora_entera <= 3) || ($hora_entera >= 14 && $hora_entera <= 15));

    if (!$is_fo && $es_ventana_verif) {
        if (empty($_POST['verif_flama']) || empty($_POST['verif_fugas']) || empty($_POST['verif_alarmas'])) {
            $hora_txt = str_pad($inicio_bloque, 2, "0", STR_PAD_LEFT) . ":00";
            echo "<script src='../alertas.js'></script><script>error('Es obligatorio llenar la Verificación de Turno para el bloque de las $hora_txt.'); setTimeout(() => { window.history.back(); }, 2000);</script>";
            exit();
        }
    }

    // Purgas obligatorias: en esquema 4h en todos los bloques; en esquema 2h anterior solo en 0, 4, 8, 12, 16, 20
    $es_hora_purga = $es_esquema_4h ? true : in_array($hora_entera, [0, 4, 8, 12, 16, 20]);
    if (!$is_fo && $es_hora_purga) {
        if (empty($_POST['purga_realizada'])) {
            $hora_txt = str_pad($inicio_bloque, 2, "0", STR_PAD_LEFT) . ":00";
            echo "<script src='../alertas.js'></script><script>error('Es obligatorio indicar si se realizó la purga para el horario de las $hora_txt.'); setTimeout(() => { window.history.back(); }, 2000);</script>";
            exit();
        }
    }

    $sql = "INSERT INTO registros (
        nomina, caldera, fecha, hora, presion, 
        nivel_caldera, nivel_condensados, temp_agua, 
        sdd, ph, dureza, conductividad, oxigeno,
        verif_flama, verif_fugas, verif_alarmas,
        purga_realizada
    ) VALUES (
        :nom, :cal, :fec, :hor, :pre, 
        :n_cal, :n_con, :t_agu, 
        :sdd, :ph, :dur, :con, :oxi,
        :v_fla, :v_fug, :v_ala,
        :p_rea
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
        ':hor'   => $hora_registro, 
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
        ':v_ala' => $is_fo ? 'F.O.' : ($_POST['verif_alarmas'] ?? ''),
        ':p_rea' => $is_fo ? 'F.O.' : ($_POST['purga_realizada'] ?? null)
    ]);

    if($exito) {
        $webhook_url = "https://progelmexico.webhook.office.com/webhookb2/e93cb990-9930-4401-bfec-20dd272dfa02@28a9eec6-7db5-4994-a8e1-6ca14948f6b7/IncomingWebhook/80dc04b928ab4ce3a5b05e01939df088/a1bc6bce-f135-4cf5-bf06-73caa1622f11/V2ZmQJ0PwyEs8DmL8ISmVTyQJxa_ALoz-XaiHSjDDjCzw1";
        $operador = $_SESSION['nombre_usuario'] ?? $_SESSION['nomina'];
        $estado = $is_fo ? "FUERA DE OPERACIÓN ❌" : "OPERANDO NORMAL ✅";
        if ($es_captura_extemporanea) {
            $estado .= " (Captura extemporánea)";
        }
        $color_tarjeta = $is_fo ? "E74C3C" : "009688";
        $fecha_dt_msg = DateTime::createFromFormat('Y-m-d', $fecha);
        $fecha_msg = $fecha_dt_msg ? $fecha_dt_msg->format('d/m/Y') : $fecha;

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
                        ["name" => "Fecha:", "value" => $fecha_msg],
                        ["name" => "Hora de captura:", "value" => substr($hora_registro, 0, 5)]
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
        echo "<script src='../alertas.js'></script><script>error('Error en la base de datos: " . str_replace("'", "\"", $error_db[2]) . "'); setTimeout(() => { window.history.back(); }, 2000);</script>";
    }
}
?>
