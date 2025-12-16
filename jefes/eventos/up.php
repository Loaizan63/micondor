<?php
session_start();
require '../../config/config.php';

$mensaje = "";
$errores = [];
$insertados = 0;
$actualizados = 0;

function limpiarSeccion($txt) {
    $t = mb_strtoupper(trim($txt), 'UTF-8');
    if (strpos($t, 'MANADA') !== false) return 'MANADA';
    if (strpos($t, 'TROPA') !== false) return 'TROPA';
    if (strpos($t, 'CAMINANTES') !== false) return 'CAMINANTES';
    if (strpos($t, 'ROVERS') !== false) return 'ROVERS';
    if (strpos($t, 'JEFATURA') !== false) return 'JEFATURA';
    if (strpos($t, 'COMUNIDAD') !== false) return 'JEFATURA';
    return 'NA';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['archivo_csv'])) {
    
    $fileName = $_FILES['archivo_csv']['tmp_name'];
    
    if ($_FILES['archivo_csv']['size'] > 0) {
        
        $file = fopen($fileName, "r");
        fgetcsv($file); // Saltar encabezados

        while (($data = fgetcsv($file, 10000, ",")) !== FALSE) {
            
            // MAPEO
            $nombre       = trim($data[1] ?? '');
            $cedulaRaw    = trim($data[2] ?? '');
            $cedula       = preg_replace('/[^0-9a-zA-Z]/', '', $cedulaRaw);
            $seccionRaw   = trim($data[3] ?? '');
            $cantAcomp    = (int)($data[4] ?? 0);
            $nombresAcomp = trim($data[5] ?? '');
            
            // ANALISIS DE EXTRAS (Aquí estaba el fallo)
            $extraRaw     = trim($data[7] ?? ''); // Columna "¿Requiere...?"
            $tallaScout   = trim($data[8] ?? 'NA'); 
            $tallaExtra   = trim($data[9] ?? ''); // Columna donde la mamá escribió el mensaje largo

            if (empty($nombre)) continue;

            // 1. ID
            if (empty($cedula)) {
                $nombreClean = preg_replace('/[^A-Z0-9]/', '', strtoupper($nombre));
                $cedula = "TEMP-" . substr($nombreClean, 0, 15);
            }

            // 2. Sección
            $seccion = limpiarSeccion($seccionRaw);
            $rol = 'SCOUT'; 

            // 3. LÓGICA DE PLAN INTELIGENTE
            $hayExtra = false;
            $cantExtraNum = 0;

            // A. Verificamos si la cantidad es numérica explícita
            if (is_numeric($extraRaw) && $extraRaw > 0) {
                $hayExtra = true;
                $cantExtraNum = $extraRaw;
            } 
            // B. Verificamos si dice "Si" o si escribió algo en la talla extra que no sea "No aplica"
            elseif (stripos($extraRaw, 'si') !== false || (!empty($tallaExtra) && stripos($tallaExtra, 'no') === false && stripos($tallaExtra, 'nan') === false)) {
                $hayExtra = true;
                $cantExtraNum = 1; // Asumimos al menos 1 para activar la alerta
            }

            // Construir el texto del Plan
            if ($hayExtra) {
                // Si hay texto específico en la talla (Ej: "XXL y S para mi mamá"), USAMOS ESO.
                if (!empty($tallaExtra) && stripos($tallaExtra, 'nan') === false && stripos($tallaExtra, 'no') === false) {
                    // Limpiamos un poco el texto para que se lea bien
                    $planInfo = "EXTRA: " . $tallaExtra;
                } else {
                    // Si no escribió texto pero puso cantidad
                    $planInfo = "EXTRA: $cantExtraNum Camiseta(s) (Verificar Talla)";
                }
            } else {
                $planInfo = "Inscripción Base";
            }

            // 💾 BD
            $check = $connection->prepare("SELECT id FROM participants WHERE national_id = ?");
            $check->bind_param("s", $cedula);
            $check->execute();
            $res = $check->get_result();

            if ($row = $res->fetch_assoc()) {
                $uuid = $row['id'];
                $upd = $connection->prepare("UPDATE participants SET full_name=?, role=?, section=? WHERE id=?");
                $upd->bind_param("ssss", $nombre, $rol, $seccion, $uuid);
                $upd->execute();
                $actualizados++;
            } else {
                $ins = $connection->prepare("INSERT INTO participants (id, national_id, full_name, role, section) VALUES (UUID(), ?, ?, ?, ?)");
                $ins->bind_param("ssss", $cedula, $nombre, $rol, $seccion);
                $ins->execute();
                $getid = $connection->prepare("SELECT id FROM participants WHERE national_id = ?");
                $getid->bind_param("s", $cedula);
                $getid->execute();
                $uuid = $getid->get_result()->fetch_assoc()['id'];
                $insertados++;
            }
            $check->close();

            // Logística
            $delLog = $connection->prepare("DELETE FROM event_logistics WHERE participant_id = ?");
            $delLog->bind_param("s", $uuid);
            $delLog->execute();

            $cena = 1; 
            if (stripos($tallaScout, 'nan') !== false) $tallaScout = 'NA';

            $sql2 = "INSERT INTO event_logistics (id, participant_id, t_shirt_size, extra_t_shirts_qty, dinner_paid, companions_count, service_plan, companions_raw_text) 
                     VALUES (UUID(), ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt2 = $connection->prepare($sql2);
            $stmt2->bind_param("ssiiiss", $uuid, $tallaScout, $cantExtraNum, $cena, $cantAcomp, $planInfo, $nombresAcomp);
            
            $stmt2->execute();
        }
        fclose($file);
        $mensaje = "✅ Importación Completada. Se capturaron los textos largos de extras.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Importar Scouts Corrección</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen p-4">
    <div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-2xl border-t-4 border-yellow-500">
        <h1 class="text-2xl font-black mb-2 text-gray-800">⚜️ Importador Inteligente</h1>
        <p class="text-gray-500 text-sm mb-6">
            Detecta texto complejo en tallas extras (ej: "Si 2 kit para mi mamá...").
        </p>
        <?php if ($mensaje): ?>
            <div class="mb-6 p-4 bg-green-50 text-green-800 rounded font-bold"><?= $mensaje ?></div>
        <?php endif; ?>
        <form action="" method="POST" enctype="multipart/form-data">
            <div class="border-2 border-dashed border-gray-300 rounded-xl p-10 text-center hover:bg-yellow-50 cursor-pointer relative">
                <input type="file" name="archivo_csv" accept=".csv" required class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                <p class="font-bold text-gray-600 mt-2">Subir CSV Scouts</p>
            </div>
            <button type="submit" class="w-full mt-4 bg-slate-900 text-white font-bold py-4 rounded-xl shadow-lg">PROCESAR</button>
        </form>
    </div>
</body>
</html>