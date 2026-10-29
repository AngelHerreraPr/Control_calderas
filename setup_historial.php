<?php
include 'db.php';

try {
    // Crear tabla si no existe
    $sql = "CREATE TABLE IF NOT EXISTS historial_duales (
        id INT AUTO_INCREMENT PRIMARY KEY,
        equipo_dual_id INT NOT NULL,
        componente VARCHAR(50) NOT NULL,
        status_general VARCHAR(50) NOT NULL,
        accion_mantenimiento TEXT NOT NULL,
        responsable VARCHAR(100) NOT NULL,
        evidencia_foto VARCHAR(255),
        comentarios TEXT,
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (equipo_dual_id) REFERENCES equipos_duales(id) ON DELETE CASCADE
    )";
    
    $db->exec($sql);
    
    // Verificar que la tabla fue creada
    $check = $db->query("SHOW TABLES LIKE 'historial_duales'")->fetch();
    
    if ($check) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => '✅ Tabla historial_duales creada correctamente'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => '❌ Error al crear la tabla'
        ]);
    }
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => '❌ Error: ' . $e->getMessage()
    ]);
}
?>
