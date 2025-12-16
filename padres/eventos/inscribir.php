<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);
require '../../config/config.php';
require '../../config/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY';
date_default_timezone_set('America/Bogota');

if (!isset($_SESSION['jwt'])) {
  header("Location: ../../secure/login.php");
  exit;
}

function nombreRama($codigo) {
  $map = [
    '1' => 'Manada',
    '2' => 'Tropa',
    '3' => 'Comunidad',
    '4' => 'Clan',
    '5' => 'Grupo'
  ];
  return $map[$codigo] ?? 'Desconocida';
}

function fechaFormateada($fecha) {
  $dias = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
  $meses = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
  $dt = new DateTime($fecha);
  return $dias[$dt->format('w')] . ', ' . $dt->format('j') . ' de ' . $meses[$dt->format('n') - 1] . ' de ' . $dt->format('Y');
}

try {
  $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
  $user_id = (int)$decoded->user_id;

  $stmt = $connection->prepare("SELECT * FROM padres WHERE userID = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $parent = $stmt->get_result()->fetch_assoc();
  if (!$parent) exit("Acceso denegado.");

  if (!isset($_GET['scoutID'], $_GET['eventID'])) exit("Parámetros incompletos.");
  $scoutID = (int)$_GET['scoutID'];
  $eventID = $_GET['eventID'];

  $stmt = $connection->prepare("SELECT * FROM scouts WHERE scoutID = ? AND parentID = ?");
  $stmt->bind_param("ii", $scoutID, $user_id);
  $stmt->execute();
  $scout = $stmt->get_result()->fetch_assoc();
  if (!$scout) exit("Scout no válido.");

  $stmt = $connection->prepare("SELECT * FROM eventos WHERE eventID = ?");
  $stmt->bind_param("s", $eventID);
  $stmt->execute();
  $event = $stmt->get_result()->fetch_assoc();
  if (!$event) exit("Evento no encontrado.");

  $ramasPermitidas = array_map('trim', explode(',', $event['section']));
  if (!in_array($scout['rama'], $ramasPermitidas)) {
    exit("Este evento no aplica para la sección de tu scout.");
  }

  $stmt = $connection->prepare("SELECT Id FROM autorizaciones WHERE scoutID = ? AND eventID = ?");
  $stmt->bind_param("is", $scoutID, $eventID);
  $stmt->execute();
  $yaInscrito = $stmt->get_result()->num_rows > 0;

  $registroAbierto = (new DateTime() <= new DateTime($event['limite']));

  if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$yaInscrito && $registroAbierto) {
    $autId = substr(md5(uniqid(rand(), true)), 0, 10);
    $stmt = $connection->prepare("INSERT INTO autorizaciones (autId, scoutID, eventID, Name, last_name) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sisss", $autId, $scoutID, $eventID, $scout['Name'], $scout['Last_name']);
    $stmt->execute();
    header("Location: generar_autorizacion.php?autId=$autId");
    exit;
  }

} catch (Exception $e) {
header("Location: https://loaiza.cloud/prueba/secure/login.php?expired=1");
exit;
}

// Preparar sección de texto
$ramasTexto = array_map('nombreRama', explode(',', $event['section']));
$textoSecciones = implode(', ', $ramasTexto);
?>

<!-- HTML a partir de aquí -->
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Inscripción a Evento | Mi Cóndor</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="../../../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <style>body { font-family: 'Lexend', sans-serif; }</style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] min-h-screen">
<header class="bg-[#1c190d] text-white shadow sticky top-0 z-50">
  <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-4">
    <div class="flex items-center gap-4">
      <img src="../../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10 object-contain">
      <span class="text-lg font-semibold">Mi Cóndor · Inscripción a Evento</span>
    </div>
    <button id="menuToggle" class="md:hidden text-white text-2xl">&#9776;</button>
    <nav id="menu" class="hidden md:flex flex-col md:flex-row gap-4 md:items-center absolute md:static bg-[#1c190d] w-full md:w-auto left-0 top-full p-4 md:p-0 z-40 shadow md:shadow-none">
      <a href="../" class="text-sm hover:text-[#ffe500]">Inicio</a>
      <a href="../mis-scouts.php" class="text-sm hover:text-[#ffe500]">Mis Scouts</a>
      <a href="../eventos" class="text-sm hover:text-[#ffe500]">Eventos</a>
      <a href="certificados.php" class="text-sm hover:text-[#ffe500]">Certificados</a>
      <a href="../Mi-perfil.php" class="text-sm hover:text-[#ffe500]">Mi Perfil</a>
      <a href="../../../secure/logout.php" class="bg-[#ffe500] text-[#1c190d] px-4 py-2 rounded hover:bg-yellow-300 text-sm">Cerrar sesión</a>
    </nav>
  </div>
</header>

<main class="max-w-5xl mx-auto px-4 py-10">
  <div class="bg-white shadow-xl rounded-2xl border border-gray-200 overflow-hidden grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Imagen -->
    <div class="h-64 md:h-auto bg-gray-100">
      <img src="<?= !empty($event['image']) ? 'https://loaiza.cloud/uploads/eventos/' . $event['image'] : '../../../uploads/eventos/default.png' ?>" 
           alt="Evento" class="object-cover w-full h-full rounded-t-2xl md:rounded-tr-none md:rounded-l-2xl">
    </div>

    <!-- Info -->
    <div class="p-6 flex flex-col justify-between space-y-4">
      <div>
        <h2 class="text-2xl font-bold"><?= htmlspecialchars($event['title']) ?></h2>
        <p class="text-sm text-gray-700 mb-4"><?= nl2br(htmlspecialchars($event['description'])) ?></p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm text-gray-800">
          <p><span class="font-semibold">📍 Lugar:</span> <?= htmlspecialchars($event['location']) ?></p>
          <p><span class="font-semibold">📅 Fecha:</span> <?= fechaFormateada($event['date']) ?><?php if (!empty($event['untill'])): ?> - <?= fechaFormateada($event['untill']) ?><?php endif; ?></p>
          <p><span class="font-semibold">⏳ Límite inscripción:</span> <?= fechaFormateada($event['limite']) ?></p>
          <p><span class="font-semibold">💰 Costo:</span> <?= $event['cost'] > 0 ? '$' . number_format($event['cost'], 0, ',', '.') : 'Gratuito' ?></p>
          <p><span class="font-semibold">📍 Salida:</span> <?= htmlspecialchars($event['leave_location']) ?></p>
          <p><span class="font-semibold">📍 Llegada:</span> <?= htmlspecialchars($event['arrive_location']) ?></p>
          <p><span class="font-semibold">👥 Secciones:</span> <?= $textoSecciones ?></p>
          <p><span class="font-semibold">📌 Jefatura:</span> <?= htmlspecialchars($event['eventBy']) ?></p>
        </div>
        <?php if ($event['incl-comida']): ?><p class="text-green-700 font-medium mt-2">🍽 Incluye comida.</p><?php endif; ?>
        <?php if ($event['incl-trans']): ?><p class="text-blue-700 font-medium">🚌 Incluye transporte.</p><?php endif; ?>
      </div>

      <div>
        <hr class="my-4 border-gray-300">
        <?php if (!$registroAbierto): ?>
          <p class="text-red-600 font-semibold text-center">⏳ El plazo de inscripción ha finalizado.</p>
        <?php elseif ($yaInscrito): ?>
          <div class="text-center">
            <img src="../../../../uploads/autorizado.png" alt="Autorizado" class="mx-auto w-32">
            <p class="text-green-600 font-semibold mt-3">Ya estás inscrito a este evento.</p>
          </div>
        <?php else: ?>
          <form method="POST" class="mt-4">
            <button type="submit"
              class="w-full bg-[#ffe500] text-[#1c190d] font-semibold py-3 rounded-full hover:bg-yellow-300 transition duration-200 shadow-md">
              ✅ Confirmar inscripción al evento
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>

<div id="spinnerOverlay" class="hidden fixed inset-0 bg-white bg-opacity-90 flex items-center justify-center z-50">
  <div class="relative w-24 h-24">
    <img src="../../../uploads/logo-simplificado.png" alt="Cargando" class="absolute w-16 h-16 top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-10">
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
</body>
</html>
