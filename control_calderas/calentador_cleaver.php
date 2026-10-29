<?php
// 1. Iniciamos sesión para jalar la nómina del operador
session_start();

// 2. Conexión limpia saliendo una carpeta atrás hacia db.php
include '../db.php'; 

// Si no hay sesión iniciada, lo mandamos al login principal
if (!isset($_SESSION['nomina'])) {
    header("Location: ../index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro Calentador Cleaver Brooks</title>
    <link rel="stylesheet" href="../estilos_globales.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #eef2f5; padding: 20px; font-family: 'Segoe UI', sans-serif; }
        .contenedor-registro {
            max-width: 800px;
            margin: 40px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .grid-form { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px; }
        .form-group label { font-weight: bold; display: block; margin-bottom: 5px; color: #19355C; }
        .form-group input { width: 100%; padding: 10px; border-radius: 4px; border: 1px solid #ccc; box-sizing: border-box; }
        .btn-guardar { margin-top: 25px; background-color: #28a745; color: white; padding: 12px 20px; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; width: 100%; font-weight: bold; transition: 0.3s; }
        .btn-guardar:hover { background-color: #218838; }
        
        .btn-regresar {
            display: inline-block;
            margin-bottom: 20px;
            background-color: #6c757d;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .btn-regresar:hover { background-color: #5a6268; }
        .input-readonly { background-color: #e9ecef !important; color: #666; cursor: not-allowed; }

        .btn-fo {
            width: 100%;
            padding: 15px;
            background: #f39c12;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-bottom: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: 0.2s;
        }
        .btn-fo:active {
            transform: scale(0.98);
            background: #e67e22;
        }
    </style>
</head>
<body>

    <div class="contenedor-registro">
        
        <a href="menu.php" class="btn-regresar"><i class="fas fa-arrow-left"></i> Regresar al Menú</a>
        
        <h1><i class="fas fa-water"></i> Calentador Cleaver Brooks CB400-300</h1>
        <p style="color: #666;">Ingresa los parámetros químicos y operativos de control diario.</p>

        <button type="button" class="btn-fo" onclick="setFueraDeOperacion()">MARCAR COMO FUERA DE OPERACIÓN</button>

        <div class="card-section">
            <form action="guardar_calentadores.php" method="POST" id="formRegistro">
                
                <input type="hidden" name="fuera_operacion" id="fo_flag" value="0">
                <input type="hidden" name="equipo" value="CALENTADOR CLEAVER BROOKS CB400-300">

                <div class="form-group" style="margin-bottom: 20px;">
                    <label>Nómina del Operador:</label>
                    <input type="text" name="nomina" value="<?php echo htmlspecialchars($_SESSION['nomina']); ?>" class="input-readonly" readonly required>
                </div>

                <div class="grid-form">
                    <div class="form-group">
                        <label>Presión de Trabajo (kg/cm²) [Ref: 2]:</label>
                        <input type="number" step="0.01" name="presion_trabajo" required>
                    </div>
                    <div class="form-group">
                        <label>Temperatura del agua (°C) [Ref: 100]:</label>
                        <input type="number" step="0.01" name="temperatura" required>
                    </div>
                    <div class="form-group">
                        <label>pH Agua de Alimentación [Ref: 8.5 - 9.5]:</label>
                        <input type="number" step="0.01" name="ph_alimentacion" required>
                    </div>
                    <div class="form-group">
                        <label>pH Agua de Caldera [Ref: 10.5 - 11.5]:</label>
                        <input type="number" step="0.01" name="ph_caldera" required>
                    </div>
                    <div class="form-group">
                        <label>Sólidos Disueltos (TDS) [Ref: 1000 - 1500]:</label>
                        <input type="number" step="0.01" name="tds" required>
                    </div>
                    <div class="form-group">
                        <label>Dureza Total (ppm) [Ref: 0]:</label>
                        <input type="number" step="0.01" name="dureza" required>
                    </div>
                    <div class="form-group">
                        <label>Sulfitos Residuales (ppm) [Ref: 20 - 40]:</label>
                        <input type="number" step="0.01" name="sulfitos" required>
                    </div>
                    <div class="form-group">
                        <label>Fosfatos Residuales (ppm) [Ref: 30 - 60]:</label>
                        <input type="number" step="0.01" name="fosfatos" required>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Oxígeno Disuelto (ppm) [Ref: < 0.007]:</label>
                        <input type="number" step="0.001" name="oxigeno" required>
                    </div>
                </div>
                
                <button type="submit" class="btn-guardar">Guardar Registro Cleaver Brooks</button>
            </form>
        </div>
    </div>

    <script>
        function setFueraDeOperacion() {
            if (confirm("¿Estás seguro de registrar el calentador como FUERA DE OPERACIÓN?")) {
                document.getElementById('fo_flag').value = '1';
                let requeridos = document.querySelectorAll('input[required]');
                requeridos.forEach(s => s.removeAttribute('required'));
                document.getElementById('formRegistro').submit();
            }
        }
    </script>
</body>
</html>