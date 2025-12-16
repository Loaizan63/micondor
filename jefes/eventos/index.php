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
    $user_email = $decoded->data->email ?? 'Staff';
} catch (Exception $e) { exit("Error auth"); }

// =========================================================
// 2. API AUTOCOMPLETADO
// =========================================================
if (isset($_GET['ajax_term'])) {
    header('Content-Type: application/json');
    $term = "%" . $_GET['ajax_term'] . "%";
    $sql = "SELECT full_name, national_id, role FROM participants WHERE full_name LIKE ? OR national_id LIKE ? LIMIT 5";
    $stmt = $connection->prepare($sql);
    $stmt->bind_param("ss", $term, $term);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = [];
    while ($r = $res->fetch_assoc()) $data[] = $r;
    echo json_encode($data);
    exit;
}

// =========================================================
// 3. LÓGICA PRINCIPAL
// =========================================================
$scout = null;
$mensaje = "";
$error_msg = "";
$mensaje_tipo = ""; // 'success' o 'error'

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['participant_id'])) {
    $p_id = $_POST['participant_id'];
    $scout_name = $_POST['scout_name'];
    
    // Check duplicado hoy
    $chk = $connection->prepare("SELECT id FROM attendance WHERE participant_id = ? AND DATE(check_in_time) = CURDATE()");
    $chk->bind_param("s", $p_id);
    $chk->execute();
    
    if ($chk->get_result()->num_rows > 0) {
        $error_msg = "⚠️ $scout_name ya fue registrado el día de hoy.";
        $mensaje_tipo = "error";
    } else {
        $ins = $connection->prepare("INSERT INTO attendance (id, participant_id, check_in_time, check_in_method) VALUES (UUID(), ?, NOW(), 'MANUAL')");
        $ins->bind_param("s", $p_id);
        if ($ins->execute()) {
            $mensaje = "✅ Entrada registrada con éxito: $scout_name";
            $mensaje_tipo = "success";
        } else {
            $error_msg = "Error SQL al registrar.";
            $mensaje_tipo = "error";
        }
    }
}

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $term = $_GET['search'];
    $nameTerm = "%$term%";
    $sql = "SELECT p.*, l.t_shirt_size, l.extra_t_shirts_qty, l.companions_count, l.dinner_paid, l.companions_raw_text, l.service_plan
            FROM participants p
            LEFT JOIN event_logistics l ON p.id = l.participant_id
            WHERE p.national_id = ? OR p.full_name LIKE ?";
    $stmt = $connection->prepare($sql);
    $stmt->bind_param("ss", $term, $nameTerm);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res->num_rows > 0) {
        $scout = $res->fetch_assoc();
        // Check si ya entró
        $chk = $connection->prepare("SELECT check_in_time FROM attendance WHERE participant_id = ? AND DATE(check_in_time) = CURDATE()");
        $chk->bind_param("s", $scout['id']);
        $chk->execute();
        $chkRes = $chk->get_result();
        if ($chkRes->num_rows > 0) {
            $time = date('H:i A', strtotime($chkRes->fetch_assoc()['check_in_time']));
            $mensaje = "⚠️ ALERTA: Ya ingresó hoy a las $time";
            $mensaje_tipo = "warning";
            $scout['already_checked_in'] = true;
        }
    } else {
        $error_msg = "No se encontró ningún participante con: " . htmlspecialchars($term);
        $mensaje_tipo = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Control de Acceso | Mi Cóndor</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="../../../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
      body { font-family: 'Lexend', sans-serif; }
      details > summary { list-style: none; }
      details > summary::-webkit-details-marker { display: none; }
      details[open] summary ~ * { animation: sweep .3s ease-in-out; }
      @keyframes sweep { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
  </style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] min-h-screen flex flex-col">

<header class="bg-[#1c190d] text-white shadow sticky top-0 z-50">
  <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-4">
    <div class="flex items-center gap-4">
      <img src="../../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10 object-contain bg-white rounded-full p-1">
      <span class="text-lg font-semibold hidden sm:inline">Mi Cóndor | Check-in</span>
    </div>
    <div class="flex gap-3">
        <a href="../../secure/logout.php" class="text-sm bg-[#ffe500] text-[#1c190d] font-bold px-4 py-2 rounded hover:bg-yellow-300 transition">Cerrar Sesion</a>
        <a href="./asist.php" class="text-sm bg-gray-700 text-white px-4 py-2 rounded hover:bg-gray-600 transition">Ver asistencias</a>
    </div>
  </div>
</header>

<main class="flex-grow flex flex-col items-center p-6 space-y-6 w-full max-w-xl mx-auto">

    <?php if ($mensaje): ?>
        <div class="w-full p-4 rounded-xl shadow-md border-l-4 font-bold 
            <?= $mensaje_tipo === 'success' ? 'bg-green-50 text-green-800 border-green-500' : 
               ($mensaje_tipo === 'warning' ? 'bg-yellow-50 text-yellow-800 border-yellow-500' : 'bg-red-50 text-red-800 border-red-500') ?>">
            <?= $mensaje ?>
        </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="w-full p-4 bg-red-50 text-red-800 border-l-4 border-red-500 rounded-xl font-bold shadow-md">
            <?= $error_msg ?>
        </div>
    <?php endif; ?>

    <div class="w-full bg-white rounded-2xl shadow-lg p-6 relative z-50 border border-gray-100">
        <h2 class="text-lg font-bold mb-3">Buscar Participante</h2>
        <form id="searchForm" method="GET" class="relative">
            <div class="flex gap-2">
                <div class="relative flex-grow">
                    <input type="text" id="searchInput" name="search" placeholder="Escribe nombre o cédula..." autocomplete="off" autofocus
                           class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-lg rounded-xl focus:ring-[#ffe500] focus:border-[#ffe500] block w-full p-3 pl-4 placeholder-gray-400"
                           value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
                    <?php if(isset($_GET['search'])): ?>
                        <a href="./" class="absolute right-3 top-3 text-gray-400 hover:text-gray-600 font-bold text-xl">×</a>
                    <?php endif; ?>
                </div>
                <button type="submit" class="bg-[#1c190d] text-white px-6 py-3 rounded-xl font-bold hover:bg-black transition shadow-md">
                    🔍
                </button>
            </div>
            <ul id="suggestions" class="hidden absolute top-full left-0 w-full bg-white border border-gray-200 rounded-xl shadow-2xl mt-2 max-h-60 overflow-y-auto z-50"></ul>
        </form>
    </div>

    <?php if ($scout): ?>
    <div class="w-full bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-200 relative z-10 transition-all duration-300">
        
        <div class="p-6 pb-10 <?= $scout['role'] === 'SCOUT' ? 'bg-[#1c190d] text-white' : 'bg-gray-100 text-[#1c190d]' ?>">
            <div class="flex justify-between items-start mb-2">
                <span class="inline-block px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest 
                    <?= $scout['role'] === 'SCOUT' ? 'bg-[#ffe500] text-[#1c190d]' : 'bg-[#1c190d] text-white' ?>">
                    <?= $scout['role'] ?>
                </span>

                <?php if (!empty($scout['t_shirt_size']) && $scout['t_shirt_size'] !== 'NA'): ?>
                    <div class="text-right">
                        <span class="block text-[10px] font-bold uppercase opacity-80">Talla Scout</span>
                        <span class="inline-block text-xl font-black px-2 rounded bg-white/20 backdrop-blur-md">
                            <?= htmlspecialchars($scout['t_shirt_size']) ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
            
            <h2 class="text-2xl font-bold leading-tight pr-4">
                <?= htmlspecialchars($scout['full_name']) ?>
            </h2>
            <p class="font-mono text-xs opacity-70 mt-1">ID: <?= htmlspecialchars($scout['national_id']) ?></p>
        </div>

        <div class="p-6 -mt-6 bg-white rounded-t-3xl relative space-y-5">
            
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-gray-50 p-3 rounded-xl border border-gray-100 text-center">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Sección</span>
                    <span class="block text-lg font-bold text-[#1c190d] mt-1"><?= htmlspecialchars($scout['section']) ?></span>
                </div>
                <div class="bg-gray-50 p-3 rounded-xl border border-gray-100 text-center">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Acompañantes</span>
                    <span class="block text-2xl font-black text-[#1c190d] mt-1"><?= htmlspecialchars($scout['companions_count']) ?></span>
                </div>
            </div>

            <?php if ($scout['extra_t_shirts_qty'] > 0): ?>
            <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r-xl shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-xl">⚠️</span>
                    <p class="font-bold text-amber-900 text-xs uppercase">ENTREGAR ADICIONALES</p>
                </div>
                <p class="text-sm font-bold text-amber-800 leading-snug">
                    <?= htmlspecialchars($scout['service_plan']) ?>
                </p>
            </div>
            <?php endif; ?>

            <?php if ($scout['role'] !== 'SCOUT'): ?>
                <?php if ($scout['dinner_paid']): ?>
                    <div class="flex items-center justify-center gap-2 p-3 bg-green-50 text-green-800 rounded-xl font-bold border border-green-200">
                        <span>🍽️</span> Incluye Cena
                    </div>
                <?php else: ?>
                    <div class="flex items-center justify-center gap-2 p-3 bg-red-50 text-red-800 rounded-xl font-bold border border-red-200 opacity-75">
                        <span>❌</span> NO Incluye Cena
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (!empty($scout['companions_raw_text'])): ?>
            <div>
                <details class="group bg-white border border-gray-200 rounded-xl overflow-hidden">
                    <summary class="cursor-pointer p-3 font-bold text-xs text-gray-500 flex justify-between items-center hover:bg-gray-50 select-none">
                        <span>👥 Ver nombres acompañantes</span>
                        <span class="group-open:rotate-180 transition text-gray-400">▼</span>
                    </summary>
                    <div class="p-4 text-sm text-gray-600 bg-gray-50 border-t border-gray-100 italic leading-relaxed">
                        <?= nl2br(htmlspecialchars($scout['companions_raw_text'])) ?>
                    </div>
                </details>
            </div>
            <?php endif; ?>

            <?php if (isset($scout['already_checked_in']) && $scout['already_checked_in']): ?>
                <button disabled class="w-full py-4 bg-gray-200 text-gray-400 rounded-xl font-bold text-lg cursor-not-allowed border border-gray-300 flex justify-center items-center gap-2">
                    ⛔ YA REGISTRADO
                </button>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="participant_id" value="<?= $scout['id'] ?>">
                    <input type="hidden" name="scout_name" value="<?= htmlspecialchars($scout['full_name']) ?>">
                    <button type="submit" class="w-full py-4 bg-[#ffe500] text-[#1c190d] rounded-xl font-bold text-lg hover:bg-yellow-300 transition shadow-lg transform active:scale-95 flex justify-center items-center gap-2">
                        ✅ REGISTRAR ENTRADA
                    </button>
                </form>
            <?php endif; ?>

        </div>
    </div>
    <?php endif; ?>

</main>

<script>
    const inp = document.getElementById('searchInput');
    const box = document.getElementById('suggestions');
    const frm = document.getElementById('searchForm');
    
    inp.addEventListener('input', () => {
        const v = inp.value.trim();
        if(v.length < 2) { box.classList.add('hidden'); return; }
        
        fetch(`?ajax_term=${encodeURIComponent(v)}`)
            .then(r => r.json())
            .then(d => {
                box.innerHTML = '';
                if(d.length === 0) { box.classList.add('hidden'); return; }
                box.classList.remove('hidden');
                d.forEach(i => {
                    const li = document.createElement('li');
                    li.className = "px-4 py-3 hover:bg-yellow-50 cursor-pointer border-b border-gray-100 last:border-0 flex justify-between items-center transition-colors";
                    li.innerHTML = `
                        <div>
                            <div class="font-bold text-[#1c190d] text-sm">${i.full_name}</div>
                            <div class="text-[10px] text-gray-400 font-bold uppercase">${i.role}</div>
                        </div>
                        <span class='text-xs font-mono bg-gray-100 px-2 py-1 rounded text-gray-500'>${i.national_id}</span>
                    `;
                    li.onclick = () => { inp.value = i.national_id; box.classList.add('hidden'); frm.submit(); };
                    box.appendChild(li);
                });
            });
    });
    
    // Cerrar sugerencias al hacer click fuera
    document.addEventListener('click', e => { if(!frm.contains(e.target)) box.classList.add('hidden'); });
</script>

</body>
</html>