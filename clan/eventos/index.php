<?php
session_start();
require '../../config/config.php';
require '../../config/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY';

// Validar JWT
if (!isset($_SESSION['jwt'])) {
  header("Location: ../../secure/login.php");
  exit;
}

try {
  $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
  $user_id = (int)$decoded->user_id;

  // Obtener datos del clan
  $stmt = $connection->prepare("SELECT * FROM clan WHERE scoutID = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $res = $stmt->get_result();
  if ($res->num_rows === 0) exit("Acceso no autorizado.");

  $clan = $res->fetch_assoc();
  $edad = (new DateTime($clan['born_date']))->diff(new DateTime())->y;
  $rama = 4;

  // Cargar eventos
  $stmtEventos = $connection->prepare("SELECT * FROM eventos ORDER BY date DESC");
  $stmtEventos->execute();
  $resEventos = $stmtEventos->get_result();

  $eventos_futuros = [];
  $eventos_pasados = [];
  $ahora = new DateTime();

  function ramaPermitida($sectionString, $ramaScout) {
    $secciones = array_map('trim', explode(',', $sectionString));
    return in_array((string)$ramaScout, $secciones, true);
  }

  while ($evento = $resEventos->fetch_assoc()) {
    $permitido = false;

    if (!empty($evento['section'])) {
      $permitido = ramaPermitida($evento['section'], $rama);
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

} catch (Exception $e) {
  header("Location: ../../secure/login.php?expired=1");
  exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Eventos | Mi Cóndor</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="icon" href="../../../uploads/logo-simplificado.png" />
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
    <a href="../../secure/logout.php" class="bg-[#ffe500] text-[#1c190d] px-4 py-2 rounded hover:bg-yellow-300 text-sm">Cerrar sesión</a>
  </div>
</header>

<main class="max-w-6xl mx-auto px-4 py-10">
  <h2 class="text-2xl font-bold mb-6 text-[#1c190d]">Eventos disponibles para <?= htmlspecialchars($clan['name']) ?></h2>

  <?php if (empty($eventos_futuros)): ?>
    <div class="text-gray-500 text-center bg-yellow-50 border border-yellow-200 rounded p-4">
      No hay eventos disponibles actualmente para ti.
    </div>
  <?php else: ?>
    <div class="overflow-x-auto rounded-lg shadow-lg border border-gray-200 mb-10">
      <table class="min-w-full divide-y divide-gray-200 bg-white text-sm text-gray-800">
        <thead class="bg-[#1c190d] text-white">
          <tr>
            <th class="px-4 py-3">Imagen</th>
            <th class="px-4 py-3">Título</th>
            <th class="px-4 py-3">Descripción</th>
            <th class="px-4 py-3">Fecha</th>
            <th class="px-4 py-3">Inscripción hasta</th>
            <th class="px-4 py-3">Lugar</th>
            <th class="px-4 py-3 text-center">Acción</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <?php foreach ($eventos_futuros as $ev): ?>
            <tr class="hover:bg-gray-50">
              <td class="px-4 py-3">
                <img src="<?= !empty($ev['image']) ? '../../../uploads/eventos/' . $ev['image'] : '../../../uploads/eventos/default.png' ?>" class="h-20 w-28 object-cover rounded shadow" alt="Evento">
              </td>
              <td class="px-4 py-3 font-semibold"><?= htmlspecialchars($ev['title']) ?></td>
              <td class="px-4 py-3"><?= nl2br(htmlspecialchars(substr($ev['description'], 0, 80))) ?>...</td>
              <td class="px-4 py-3"><?= date("d/m/Y H:i", strtotime($ev['date'])) ?><?php if (!empty($ev['untill'])): ?> - <?= date("d/m/Y H:i", strtotime($ev['untill'])) ?><?php endif; ?></td>
              <td class="px-4 py-3"><?= date("d/m/Y H:i", strtotime($ev['limite'])) ?></td>
              <td class="px-4 py-3"><?= htmlspecialchars($ev['location']) ?></td>
              <td class="px-4 py-3 text-center">
                <a href="inscribir.php?eventID=<?= $ev['eventID'] ?>&scoutID=<?= $clan['scoutID'] ?>" class="inline-block bg-[#ffe500] hover:bg-yellow-300 text-black font-semibold px-4 py-2 rounded shadow transition">
                  Inscribirme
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
                <img src="<?= !empty($ev['image']) ? '../../../uploads/eventos/' . $ev['image'] : '../../../uploads/eventos/default.png' ?>" class="h-16 w-24 object-cover rounded" alt="Evento pasado">
              </td>
              <td class="px-4 py-3 font-semibold"><?= htmlspecialchars($ev['title']) ?></td>
              <td class="px-4 py-3"><?= date("d/m/Y", strtotime($ev['date'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</main>

</body>
</html>
