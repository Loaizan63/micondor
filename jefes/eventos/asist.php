<?php
// =========================================================
// 1. SEGURIDAD Y CONFIGURACIÓN
// =========================================================
session_start();
ini_set('display_errors', 0); 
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
// 2. LÓGICA DE ACCIONES (ELIMINAR)
// =========================================================
$msg = "";
if (isset($_POST['delete_id'])) {
    $del_id = $_POST['delete_id'];
    $del = $connection->prepare("DELETE FROM attendance WHERE id = ?");
    $del->bind_param("s", $del_id);
    if ($del->execute()) {
        $msg = "Registro eliminado correctamente.";
    }
}

// =========================================================
// 3. CONSULTAS DE ESTADÍSTICAS
// =========================================================
// Total Ingresos
$total_sql = "SELECT COUNT(*) as c FROM attendance";
$scouts_sql = "SELECT COUNT(*) as c FROM attendance a JOIN participants p ON a.participant_id = p.id WHERE p.role = 'SCOUT'";
$ext_sql = "SELECT COUNT(*) as c FROM attendance a JOIN participants p ON a.participant_id = p.id WHERE p.role != 'SCOUT'";

// Total Scouts
$scouts_sql = "SELECT COUNT(*) as c FROM attendance a JOIN participants p ON a.participant_id = p.id WHERE p.role = 'SCOUT' AND DATE(a.check_in_time) = CURDATE()";
$scouts = $connection->query($scouts_sql)->fetch_assoc()['c'];

// Total Externos
$ext_sql = "SELECT COUNT(*) as c FROM attendance a JOIN participants p ON a.participant_id = p.id WHERE p.role != 'SCOUT' AND DATE(a.check_in_time) = CURDATE()";
$externos = $connection->query($ext_sql)->fetch_assoc()['c'];

// =========================================================
// 4. CONSULTA DE LISTADO (CON BUSCADOR)
// =========================================================
$where = "WHERE 1";

$params = [];
$types = "";

if (isset($_GET['q']) && !empty($_GET['q'])) {
    $term = "%" . $_GET['q'] . "%";
    $where .= " AND (p.full_name LIKE ? OR p.national_id LIKE ?)";
    $params[] = $term;
    $params[] = $term;
    $types = "ss";
}

$sql = "SELECT a.id as att_id, a.check_in_time, p.full_name, p.national_id, p.role, p.section 
        FROM attendance a 
        JOIN participants p ON a.participant_id = p.id 
        $where 
        ORDER BY a.check_in_time DESC";

$stmt = $connection->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Asistencias | Mi Cóndor</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="../../../uploads/logo-simplificado.png" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Lexend', sans-serif; }</style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] min-h-screen flex flex-col">

    <header class="bg-[#1c190d] text-white shadow sticky top-0 z-50">
        <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-4">
            <div class="flex items-center gap-4">
                <img src="../../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10 object-contain bg-white rounded-full p-1">
                <span class="text-lg font-semibold hidden sm:inline">Reporte de Asistencia</span>
            </div>
            <a href="./" class="text-sm bg-[#ffe500] text-[#1c190d] font-bold px-4 py-2 rounded hover:bg-yellow-300 transition">
                ← Volver al Check-in
            </a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto w-full p-6 space-y-8">
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-2xl shadow border border-gray-100 flex items-center justify-between">
                <div>
                    <p class="text-gray-400 text-xs font-bold uppercase tracking-widest">Total Ingresos</p>
                    <p class="text-4xl font-black text-[#1c190d]"><?= $total ?></p>
                </div>
                <div class="text-4xl">📊</div>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow border-l-4 border-blue-600 flex items-center justify-between">
                <div>
                    <p class="text-gray-400 text-xs font-bold uppercase tracking-widest">Scouts Activos</p>
                    <p class="text-4xl font-black text-blue-600"><?= $scouts ?></p>
                </div>
                <div class="text-4xl">⚜️</div>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow border-l-4 border-[#ffe500] flex items-center justify-between">
                <div>
                    <p class="text-gray-400 text-xs font-bold uppercase tracking-widest">Invitados / Egresados</p>
                    <p class="text-4xl font-black text-[#1c190d]"><?= $externos ?></p>
                </div>
                <div class="text-4xl">👥</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
            
            <div class="p-6 border-b border-gray-100 flex flex-col md:flex-row justify-between items-center gap-4">
                <h2 class="text-xl font-bold">Registro en Tiempo Real</h2>
                
                <form class="w-full md:w-auto flex gap-2">
                    <input type="text" name="q" placeholder="Buscar por nombre..." 
                           class="bg-gray-50 border border-gray-300 text-gray-900 rounded-lg px-4 py-2 focus:ring-[#ffe500] focus:border-[#ffe500] outline-none"
                           value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                    <button type="submit" class="bg-[#1c190d] text-white px-4 py-2 rounded-lg font-bold hover:bg-black">
                        Buscar
                    </button>
                    <?php if(isset($_GET['q'])): ?>
                        <a href="asistencias.php" class="bg-gray-200 text-gray-600 px-4 py-2 rounded-lg font-bold hover:bg-gray-300">X</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if ($msg): ?>
                <div class="bg-green-50 text-green-800 p-3 text-center font-bold text-sm">
                    <?= $msg ?>
                </div>
            <?php endif; ?>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                        <tr>
                            <th class="px-6 py-3">Hora</th>
                            <th class="px-6 py-3">Participante</th>
                            <th class="px-6 py-3">Rol</th>
                            <th class="px-6 py-3">Sección</th>
                            <th class="px-6 py-3 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr class="bg-white border-b hover:bg-gray-50">
                                    <td class="px-6 py-4 font-mono font-bold text-[#1c190d]">
                                        <?= date('h:i A', strtotime($row['check_in_time'])) ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-[#1c190d] text-base"><?= htmlspecialchars($row['full_name']) ?></div>
                                        <div class="text-xs text-gray-400"><?= htmlspecialchars($row['national_id']) ?></div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-1 rounded text-xs font-bold uppercase 
                                            <?= $row['role'] === 'SCOUT' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800' ?>">
                                            <?= $row['role'] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-900">
                                        <?= htmlspecialchars($row['section']) ?>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <form method="POST" onsubmit="return confirm('¿Estás seguro de eliminar este registro? La persona tendrá que registrarse de nuevo.');">
                                            <input type="hidden" name="delete_id" value="<?= $row['att_id'] ?>">
                                            <button type="submit" class="text-red-500 hover:text-red-700 font-bold text-xs hover:underline">
                                                Deshacer Entrada
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-400 italic">
                                    No hay registros de asistencia hoy.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>
</html>