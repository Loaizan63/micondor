<?php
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

    if (!isset($_GET['eventID']) || !preg_match('/^[a-zA-Z0-9_-]+$/', $_GET['eventID'])) {
        exit("Evento inválido.");
    }

    $eventID = $_GET['eventID'];

    // Obtener datos del evento
    $stmt = $connection->prepare("SELECT * FROM eventos WHERE eventID = ?");
    $stmt->bind_param("s", $eventID);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) exit("Evento no encontrado.");
    $event = $res->fetch_assoc();

    // Obtener autorizaciones
    $stmtAuth = $connection->prepare("SELECT * FROM autorizaciones WHERE eventID = ?");
    $stmtAuth->bind_param("s", $eventID);
    $stmtAuth->execute();
    $autorizaciones = $stmtAuth->get_result();

} catch (Exception $e) {
    exit("Error de autenticación: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($event['title']) ?> | Detalles del Evento</title>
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
      <span class="text-lg font-semibold">Mi Cóndor | Detalles del Evento</span>
    </div>
    <a href="index.php" class="text-sm bg-[#ffe500] text-[#1c190d] px-4 py-2 rounded hover:bg-yellow-300">← Volver</a>
  </div>
</header>

<main class="max-w-5xl mx-auto p-6 space-y-10">
  <div class="bg-white rounded-2xl shadow-lg p-6">
    <div class="flex flex-col md:flex-row gap-6">
      <div class="w-full md:w-1/3 flex justify-center items-center">
        <img src="<?= !empty($event['image']) ? 'https://loaiza.cloud/uploads/eventos/' . $event['image'] : 'https://loaiza.cloud/uploads/eventos/default.png' ?>" alt="Evento" class="w-40 h-40 object-contain border rounded shadow" />
      </div>
      <div class="w-full md:w-2/3 space-y-2">
        <h2 class="text-2xl font-bold"><?= htmlspecialchars($event['title']) ?></h2>
        <p class="text-gray-700 whitespace-pre-line"><?= nl2br(htmlspecialchars($event['description'])) ?></p>
        <p><strong>📍 Lugar:</strong> <?= htmlspecialchars($event['location']) ?></p>
        <p><strong>📅 Fecha:</strong> <?= date("d/m/Y h:i A", strtotime($event['date'])) ?>
          <?php if (!empty($event['untill'])): ?> – <?= date("d/m/Y h:i A", strtotime($event['untill'])) ?><?php endif; ?>
        </p>
        <p><strong>💰 Costo:</strong> $<?= number_format($event['cost'], 0, ',', '.') ?></p>
        <?php if ($event['incl-comida']): ?><p class="text-green-600">🍽 Incluye comida</p><?php endif; ?>
        <?php if ($event['incl-trans']): ?><p class="text-blue-600">🚌 Incluye transporte</p><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="bg-white rounded-2xl shadow-lg p-6">
    <h3 class="text-xl font-semibold mb-4">Autorizaciones registradas</h3>
    <?php if ($autorizaciones->num_rows === 0): ?>
      <p class="text-gray-500">No hay scouts inscritos aún.</p>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="min-w-full text-sm table-auto border-collapse">
          <thead>
            <tr class="bg-gray-100 text-left">
              <th class="px-4 py-2">#</th>
              <th class="px-4 py-2">Nombre</th>
              <th class="px-4 py-2">Apellido</th>
              <th class="px-4 py-2">Código</th>
              <th class="px-4 py-2">Fecha</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <?php $i = 1; while ($row = $autorizaciones->fetch_assoc()): ?>
              <tr>
                <td class="px-4 py-2"><?= $i++ ?></td>
                <td class="px-4 py-2"><?= htmlspecialchars($row['Name']) ?></td>
                <td class="px-4 py-2"><?= htmlspecialchars($row['last_name']) ?></td>
                <td class="px-4 py-2"><?= htmlspecialchars($row['autId']) ?></td>
                <td class="px-4 py-2"><?= date('d/m/Y', strtotime($row['fecha'] ?? $row['created_at'] ?? 'now')) ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</main>

</body>
</html>
