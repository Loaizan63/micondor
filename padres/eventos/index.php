<?php
session_start();
require '../../config/config.php';
require '../../config/vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY';

if (!isset($_SESSION['jwt'])) {
  header("Location: ../../secure/login.php");
  exit;
}

// Función para validar si la rama del scout está permitida
function ramaPermitida($sectionString, $ramaScout) {
  $secciones = array_map('trim', explode(',', $sectionString));
  return in_array((string)$ramaScout, $secciones, true);
}

try {
  $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
  $user_id = (int)$decoded->user_id;

  // Obtener datos del padre
  $stmt = $connection->prepare("SELECT * FROM padres WHERE userID = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $res = $stmt->get_result();
  if ($res->num_rows === 0) exit("Acceso no autorizado.");

  // Obtener scouts del padre
  $stmtScouts = $connection->prepare("SELECT * FROM scouts WHERE parentID = ?");
  $stmtScouts->bind_param("i", $user_id);
  $stmtScouts->execute();
  $resScouts = $stmtScouts->get_result();
  $scouts = $resScouts->fetch_all(MYSQLI_ASSOC);

  if (!isset($_GET['scoutID'])) {
    $mostrarFormulario = true;
  } else {
    $mostrarFormulario = false;
    $scoutID = (int)$_GET['scoutID'];

    // Validar propiedad del scout
    $stmt = $connection->prepare("SELECT * FROM scouts WHERE scoutID = ? AND parentID = ?");
    $stmt->bind_param("ii", $scoutID, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) exit("Scout no válido.");
    $scout = $res->fetch_assoc();

    // Calcular edad
    $fechaNacimiento = new DateTime($scout['born_date']);
    $edad = $fechaNacimiento->diff(new DateTime())->y;

    // Obtener eventos
    $stmtEventos = $connection->prepare("SELECT * FROM eventos ORDER BY date DESC");
    $stmtEventos->execute();
    $resEventos = $stmtEventos->get_result();

    $eventos_futuros = [];
    $eventos_pasados = [];
    $ahora = new DateTime();

    while ($evento = $resEventos->fetch_assoc()) {
      $permitido = false;

      // Validar por sección múltiple o edad
      if (!empty($evento['section'])) {
        $permitido = ramaPermitida($evento['section'], $scout['rama']);
      } else {
        $permitido = (
          $edad >= (int)$evento['age_from'] &&
          $edad <= (int)$evento['age_untill']
        );
      }

      if ($permitido) {
        $limite = new DateTime($evento['limite']);
        if ($limite >= $ahora) {
          $eventos_futuros[] = $evento;
        } else {
          $eventos_pasados[] = $evento;
        }
      }
    }
  }

} catch (Exception $e) {
header("Location: https://loaiza.cloud/prueba/secure/login.php?expired=1");
exit;
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Eventos | Mi Cóndor</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="icon" href="../../../uploads/logo-simplificado.png" type="image/png" />
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <style>body { font-family: 'Lexend', sans-serif; }</style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] min-h-screen">
<header class="bg-[#1c190d] text-white shadow sticky top-0 z-50">
  <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-4">
    <div class="flex items-center gap-4">
      <img src="../../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10 object-contain">
      <span class="text-lg font-semibold">Mi Cóndor · Eventos</span>
    </div>
    <button id="menuToggle" class="md:hidden text-white text-2xl">&#9776;</button>
    <nav id="menu" class="hidden md:flex flex-col md:flex-row gap-4 md:items-center absolute md:static bg-[#1c190d] w-full md:w-auto left-0 top-full p-4 md:p-0 z-40 shadow md:shadow-none">
      <a href="../" class="text-sm hover:text-[#ffe500]">Inicio</a>
       <a href="../mis-scouts.php" class="text-sm hover:text-[#ffe500]">Mis Scouts</a>
       <a href="certificados.php" class="text-sm hover:text-[#ffe500]">Certificados</a>
       <a href="../Mi-perfil.php" class="text-sm hover:text-[#ffe500]">Mi Perfil</a>
      <a href="../../../secure/logout.php" class="bg-[#ffe500] text-[#1c190d] px-4 py-2 rounded hover:bg-yellow-300 text-sm">Cerrar sesión</a>
    </nav>
  </div>
</header>

<main class="max-w-6xl mx-auto px-4 py-10">

  <?php if ($mostrarFormulario): ?>
    <h2 class="text-2xl font-bold mb-6 text-[#1c190d]">Selecciona a tu hijo(a) para ver eventos</h2>

    <form method="GET" class="max-w-md mx-auto space-y-4 bg-white p-6 rounded-xl shadow-lg border border-gray-200">
      <label for="scoutID" class="block font-medium text-gray-800">Scout:</label>
      <select name="scoutID" id="scoutID" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring focus:ring-yellow-400">
        <option value="">Selecciona un scout</option>
        <?php foreach ($scouts as $s): ?>
          <option value="<?= $s['scoutID'] ?>"><?= htmlspecialchars($s['name']) ?> <?= htmlspecialchars($s['Last_name']) ?></option>
        <?php endforeach; ?>
      </select>

      <button type="submit" class="w-full bg-[#ffe500] text-black py-2 rounded hover:bg-yellow-300 font-semibold transition">
        Ver eventos
      </button>
    </form>

  <?php else: ?>

    <h2 class="text-2xl font-bold mb-6 text-[#1c190d]">Eventos disponibles para <span class="text-gray-800"><?= htmlspecialchars($scout['name']) ?></span></h2>

    <?php if (empty($eventos_futuros)): ?>
      <div class="text-gray-500 text-center bg-yellow-50 border border-yellow-200 rounded p-4">
        No hay eventos disponibles actualmente para este scout.
      </div>
    <?php else: ?>
      <div class="overflow-x-auto rounded-lg shadow-lg border border-gray-200 mb-10">
        <table class="min-w-full divide-y divide-gray-200 bg-white text-sm text-gray-800">
          <thead class="bg-[#1c190d] text-white">
            <tr>
              <th class="px-4 py-3 text-left">Imagen</th>
              <th class="px-4 py-3 text-left">Título</th>
              <th class="px-4 py-3 text-left">Descripción</th>
              <th class="px-4 py-3 text-left">Fecha del evento</th>
              <th class="px-4 py-3 text-left">
                  Limite de Inscripción</th>
              <th class="px-4 py-3 text-left">Lugar Del Evento</th>
              <th class="px-4 py-3 text-left">Estado</th>
              <th class="px-4 py-3 text-center">Acción</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <?php foreach ($eventos_futuros as $ev): ?>
              <tr class="hover:bg-gray-50 transition">
                <td class="px-4 py-3">
                  <img src="<?= !empty($ev['image']) ? '../../../uploads/eventos/' . $ev['image'] : '../../../uploads/eventos/default.png' ?>"
                       class="h-20 w-28 object-cover rounded shadow" alt="Evento">
                </td>
                <td class="px-4 py-3 font-semibold"><?= htmlspecialchars($ev['title']) ?></td>
                <td class="px-4 py-3"><?= nl2br(htmlspecialchars(substr($ev['description'], 0, 80))) ?>...</td>
                <td class="px-4 py-3">
                  <?= date("d/m/Y H:i", strtotime($ev['date'])) ?>
                  <?php if (!empty($ev['untill'])): ?> - <?= date("d/m/Y H:i", strtotime($ev['untill'])) ?><?php endif; ?>
                </td>
                <td class="px-4 py-3"><?= date("d/m/Y H:i", strtotime($ev['limite'])) ?></td>
                <td class="px-4 py-3"><?= htmlspecialchars($ev['location']) ?></td>
                <td class="px-4 py-3 font-bold">
                 <p>Funcion no definida aun </p>
                </td>
                <td class="px-4 py-3 text-center">
                  <a href="inscribir.php?eventID=<?= $ev['eventID'] ?>&scoutID=<?= $scout['scoutID'] ?>"
                     class="inline-block bg-[#ffe500] hover:bg-yellow-300 text-black font-semibold px-4 py-2 rounded shadow transition">
                    Inscribir
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <?php if (!empty($eventos_pasados)): ?>
      <h3 class="text-xl font-bold mt-10 text-gray-600">⚫ Eventos pasados</h3>
      <div class="overflow-x-auto mt-4">
        <table class="min-w-full divide-y divide-gray-200 bg-gray-100 text-sm text-gray-700 opacity-80">
          <thead class="bg-gray-300 text-left text-gray-700">
            <tr>
              <th class="px-4 py-3">Imagen</th>
              <th class="px-4 py-3">Título</th>
              <th class="px-4 py-3">Fecha</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-300">
            <?php foreach ($eventos_pasados as $ev): ?>
              <tr>
                <td class="px-4 py-3">
                  <img src="<?= !empty($ev['image']) ? '../../../uploads/eventos/' . $ev['image'] : '../../../uploads/eventos/default.png' ?>"
                       class="h-16 w-24 object-cover rounded" alt="Evento pasado">
                </td>
                <td class="px-4 py-3 font-semibold"><?= htmlspecialchars($ev['title']) ?></td>
                <td class="px-4 py-3"><?= date("d/m/Y", strtotime($ev['date'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

  <?php endif; ?>
</main>

<!-- Spinner overlay -->
<div id="spinnerOverlay" class="hidden fixed inset-0 bg-white bg-opacity-90 flex items-center justify-center z-50">
  <div class="relative w-24 h-24">
    <!-- Logo fijo en el centro -->
    <img src="../../../uploads/logo-simplificado.png" alt="Cargando" class="absolute w-16 h-16 top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-10">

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

</body>
</html>
