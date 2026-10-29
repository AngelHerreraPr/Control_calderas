<?php
session_start();
if (!isset($_SESSION['nomina'])) { header("Location: index.php"); exit(); }
include("../db.php");

$id_equipo = isset($_GET['id_equipo']) ? intval($_GET['id_equipo']) : 0;
try {
    $stmt = $db->prepare("SELECT * FROM equipos_duales WHERE id = ?");
    $stmt->execute([$id_equipo]);
    $equipo = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$equipo) die("<h3>⚠️ Equipo no encontrado.</h3>");
} catch (Exception $e) { die("Error en la BD: " . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registrar Revisión</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #eef2f5; padding: 20px; color: #333; }
        .form-card { max-width: 600px; margin: 2rem auto; background: white; border-radius: 15px; padding: 30px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-top: 5px solid #19355C; }
        .header-area { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 15px; }
        h2 { color: #19355C; font-size: 20px; margin: 0; }
        .btn-cancelar { background: #6c757d; color: white; text-decoration: none; padding: 8px 15px; border-radius: 5px; font-weight: bold; font-size: 14px; }
        .info-equipo { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #19355C; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; color: #555; font-size: 14px; }
        input[type="text"], select, textarea, input[type="file"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-family: inherit; }
        .btn-submit { background: #28a745; color: white; width: 100%; padding: 12px; border: none; border-radius: 6px; font-weight: bold; font-size: 16px; cursor: pointer; transition: 0.2s; margin-top: 10px; }
        .btn-submit:hover { background: #218838; }
        .mensaje_descarga { display: none; color: #28a745; font-size: 12px; font-weight: bold; margin-top: 5px; }
        #mensaje_borrador { display: none; background: #fff3cd; color: #856404; padding: 10px; border-radius: 5px; font-size: 13px; font-weight: bold; margin-bottom: 15px; border: 1px solid #ffeeba; }
    </style>
</head>
<body>

    <div class="form-card">
        <div class="header-area">
            <h2>📝 Registrar Revisión</h2>
            <a href="equipos.php?id_area=<?= $equipo['area_id'] ?>" class="btn-cancelar" onclick="limpiarBorrador()">Cancelar</a>
        </div>
        <div class="info-equipo">
            <strong>Equipo Dual:</strong> <span id="nombre_equipo_txt"><?= htmlspecialchars($equipo['nombre_grupo']) ?></span><br>
            <span style="font-size: 14px; color: #666;">A: <?= htmlspecialchars($equipo['equipo_a']) ?> | B: <?= htmlspecialchars($equipo['equipo_b']) ?></span>
        </div>
        <div id="mensaje_borrador">🔄 Hemos recuperado tu información sin guardar.</div>

        <form id="formRegistro" action="guardar_dual.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id_equipo" value="<?= $equipo['id'] ?>">
            <input type="hidden" name="area_id" value="<?= $equipo['area_id'] ?>">
            
            <div class="form-group">
                <label>Responsable:</label>
                <input type="text" name="responsable" id="f_responsable" value="<?= htmlspecialchars($_SESSION['nombre_usuario']) ?>" required>
            </div>

            <!-- SECCIÓN EQUIPO A CON SU PROPIA FOTO -->
            <div class="form-group" style="background: #e9ecef; padding: 15px; border-radius: 8px;">
                <label style="color:#19355C;">Estado Equipo A (<?= htmlspecialchars($equipo['equipo_a']) ?>):</label>
                <select name="estado_a" id="f_estado_a" required>
                    <option value="Verde">🟢 Operativo</option>
                    <option value="Amarillo">🟡 En Revisión</option>
                    <option value="Rojo">🔴 Falla</option>
                </select>
                <textarea name="comentarios_a" id="f_com_a" rows="2" placeholder="Observaciones para Equipo A..." style="margin-top: 10px;"></textarea>
                
                <label style="margin-top: 10px; font-size: 12px; color: #19355C;">📸 Evidencia Equipo A (Opcional):</label>
                <input type="file" name="foto_a" id="f_foto_a" accept="image/*" capture="environment">
                <div class="mensaje_descarga" id="msg_desc_a">✔️ ¡Copia de seguridad guardada en la tablet!</div>
            </div>

        
            <div class="form-group" style="background: #e9ecef; padding: 15px; border-radius: 8px;">
                <label style="color:#19355C;">Estado Equipo B (<?= htmlspecialchars($equipo['equipo_b']) ?>):</label>
                <select name="estado_b" id="f_estado_b" required>
                    <option value="Verde">🟢 Operativo</option>
                    <option value="Amarillo">🟡 En Revisión</option>
                    <option value="Rojo">🔴 Falla</option>
                </select>
                <textarea name="comentarios_b" id="f_com_b" rows="2" placeholder="Observaciones para Equipo B..." style="margin-top: 10px;"></textarea>
                
                <label style="margin-top: 10px; font-size: 12px; color: #19355C;">📸 Evidencia Equipo B (Opcional):</label>
                <input type="file" name="foto_b" id="f_foto_b" accept="image/*" capture="environment">
                <div class="mensaje_descarga" id="msg_desc_b">✔️ ¡Copia de seguridad guardada en la tablet!</div>
            </div>

            <div class="form-group">
                <label>Número de Solicitud/OT (Opcional):</label>
                <input type="text" name="numero_ot" id="f_ot" placeholder="Ej: SOL-2026-001">
            </div>

            <button type="submit" id="btnGuardar" class="btn-submit">Guardar Revisión</button>
        </form>
    </div>

    <script>
        const keyBorrador = 'borrador_dual_v3_' + <?= $equipo['id'] ?>;
        const inputs = ['f_responsable', 'f_estado_a', 'f_com_a', 'f_estado_b', 'f_com_b', 'f_ot'];

        // Guardado LocalStorage
        function guardarBorradorLocal() {
            let datos = {};
            inputs.forEach(id => { datos[id] = document.getElementById(id).value; });
            localStorage.setItem(keyBorrador, JSON.stringify(datos));
        }

        // Recuperación de Borrador
        document.addEventListener('DOMContentLoaded', () => {
            const borrador = localStorage.getItem(keyBorrador);
            if (borrador) {
                const datos = JSON.parse(borrador);
                let hayDatos = false;
                inputs.forEach(id => { 
                    if(datos[id]) { 
                        document.getElementById(id).value = datos[id]; 
                        if(datos[id] !== '' && (id === 'f_com_a' || id === 'f_com_b' || id === 'f_ot')) hayDatos = true;
                    }
                });
                if(hayDatos) document.getElementById('mensaje_borrador').style.display = 'block';
            }
        });

        inputs.forEach(id => {
            document.getElementById(id).addEventListener('input', guardarBorradorLocal);
            document.getElementById(id).addEventListener('change', guardarBorradorLocal);
        });

        function limpiarBorrador() { localStorage.removeItem(keyBorrador); }

        // Protección sin internet
        document.getElementById('formRegistro').addEventListener('submit', function(e) {
            if (!navigator.onLine) {
                e.preventDefault(); 
                Swal.fire({ icon: 'warning', title: 'Se perdió la conexión', text: 'Tus datos están respaldados. Ve a una zona con señal y reintenta.', confirmButtonColor: '#19355C' });
                return false;
            }
            limpiarBorrador();
            let btn = document.getElementById('btnGuardar');
            btn.innerHTML = '⏳ Guardando...';
            btn.style.backgroundColor = '#6c757d';
            btn.disabled = true;
        });

        // Configurar la descarga local de fotos para ambos campos
        function configurarFoto(inputId, msgId, prefijo) {
            document.getElementById(inputId).addEventListener('change', function(e) {
                if (e.target.files[0]) {
                    let url = URL.createObjectURL(e.target.files[0]);
                    let nombreEq = document.getElementById('nombre_equipo_txt').innerText.replace(/[^a-zA-Z0-9]/g, '_');
                    let nombreArchivo = 'Backup_' + prefijo + '_' + nombreEq + '.jpg';
                    let a = document.createElement('a'); a.href = url; a.download = nombreArchivo;
                    document.body.appendChild(a); a.click(); document.body.removeChild(a); URL.revokeObjectURL(url);
                    document.getElementById(msgId).style.display = 'block';
                }
            });
        }
        
        configurarFoto('f_foto_a', 'msg_desc_a', 'Eq_A');
        configurarFoto('f_foto_b', 'msg_desc_b', 'Eq_B');
    </script>
</body>
</html>