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
                alert('ERROR: Ya se realizó el registro para el horario de las $hora_mostrar. ¡No se puede sobreescribir!');
                window.location.href = 'menu.php';
              </script>";
        exit(); 
    }

    // VALIDACIÓN ESPECIAL PARA GAS: Solo a las 7 AM y 7 PM
    if (isset($_POST['control_gas']) && $_POST['control_gas'] !== '') {
        if ($hora_entera != 7 && $hora_entera != 19) {
            echo "<script>
                    alert('ERROR: El gas solo se puede registrar a las 7:00 AM o 7:00 PM.');
                    window.history.back();
                  </script>";
            exit();
        }
        
        // Verificar si ya hay gas registrado hoy
        $sql_check_gas = "SELECT COUNT(*) FROM registros 
                          WHERE caldera = :caldera 
                          AND fecha = :fecha 
                          AND control_gas IS NOT NULL
                          AND (HOUR(hora) = 7 OR HOUR(hora) = 19)";
        
        $stmt_check_gas = $db->prepare($sql_check_gas);
        $stmt_check_gas->execute([
            ':caldera' => $caldera,
            ':fecha' => $fecha
        ]);
        
        $check_gas = $stmt_check_gas->fetchColumn();
        
        if ($check_gas > 0) {
            echo "<script>
                    alert('ERROR: Ya se registró el gas hoy. No puede sobreescribirse hasta después de 12 horas.');
                    window.location.href = 'menu.php';
                  </script>";
            exit();
        }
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
        control_gas,
        verif_flama, verif_fugas, verif_alarmas
    ) VALUES (
        :nom, :cal, :fec, :hor, :pre, 
        :n_cal, :n_con, :t_agu, 
        :sdd, :ph, :dur, :con, :oxi,
        :c_gas,
        :v_fla, :v_fug, :v_ala
    )";

    $stmt = $db->prepare($sql);
    
    function checkValueText($post_val, $is_fo) {
        if ($is_fo) return 'F.O.';
        if (!isset($post_val) || $post_val === '') return null;
        return $post_val;
    }

    function checkValueFloat($post_val, $is_fo) {
        if ($is_fo) return null; 
        if (!isset($post_val) || $post_val === '') return null;
        return floatval($post_val);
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
        ':c_gas' => checkValueFloat($_POST['control_gas'] ?? '', $is_fo),
        ':v_fla' => $is_fo ? 'F.O.' : ($_POST['verif_flama'] ?? ''),
        ':v_fug' => $is_fo ? 'F.O.' : ($_POST['verif_fugas'] ?? ''),
        ':v_ala' => $is_fo ? 'F.O.' : ($_POST['verif_alarmas'] ?? '')
    ]);

    if($exito) {
        // CALCULAR CONSUMO DE GAS (7 AM - 7 PM y 7 PM - 7 AM)
        if (($hora_entera == 19) && isset($_POST['control_gas']) && $_POST['control_gas'] !== '') {
            $lectura_actual = floatval($_POST['control_gas']);
            
            // Buscar lectura de las 7 AM del mismo día
            $query_lectura_inicial = $db->prepare("
                SELECT id, control_gas FROM registros 
                WHERE caldera = ? AND fecha = ? 
                AND hora >= '07:00:00' AND hora <= '08:59:59'
                AND control_gas IS NOT NULL
                ORDER BY id DESC LIMIT 1
            ");
            $query_lectura_inicial->execute([$caldera, $fecha]);
            $registro_inicial = $query_lectura_inicial->fetch(PDO::FETCH_ASSOC);
            
            if ($registro_inicial) {
                $lectura_inicial = floatval($registro_inicial['control_gas']);
                $consumo = $lectura_actual - $lectura_inicial;
                
                // Actualizar ambos registros con el consumo
                $db->prepare("UPDATE registros SET consumo_gas = ? WHERE id = ?")->execute([$consumo, $registro_inicial['id']]);
                $db->prepare("UPDATE registros SET consumo_gas = ? WHERE id = (SELECT MAX(id) FROM registros WHERE caldera = ? AND fecha = ? AND hora >= '19:00:00' AND hora <= '20:59:59')")->execute([$consumo, $caldera, $fecha]);
            }
        }
        
        // Calcular consumo de noche (7 PM del día anterior a 7 AM del día actual)
        if (($hora_entera == 7) && isset($_POST['control_gas']) && $_POST['control_gas'] !== '') {
            $lectura_actual = floatval($_POST['control_gas']);
            $fecha_ayer = date('Y-m-d', strtotime('-1 day'));
            
            // Buscar lectura de las 7 PM del día anterior
            $query_lectura_inicial = $db->prepare("
                SELECT id, control_gas FROM registros 
                WHERE caldera = ? AND fecha = ? 
                AND hora >= '19:00:00' AND hora <= '20:59:59'
                AND control_gas IS NOT NULL
                ORDER BY id DESC LIMIT 1
            ");
            $query_lectura_inicial->execute([$caldera, $fecha_ayer]);
            $registro_inicial = $query_lectura_inicial->fetch(PDO::FETCH_ASSOC);
            
            if ($registro_inicial) {
                $lectura_inicial = floatval($registro_inicial['control_gas']);
                $consumo = $lectura_actual - $lectura_inicial;
                
                // Actualizar ambos registros con el consumo
                $db->prepare("UPDATE registros SET consumo_gas = ? WHERE id = ?")->execute([$consumo, $registro_inicial['id']]);
                $db->prepare("UPDATE registros SET consumo_gas = ? WHERE id = (SELECT MAX(id) FROM registros WHERE caldera = ? AND fecha = ? AND hora >= '07:00:00' AND hora <= '08:59:59')")->execute([$consumo, $caldera, $fecha]);
            }
        }

        $webhook_url = "htt";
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