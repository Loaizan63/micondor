<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../config/config.php';
require '../config/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY'; // Usa la misma clave que generaste para firmar el JWT

// Validar sesión y JWT
if (!isset($_SESSION['jwt'])) {
    header("Location: ../secure/login.php");
    exit;
}

try {
    $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
    $userID = (int)$decoded->user_id;
} catch (Exception $e) {
    exit("Token inválido.");
}

// Validar scoutID
if (!isset($_GET['scoutID']) || !is_numeric($_GET['scoutID'])) {
    http_response_code(400);
    exit("Solicitud inválida.");
}
$scoutID = (int)$_GET['scoutID'];

// Obtener datos del scout
$stmt = $connection->prepare("SELECT name, Last_name, excento FROM scouts WHERE scoutID = ?");
$stmt->bind_param("i", $scoutID);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    http_response_code(404);
    exit("Scout no encontrado.");
}
$dataScout = $res->fetch_assoc();
$fullName = htmlspecialchars($dataScout['name'] . ' ' . $dataScout['Last_name']);
$excento = (int)$dataScout['excento'] === 1;

// Fechas para filtro opcional
$fechaInicio = $_GET['desde'] ?? null;
$fechaFin = $_GET['hasta'] ?? null;
$condicionFecha = '';
$params = [$scoutID];
$tipos = 'i';

if ($fechaInicio && $fechaFin) {
    $condicionFecha = " AND date BETWEEN ? AND ?";
    $params[] = $fechaInicio;
    $params[] = $fechaFin;
    $tipos = 'iss';
}

// Diccionarios de tipo
$tiposAhorros = [
  0 => 'Mensualidad',
  1 => 'Inscripción',
  2 => 'Evento',
  3 => 'Otro',
  4 => 'Ingreso'
];
$tiposPagos = [
  0 => 'Mensualidad',
  1 => 'Inscripción',
  2 => 'Evento',
  3 => 'Otro'
];

// Consultar movimientos en ahorros
$sqlAhorros = "SELECT date AS fecha, tipo, valor AS monto, descripcion, 'ahorros' AS fuente FROM ahorros WHERE userID = ?" . $condicionFecha;
$stmt = $connection->prepare($sqlAhorros);
$stmt->bind_param($tipos, ...$params);
$stmt->execute();
$ahorros = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Consultar movimientos en pagos
$sqlPagos = "SELECT date_pay AS fecha, tipo, valor AS monto, description AS descripcion, 'pagos' AS fuente FROM pagos WHERE userID = ? AND date_pay != '0000-00-00'";
if ($fechaInicio && $fechaFin) {
    $sqlPagos .= " AND date_pay BETWEEN ? AND ?";
}
$stmt = $connection->prepare($sqlPagos);
$stmt->bind_param($tipos, ...$params);
$stmt->execute();
$pagos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calcular ahorro neto e historial
$movimientos = [];
$ahorro = 0;

foreach ($ahorros as $a) {
    if ((int)$a['tipo'] === 4) {
        $ahorro += $a['monto']; // Ingreso
    } else {
        $ahorro -= $a['monto']; // Egreso
        $a['monto'] *= -1;
    }
    $movimientos[] = $a;
}
foreach ($pagos as $p) {
    $movimientos[] = $p;
}
usort($movimientos, fn($a, $b) => strtotime($b['fecha']) - strtotime($a['fecha']));
// Consulta la función activa actual (la más reciente sin fecha de finalización)
$stmtFuncion = $connection->prepare("
    SELECT funcion, rama_funcion, date_since
    FROM funcion 
    WHERE scoutID = ? AND (date_until IS NULL OR date_until = '0000-00-00') 
    ORDER BY date_since DESC 
    LIMIT 1
");
$stmtFuncion->bind_param("i", $scoutID);
$stmtFuncion->execute();
$resFuncion = $stmtFuncion->get_result();
$rolActual = "Sin función activa"; // valor por defecto

if ($resFuncion->num_rows > 0) {
  $funcion = $resFuncion->fetch_assoc();
  $rama = (int)$funcion['rama_funcion'];
  $rol = (int)$funcion['funcion'];

  $roles = [
    0 => ['Padre de familia', 'Tesorero del grupo', 'Asistente de tesorería'],
    1 => ['Lobato'],
    2 => ['Scout', 'Guía', 'Subguía'],
    3 => ['Caminante', 'Coordinador'],
    4 => ['Rover', 'Presidente de Clan', 'Representante Juvenil'],
    5 => [
      'Jefe de Grupo', 'Jefe de Manada', 'Jefe de Tropa', 'Jefe de Comunidad', 'Jefe de Clan',
      'Sub Jefe de Manada', 'Sub Jefe de Tropa', 'Sub Jefe de Comunidad', 'Sub Jefe de Clan'
    ]
  ];

  if (isset($roles[$rama][$rol])) {
    $rolActual = $roles[$rama][$rol];
  }
}

// Validar pago mensualidad
$mesActual = date('m');
$anioActual = date('Y');
$referencia = "MG/$anioActual/" . str_pad($mesActual, 2, '0', STR_PAD_LEFT);

if ($excento) {
    $pagado = true;
} else {
    $sql = "
        SELECT 1 FROM ahorros WHERE userID = ? AND referencia = ?
        UNION
        SELECT 1 FROM pagos WHERE userID = ? AND referencia = ?
        LIMIT 1
    ";
    $stmt = $connection->prepare($sql);
    $stmt->bind_param("ssss", $scoutID, $referencia, $scoutID, $referencia);
    $stmt->execute();
    $pagado = $stmt->get_result()->num_rows > 0;
}
function safe($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Formatear mes en español
$formatter = new IntlDateFormatter('es_ES', IntlDateFormatter::LONG, IntlDateFormatter::NONE, 'America/Bogota', IntlDateFormatter::GREGORIAN, "LLLL yyyy");
$mesEsp = ucfirst($formatter->format(new DateTime()));
function calcularEdad($fecha_nac) {
  if (!$fecha_nac) return 'Desconocida';
  $fecha = new DateTime($fecha_nac);
  $hoy = new DateTime();
  return $fecha->diff($hoy)->y;
}

$stmt = $connection->prepare("SELECT * FROM scouts WHERE scoutID = ?");
$stmt->bind_param("i", $scoutID);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();

if (!$row) {
  die("Scout no encontrado.");
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mi Cuenta - <?= $fullName ?>| Mi Cóndor</title>
  <link rel="icon" href="../../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet" />
  <style>body { font-family: 'Lexend', sans-serif; }</style>
</head>
<header class="bg-[#1c190d] text-white shadow sticky top-0 z-50">
  <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-4">
    <div class="flex items-center gap-4">
      <img src="../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10 object-contain">
      <span class="text-lg font-semibold">Mi Cóndor · Mi Cuenta</span>
    </div>
    <button id="menuToggle" class="md:hidden text-white text-2xl">&#9776;</button>
    <nav id="menu" class="hidden md:flex flex-col md:flex-row gap-4 md:items-center absolute md:static bg-[#1c190d] w-full md:w-auto left-0 top-full p-4 md:p-0 z-40 shadow md:shadow-none">
      <a href="." class="text-sm hover:text-[#ffe500]">Inicio</a>
       <a href="mis-scouts.php" class="text-sm hover:text-[#ffe500]">Mis Scouts</a>
      <a href="./eventos" class="text-sm hover:text-[#ffe500]">Eventos</a>
       <a href="certificados.php" class="text-sm hover:text-[#ffe500]">Certificados</a>
       <a href="Mi-perfil.php" class="text-sm hover:text-[#ffe500]">Mi Perfil</a>
      <a href="../secure/logout.php" class="bg-[#ffe500] text-[#1c190d] px-4 py-2 rounded hover:bg-yellow-300 text-sm">Cerrar sesión</a>
    </nav>
  </div>
</header>
<body class="bg-[#fcfbf8] min-h-screen text-[#1c190d] font-sans">
<div class="max-w-5xl mx-auto px-6 py-10">
  <h1 class="text-3xl font-bold mb-6 text-center">Resumen de Cuenta Personal</h1>

  <form method="get" class="mb-8">
    <input type="hidden" name="scoutID" value="<?= $scoutID ?>">

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

      <!-- Card del scout -->
      <div class="bg-white rounded-2xl shadow-lg p-6 hover:ring-2 hover:ring-[#ffe500] transition-all">
        <div class="flex flex-col items-center text-center">
      <?php
        $genero = (int)$row['genderS'];
        $imgFallback = match($genero) {
          0 => '../../uploads/perfil-scout-H.png',
          1 => '../../uploads/perfil-scout-M.png',
          default => '../../uploads/default-n.png'
        };
        $imgURL = "https://colombia.siscout.org/img/logo/profile/{$row['scoutID']}.jpg";
      ?>
      <img src="<?= $imgURL ?>"
           alt="Foto de perfil"
           onerror="this.onerror=null;this.src='<?= $imgFallback ?>';"
           class="w-28 h-28 rounded-full border-4 border-[#ffe500] shadow-sm object-cover" />
          <h2 class="text-xl font-bold"><?=$fullName?></h2>
          <p class="text-sm text-gray-500">#<?= $row['scoutID'] ?> | <?= $row['rh'] ?></p>
        </div>
        <div class="mt-4 text-sm space-y-1">
          <p><strong>📅 Edad:</strong> <?= calcularEdad($row['born_date']) ?> años</p>
          <p><strong>🆔 Documento:</strong> <?= safe($row['documento']) ?></p>
          <p><strong>🎂 Nacimiento:</strong> <?= safe($row['born_date']) ?></p>
          <p><strong>⚧ Género:</strong> <?= $row['genderS'] == 0 ? 'Masculino' : ($row['genderS'] == 1 ? 'Femenino' : 'No responde') ?></p>
          <p><strong>📱 Celular:</strong> <?= safe($row['cel']) ?></p>
          <p><strong>✉️ Email:</strong> <?= safe($row['email']) ?></p>
          <p><strong>🎒 Función:</strong> <?= safe($rolActual) ?></p>
        </div>
      </div>

      <!-- Filtros -->
      <div class="bg-white rounded-2xl shadow-lg p-6 space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-600 mb-1">Desde:</label>
          <input type="date" name="desde" value="<?= htmlspecialchars($fechaInicio ?? '') ?>" class="w-full border px-3 py-2 rounded">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-600 mb-1">Hasta:</label>
          <input type="date" name="hasta" value="<?= htmlspecialchars($fechaFin ?? '') ?>" class="w-full border px-3 py-2 rounded">
        </div>
        <button type="submit" class="w-full bg-[#1c190d] text-white px-4 py-2 rounded hover:bg-[#333] transition">🔍 Buscar</button>
      </div>

      <!-- Indicadores -->
      <div class="space-y-4">
        <div class="bg-white p-4 rounded shadow text-center">
          <p class="text-sm text-gray-600">💰 Pagos registrados</p>
          <p class="text-xl font-bold text-blue-600"><?= count($pagos) ?> movimientos</p>
        </div>

        <div class="bg-white p-4 rounded shadow text-center">
          <p class="text-sm text-gray-600">💸 Ahorro disponible</p>
          <p class="text-xl font-bold text-[#1c190d]">$<?= number_format($ahorro, 0, ',', '.') ?></p>
        </div>

        <div class="bg-white p-4 rounded shadow text-center">
          <?php if ($excento): ?>
            <p class="text-sm text-gray-600">📄 Mensualidad (<span class="text-xs text-gray-500"><?= $mesEsp ?></span>)</p>
            <p class="text-xl font-bold text-blue-800">Exento de pago</p>
          <?php else: ?>
            <p class="text-sm text-gray-600">📄 Mensualidad (<span class="text-xs text-gray-500"><?= $mesEsp ?></span>)</p>
            <p class="text-xl font-bold <?= $pagado ? 'text-green-600' : 'text-red-600' ?>">
              <?= $pagado ? '✅ Pagado' : '❌ Pendiente' ?>
            </p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </form>


  <!-- Tabla de movimientos -->
  <h2 class="text-xl font-semibold mb-4">📋 Movimientos registrados</h2>
  <div class="overflow-x-auto">
    <table class="min-w-full bg-white rounded-lg shadow text-sm">
      <thead>
        <tr class="bg-[#ffe500] text-[#1c190d] font-bold text-left">
          <th class="py-3 px-4">Fecha</th>
          <th class="py-3 px-4">Origen</th>
          <th class="py-3 px-4">Tipo</th>
          <th class="py-3 px-4">Descripción</th>
          <th class="py-3 px-4 text-right">Monto</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($movimientos)): ?>
          <tr><td colspan="5" class="py-4 px-4 text-center text-gray-500">No hay movimientos registrados.</td></tr>
        <?php else: ?>
          <?php foreach ($movimientos as $mov): ?>
            <tr class="border-t hover:bg-gray-50">
              <td class="py-3 px-4"><?= date("d/m/Y", strtotime($mov['fecha'])) ?></td>
              <td class="py-3 px-4">
                <span class="inline-block <?= $mov['fuente'] === 'ahorros' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' ?> px-2 py-1 rounded-full font-semibold">
                  <?= ucfirst($mov['fuente']) ?>
                </span>
              </td>
              <td class="py-3 px-4">
                <?php
                  $desc = $mov['fuente'] === 'ahorros'
                    ? ($tiposAhorros[$mov['tipo']] ?? 'Desconocido')
                    : ($tiposPagos[$mov['tipo']] ?? 'Desconocido');
                  echo '<span class="inline-block bg-gray-100 text-gray-700 px-2 py-1 rounded-full">' . $desc . '</span>';
                ?>
              </td>
              <td class="py-3 px-4"><?= htmlspecialchars($mov['descripcion']) ?></td>
              <td class="py-3 px-4 text-right font-medium <?= $mov['monto'] > 0 ? 'text-green-600' : 'text-red-600' ?>">
                <?= ($mov['monto'] > 0 ? '+' : '-') . '$' . number_format(abs($mov['monto']), 0, ',', '.') ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<footer class="bg-[#ffe500] text-center py-4 mt-10">
  <p class="text-sm font-semibold text-[#1c190d]">&copy; 2025 Mi Cóndor - Grupo Scout Cóndores 123.</p>
</footer>

<script>
  const toggle = document.getElementById('menuToggle');
  if (toggle) {
    toggle.addEventListener('click', () => {
      document.getElementById('menu').classList.toggle('hidden');
    });
  }
</script>
<!-- Spinner overlay -->
<div id="spinnerOverlay" class="hidden fixed inset-0 bg-white bg-opacity-90 flex items-center justify-center z-50">
  <div class="relative w-24 h-24">
    <!-- Logo fijo en el centro -->
    <img src="../../uploads/logo-simplificado.png" alt="Cargando" class="absolute w-16 h-16 top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-10">

    <!-- Loader giratorio alrededor del logo -->
    <div class="absolute w-24 h-24 border-[6px] border-yellow-400 border-t-transparent rounded-full animate-spin-slow z-0"></div>
  </div>
</div>

<script>
  const form = document.querySelector("form");
  const spinner = document.getElementById("spinnerOverlay");

  if (form) {
    form.addEventListener("submit", function () {
      spinner.classList.remove("hidden");
    });
  }
</script>

<style>
  @keyframes spin-slow {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
  .animate-spin-slow {
    animation: spin-slow 1.4s linear infinite;
  }
</style>

