<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['jwt'])) {
  header("Location: ../../../secure/login.php");
  exit;
}

require '../../config/config.php';
require '../../config/vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY';

try {
  $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
  $parentID = (int)$decoded->user_id;

  $stmt = $connection->prepare("SELECT * FROM padres WHERE userId = ?");
  $stmt->bind_param("i", $parentID);
  $stmt->execute();
  $resPadre = $stmt->get_result();
  if ($resPadre->num_rows === 0) {
    exit("Acudiente no encontrado.");
  }
  $padre = $resPadre->fetch_assoc();

  $ramaLabels = [
    1 => 'Manada',
    2 => 'Tropa',
    3 => 'Comunidad',
    4 => 'Clan',
    5 => 'Grupo'
  ];

  $stmt2 = $connection->prepare("SELECT Name, Last_name, rama FROM scouts WHERE parentID = ?");
  $stmt2->bind_param("i", $parentID);
  $stmt2->execute();
  $resScout = $stmt2->get_result();

  if ($resScout->num_rows === 0) {
    exit("No hay scouts asociados a este acudiente.");
  }

  $scouts = [];
  while ($row = $resScout->fetch_assoc()) {
    $ramaTexto = $ramaLabels[(int)$row['rama']] ?? 'Desconocida';
    $nombreCompleto = $row['Name'] . ' ' . $row['Last_name'] . " (Rama: $ramaTexto)";
    $scouts[] = $nombreCompleto;
  }

  if (count($scouts) > 1) {
    $scoutsList = implode(', ', array_slice($scouts, 0, -1)) . ' y ' . end($scouts);
  } else {
    $scoutsList = $scouts[0];
  }

} catch (Exception $e) {
  exit("Error al procesar datos: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mi Cóndor - Autorización Legal</title>
  <link rel="icon" href="../../../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Lexend', sans-serif; }
  </style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] min-h-screen flex flex-col">
<header class="bg-[#1c190d] text-white shadow sticky top-0 z-50">
  <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-4">
    <div class="flex items-center gap-4">
      <img src="../../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10 object-contain">
      <span class="text-lg font-semibold">Mi Cóndor · Consentimiento Informado</span>
    </div>
    <button id="menuToggle" class="md:hidden text-white text-2xl">&#9776;</button>
    <nav id="menu" class="hidden md:flex flex-col md:flex-row gap-4 md:items-center absolute md:static bg-[#1c190d] w-full md:w-auto left-0 top-full p-4 md:p-0 z-40 shadow md:shadow-none">
      <a href="../../../secure/logout.php" class="bg-[#ffe500] text-[#1c190d] px-4 py-2 rounded hover:bg-yellow-300 text-sm">Cerrar sesión</a>
    </nav>
  </div>
</header>
<main class="bg-[#fcfbf8] text-[#1c190d] font-sans p-6 flex-grow">
  <div class="max-w-3xl mx-auto bg-white p-6 rounded-xl shadow space-y-6 text-sm leading-relaxed relative overflow-hidden" style="padding-top: 12rem;">
    <div class="absolute inset-0 top-0 h-48 bg-cover bg-no-repeat bg-center opacity-10 z-0" style="background-image: url('https://loaiza.cloud/uploads/membrete-grupo.jpg');"></div>

    <h1 class="text-xl font-bold text-center mb-4">AUTORIZACIÓN DE INSCRIPCIÓN Y TRATAMIENTO DE DATOS</h1>
    <p><strong>Grupo Scout Cóndores 123</strong><br>Región Scout Valle<br>Asociación Scouts de Colombia - NIT 860.020.474-3</p>
    <p>
      El Grupo Scout <strong>Cóndores 123</strong>, como organización educativa adscrita a la Asociación Scouts de Colombia,
      solicita a usted, acudiente legal de <strong><?= htmlspecialchars($scoutsList) ?></strong>,
      que formalice su consentimiento para la inscripción, tratamiento de datos personales y uso institucional de información e imágenes del menor.
    </p>
    <p>
      El acudiente <strong><?= htmlspecialchars($padre['name'] . ' ' . $padre['Lname']) ?></strong>, identificado con C.C.
      <strong><?= htmlspecialchars($padre['cc']) ?></strong>, declara haber sido informado de forma clara, completa y oportuna sobre:
    </p>
    <ul class="list-disc list-inside space-y-2">
      <li>La naturaleza de las actividades del Grupo Scout Cóndores 123.</li>
      <li>Los riesgos inherentes a actividades físicas.</li>
      <li>La obligación de mantener afiliación EPS o póliza médica.</li>
      <li>El uso de datos en el sistema "Mi Cóndor" para fines administrativos.</li>
      <li>La posibilidad de contacto para eventos y actividades institucionales.</li>
      <li>El uso no comercial de imágenes del menor para fines educativos.</li>
    </ul>
    <p>
      La información será almacenada conforme a la <strong>Ley 1581 de 2012</strong> sobre protección de datos personales.
    </p>
    <p>
      Esta autorización incluye el uso de <strong>firma electrónica simple</strong>, conforme a la <strong>Ley 527 de 1999</strong> y el <strong>Decreto 2364 de 2012</strong>, capturada mediante trazo digital y almacenada con fecha, IP y hash.
    </p>
    <form method="POST" action="save.php" onsubmit="return prepararFirma()">
      <input type="hidden" name="parentID" value="<?= htmlspecialchars($parentID) ?>">
      <input type="hidden" name="firma" id="input_firma">
      <div class="mt-6">
        <p class="font-semibold">Firma electrónica del acudiente:</p>
        <canvas id="firma" width="500" height="150" class="border border-gray-300 mt-2 rounded"></canvas>
      </div>
      <label class="flex items-start gap-2 mt-4 text-sm">
        <input type="checkbox" id="autorizacion_check" required class="mt-1">
        <span>Confirmo que he leído y acepto los términos y autorizo el uso de mi firma electrónica.</span>
      </label>
      <button class="bg-yellow-400 px-4 py-2 rounded mt-4 hover:bg-yellow-500 w-full">Firmar y Enviar</button>
      <div class="text-center mt-2">
        <button type="button" onclick="limpiarFirma()" class="text-sm text-gray-600 underline">Limpiar firma</button>
      </div>
    </form>
  </div>
</main>
<script>
  const canvas = document.getElementById('firma');
  const ctx = canvas.getContext('2d');
  const autorizacionCheck = document.getElementById('autorizacion_check');
  let drawing = false;

  canvas.addEventListener('mousedown', () => { drawing = true; ctx.beginPath(); });
  canvas.addEventListener('mouseup', () => drawing = false);
  canvas.addEventListener('mouseout', () => drawing = false);
  canvas.addEventListener('mousemove', e => {
    if (!drawing) return;
    const rect = canvas.getBoundingClientRect();
    ctx.lineTo(e.clientX - rect.left, e.clientY - rect.top);
    ctx.stroke();
  });

  function limpiarFirma() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
  }

  function isCanvasEmpty(canvas) {
    const blank = document.createElement('canvas');
    blank.width = canvas.width;
    blank.height = canvas.height;
    return canvas.toDataURL() === blank.toDataURL();
  }

  function prepararFirma() {
    if (!autorizacionCheck.checked) {
      alert("Debes aceptar los términos.");
      return false;
    }
    if (isCanvasEmpty(canvas)) {
      alert("Debes firmar antes de continuar.");
      return false;
    }
    const firmaData = canvas.toDataURL("image/png");
    document.getElementById('input_firma').value = firmaData;
    return true;
  }
</script>
</body>
</html>
