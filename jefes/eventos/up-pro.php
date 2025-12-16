<?php
// =========================================================
// 1. SEGURIDAD
// =========================================================
session_start();
ini_set('display_errors', 1); 
error_reporting(E_ALL);
require '../../config/config.php';
require '../../config/vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY'; 

if (!isset($_SESSION['jwt'])) {
    header("Location: ../../secure/login.php");
    exit;
}
try {
    $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
} catch (Exception $e) { exit("Error auth"); }

// =========================================================
// 2. LÓGICA DE GUARDADO
// =========================================================
$mensaje = "";
$tipo_msg = ""; // 'success' o 'error'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Recibir datos
    $nombre = trim($_POST['nombre']);
    $cedula = preg_replace('/[^0-9a-zA-Z]/', '', trim($_POST['cedula']));
    $rol = $_POST['rol'];
    $seccion = $_POST['seccion'] ?? 'NA';
    $plan = trim($_POST['plan']);
    
    // Checkboxes (Si no están marcados, no se envían, por eso usamos isset)
    $tiene_cena = isset($_POST['tiene_cena']) ? 1 : 0;
    $tiene_kit = isset($_POST['tiene_kit']) ? 1 : 0;
    $talla = $tiene_kit ? $_POST['talla'] : 'NA';
    $cant_camisetas = $tiene_kit ? 1 : 0;

    if (empty($nombre)) {
        $mensaje = "❌ El nombre es obligatorio.";
        $tipo_msg = "error";
    } else {
        // 🛠️ GENERAR ID TEMPORAL SI NO HAY CÉDULA
        if (empty($cedula)) {
            $nombreClean = preg_replace('/[^A-Z0-9]/', '', strtoupper($nombre));
            $cedula = "TEMP-" . substr($nombreClean, 0, 15);
        }

        // 1. Insertar o Actualizar Participante
        // Verificamos si existe para actualizar o crear
        $check = $connection->prepare("SELECT id FROM participants WHERE national_id = ?");
        $check->bind_param("s", $cedula);
        $check->execute();
        $res = $check->get_result();

        if ($row = $res->fetch_assoc()) {
            // Existe: Actualizamos
            $uuid = $row['id'];
            $upd = $connection->prepare("UPDATE participants SET full_name=?, role=?, section=? WHERE id=?");
            $upd->bind_param("ssss", $nombre, $rol, $seccion, $uuid);
            $upd->execute();
            $mensaje = "⚠️ Usuario actualizado correctamente (Ya existía).";
        } else {
            // Nuevo: Insertamos
            $ins = $connection->prepare("INSERT INTO participants (id, national_id, full_name, role, section) VALUES (UUID(), ?, ?, ?, ?)");
            $ins->bind_param("ssss", $cedula, $nombre, $rol, $seccion);
            $ins->execute();
            
            // Obtener UUID
            $getid = $connection->prepare("SELECT id FROM participants WHERE national_id = ?");
            $getid->bind_param("s", $cedula);
            $getid->execute();
            $uuid = $getid->get_result()->fetch_assoc()['id'];
            $mensaje = "✅ Usuario registrado con éxito.";
        }
        $check->close();

        // 2. Guardar Logística
        // Borrar anterior para evitar conflictos
        $del = $connection->prepare("DELETE FROM event_logistics WHERE participant_id = ?");
        $del->bind_param("s", $uuid);
        $del->execute();

        $log = $connection->prepare("INSERT INTO event_logistics (id, participant_id, t_shirt_size, extra_t_shirts_qty, dinner_paid, companions_count, service_plan) VALUES (UUID(), ?, ?, ?, ?, 0, ?)");
        $log->bind_param("sssis", $uuid, $talla, $cant_camisetas, $tiene_cena, $plan);
        
        if ($log->execute()) {
            $tipo_msg = "success";
        } else {
            $mensaje = "❌ Error guardando logística: " . $connection->error;
            $tipo_msg = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Manual</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col items-center p-4">

    <div class="w-full max-w-lg mb-6 flex justify-between items-center text-sm text-gray-500">
        <a href="checkin.php" class="text-blue-600 font-bold hover:underline">← Ir al Check-in</a>
        <span>Registro Manual</span>
    </div>

    <div class="w-full max-w-lg bg-white p-8 rounded-2xl shadow-xl border-t-4 border-green-600">
        <h1 class="text-2xl font-black text-gray-800 mb-1">📝 Registro Manual</h1>
        <p class="text-sm text-gray-500 mb-6">Agrega asistentes que no están en la base de datos.</p>

        <?php if ($mensaje): ?>
            <div class="mb-6 p-4 rounded-lg font-bold text-center 
                <?= $tipo_msg === 'success' ? 'bg-green-100 text-green-800 border border-green-200' : 'bg-yellow-100 text-yellow-800 border border-yellow-200' ?>">
                <?= $mensaje ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Nombre Completo *</label>
                    <input type="text" name="nombre" required placeholder="Ej: Juan Perez"
                           class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:border-green-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Cédula / ID</label>
                    <input type="text" name="cedula" placeholder="(Opcional)"
                           class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:border-green-500">
                    <p class="text-[10px] text-gray-400 mt-1">Si se deja vacío, se genera ID automático.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Tipo Asistente</label>
                    <select name="rol" class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:border-green-500">
                        <option value="EXTERNO">Externo / Invitado</option>
                        <option value="GRADUADO">Egresado</option>
                        <option value="SCOUT">Scout Activo</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Sección (Si aplica)</label>
                    <select name="seccion" class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:border-green-500">
                        <option value="NA">No Aplica (Externos)</option>
                        <option value="MANADA">Manada</option>
                        <option value="TROPA">Tropa</option>
                        <option value="CAMINANTES">Caminantes</option>
                        <option value="ROVERS">Rovers</option>
                        <option value="JEFATURA">Jefatura</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Plan / Concepto Pago</label>
                <input type="text" name="plan" placeholder="Ej: Pago en puerta, Invitado Especial..."
                       class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:border-green-500">
            </div>

            <hr class="border-gray-200">

            <div class="flex flex-col gap-3">
                <label class="flex items-center space-x-3 p-3 border rounded-lg hover:bg-gray-50 cursor-pointer">
                    <input type="checkbox" name="tiene_cena" value="1" class="w-5 h-5 text-green-600 rounded focus:ring-green-500">
                    <span class="text-gray-700 font-medium">🍽️ Incluye Cena</span>
                </label>

                <label class="flex items-center space-x-3 p-3 border rounded-lg hover:bg-gray-50 cursor-pointer" onclick="toggleTalla(this)">
                    <input type="checkbox" id="checkKit" name="tiene_kit" value="1" class="w-5 h-5 text-green-600 rounded focus:ring-green-500">
                    <span class="text-gray-700 font-medium">👕 Incluye Kit / Camiseta</span>
                </label>
            </div>

            <div id="divTalla" class="hidden bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                <label class="block text-xs font-bold text-yellow-800 uppercase mb-1">Seleccionar Talla</label>
                <select name="talla" class="w-full bg-white border border-yellow-300 rounded-lg px-3 py-2 text-yellow-900">
                    <option value="S">S</option>
                    <option value="M" selected>M</option>
                    <option value="L">L</option>
                    <option value="XL">XL</option>
                    <option value="XXL">XXL</option>
                </select>
            </div>

            <button type="submit" class="w-full bg-green-600 text-white font-bold py-4 rounded-xl hover:bg-green-700 transition shadow-lg mt-4">
                GUARDAR ASISTENTE
            </button>
        </form>
    </div>

    <script>
        // Mostrar/Ocultar selector de talla según el checkbox de Kit
        const checkKit = document.getElementById('checkKit');
        const divTalla = document.getElementById('divTalla');

        checkKit.addEventListener('change', function() {
            if(this.checked) {
                divTalla.classList.remove('hidden');
            } else {
                divTalla.classList.add('hidden');
            }
        });
    </script>

</body>
</html>