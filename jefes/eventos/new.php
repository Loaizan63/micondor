<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);
require '../../config/config.php';
require '../../config/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY';

if (empty($_SESSION['jwt'])) {
    header("Location: ../../../secure/login.php");
    exit;
}

try {
    $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
    $user_id = (int)$decoded->user_id;

    // Obtener función activa
    $stmt = $connection->prepare("SELECT * FROM funcion WHERE scoutID = ? AND date_until IS NULL ORDER BY date_since DESC LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) exit("No tienes una función activa.");

    $funcion = $res->fetch_assoc();
    $codigoFuncion = (int)$funcion['funcion'];

    // Mapear función a texto y número
    $mapaTexto = [
        0 => 'Grupo',
        1 => 'Manada', 5 => 'Manada',
        2 => 'Tropa', 6 => 'Tropa',
        3 => 'Comunidad', 7 => 'Comunidad',
        4 => 'Clan', 8 => 'Clan'
    ];

    $mapaNumero = [
        'Manada' => 1,
        'Tropa' => 2,
        'Comunidad' => 3,
        'Clan' => 4,
        'Grupo' => 0
    ];

    $ramaTexto = $mapaTexto[$codigoFuncion] ?? 'Desconocido';
    $ramaNumerica = $mapaNumero[$ramaTexto] ?? -1;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $tipo_evento = $_POST['tipo_evento'] ?? 'interno';
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $date = $_POST['date'] ?? null;
        $untill = $_POST['untill'] ?? null;
        $limite = $_POST['limite'] ?? null;
        $location = trim($_POST['location'] ?? '');
        $arrive_location = trim($_POST['arrive_location'] ?? '');
        $leave_location = trim($_POST['leave_location'] ?? '');
        // Elimina puntos (.) como separadores de mil y comas (,) como separadores decimales si se usan
        $costRaw = str_replace(['.', ','], ['', ''], $_POST['cost'] ?? '0');
        $cost = intval($costRaw); // Guardar en pesos colombianos directamente
        $incl_comida = isset($_POST['comida']) ? 1 : 0;
        $incl_trans = isset($_POST['transporte']) ? 1 : 0;
        $eventID = substr(md5(uniqid(rand(), true)), 0, 10);
        $status = 1;

        // Secciones
        $secciones = $_POST['section'] ?? [];
        $seccionesNumeros = array_map(fn($s) => $mapaNumero[$s] ?? -1, $secciones);

        // Agregar automáticamente la rama principal del jefe
        if ($codigoFuncion === 0) {
            // Jefe de Grupo: todas las ramas
            $seccionesNumeros = [1, 2, 3, 4];
        } else {
            if (!in_array($ramaNumerica, $seccionesNumeros)) {
                $seccionesNumeros[] = $ramaNumerica;
            }
        }
        $section = implode(',', array_unique($seccionesNumeros));

        $eventBy = ($tipo_evento === 'interno') ? $ramaTexto : ($_POST['eventByManual'] ?? '');

        // Subir imagen
        $image = '';
        if (!empty($_FILES['image']['name'])) {
            $filename = uniqid() . "_" . basename($_FILES["image"]["name"]);
            $target_path = __DIR__ . "/../../../uploads/eventos/" . $filename;
            if (!is_dir(dirname($target_path))) mkdir(dirname($target_path), 0775, true);
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_path)) $image = $filename;
        }

        // Guardar evento
        $stmt = $connection->prepare("INSERT INTO eventos (
            eventID, title, image, description, date, untill, limite, section, eventBy, status,
            cost, `incl-trans`, `incl-comida`, location, arrive_location, leave_location
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->bind_param(
            "sssssssssidissss",
            $eventID, $title, $image, $description, $date, $untill, $limite, $section,
            $eventBy, $status, $cost, $incl_trans, $incl_comida, $location, $arrive_location, $leave_location
        );

        if ($stmt->execute()) {
            header("Location: index.php?ok=1");
            exit;
        } else {
            die("Error al guardar evento: " . $stmt->error);
        }
    }
} catch (Exception $e) {
    exit("Token inválido: " . $e->getMessage());
}
?>



<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Crear Evento | Mi Cóndor</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="../../../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Lexend', sans-serif; }
    input[type="file"]::file-selector-button { display: none; }
  </style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] min-h-screen">

<header class="bg-[#1c190d] text-white shadow sticky top-0 z-50">
  <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-4">
    <div class="flex items-center gap-4">
      <img src="../../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10 object-contain">
      <span class="text-lg font-semibold">Mi Cóndor · Nuevo Evento</span>
    </div>
    <button id="menuToggle" class="md:hidden text-white text-2xl">&#9776;</button>
    <nav id="menu" class="hidden md:flex flex-col md:flex-row gap-4 md:items-center absolute md:static bg-[#1c190d] w-full md:w-auto left-0 top-full p-4 md:p-0 z-40 shadow md:shadow-none">
      <a href="../" class="text-sm hover:text-[#ffe500]">Inicio</a>
      <a href="../mis-scouts.php" class="text-sm hover:text-[#ffe500]">Mis Scouts</a>
      <a href="../Mi-perfil.php" class="text-sm hover:text-[#ffe500]">Mi Perfil</a>
      <a href="../../secure/logout.php" class="bg-[#ffe500] text-[#1c190d] px-4 py-2 rounded hover:bg-yellow-300 text-sm">Cerrar sesión</a>
    </nav>
  </div>
</header>

<main class="max-w-6xl mx-auto px-4 py-10">
  <h1 class="text-2xl font-bold text-center mb-6">Crear Evento</h1>
  <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-white p-6 rounded-xl shadow">

    <!-- Imagen -->
    <div class="col-span-2">
      <label class="block mb-2 font-semibold">Imagen del evento</label>
      <div id="dropzone" class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-black cursor-pointer">
        <p class="text-gray-500 text-sm">Haz clic o suelta una imagen aquí</p>
        <input type="file" name="image" id="imageInput" accept="image/*" class="hidden">
      </div>
      <img id="previewImage" src="#" class="hidden w-32 mt-4 mx-auto rounded shadow" alt="preview">
    </div>

    <div>
      <label class="block font-medium">Título</label>
      <input type="text" name="title" required class="w-full border rounded px-3 py-2">
    </div>

    <div>
      <label class="block font-medium">Tipo de Evento</label>
      <select name="tipo_evento" id="tipo_evento" class="w-full border rounded px-3 py-2">
        <option value="interno">Interno (por sección)</option>
        <option value="externo">Externo</option>
      </select>
    </div>

    <div id="externoContainer" class="hidden">
      <label class="block font-medium">Responsable (eventBy)</label>
      <input type="text" name="eventByManual" class="w-full border rounded px-3 py-2">
    </div>

    <div class="col-span-2">
      <label class="block font-medium">Descripción</label>
      <textarea name="description" rows="3" class="w-full border rounded px-3 py-2"></textarea>
    </div>

    <div>
      <label class="block font-medium">Fecha de inicio</label>
      <input type="datetime-local" name="date" class="w-full border rounded px-3 py-2">
    </div>

    <div>
      <label class="block font-medium">Fecha finalización</label>
      <input type="datetime-local" name="untill" class="w-full border rounded px-3 py-2">
    </div>

    <div>
      <label class="block font-medium">Fecha límite inscripción</label>
      <input type="datetime-local" name="limite" class="w-full border rounded px-3 py-2">
    </div>

<div class="col-span-2">
  <label class="block font-medium">Ramas del evento</label>
  <select name="section[]" multiple class="w-full border rounded px-3 py-2">
    <option value="Manada">Manada</option>
    <option value="Tropa">Tropa</option>
    <option value="Comunidad">Comunidad</option>
    <option value="Clan">Clan</option>
    <option value="Grupo">Grupo</option>
  </select>
  <p class="text-sm text-gray-500 mt-1">
    Selecciona las ramas adicionales.<br>
    <strong>Tu rama principal (<?= htmlspecialchars($ramaTexto) ?>) se incluirá automáticamente.</strong>
  </p>
</div>

    <div>
      <label class="block font-medium">Ubicación</label>
      <input type="text" name="location" class="w-full border rounded px-3 py-2">
    </div>

    <div>
      <label class="block font-medium">Lugar de llegada</label>
      <input type="text" name="arrive_location" class="w-full border rounded px-3 py-2">
    </div>

    <div>
      <label class="block font-medium">Lugar de salida</label>
      <input type="text" name="leave_location" class="w-full border rounded px-3 py-2">
    </div>

    <div>
      <label class="block font-medium">Costo ($ COP)</label>
      <input type="text" name="cost" id="costInput" placeholder="$0" class="w-full border rounded px-3 py-2">
    </div>

    <div class="flex items-center gap-6 col-span-2">
      <label><input type="checkbox" name="comida" class="mr-2"> Incluye comida</label>
      <label><input type="checkbox" name="transporte" class="mr-2"> Incluye transporte</label>
    </div>

    <div class="col-span-2 text-right">
      <button class="bg-[#1c190d] text-white px-6 py-2 rounded hover:bg-black transition">Guardar evento</button>
    </div>
  </form>
</main>

<script>
  const tipoSelect = document.getElementById("tipo_evento");
  const externoContainer = document.getElementById("externoContainer");
  tipoSelect.addEventListener("change", () => {
    externoContainer.classList.toggle("hidden", tipoSelect.value !== 'externo');
  });

const dropzone = document.getElementById("dropzone");
const imageInput = document.getElementById("imageInput");
const preview = document.getElementById("previewImage");

dropzone.addEventListener("click", () => imageInput.click());

dropzone.addEventListener("dragover", (e) => {
  e.preventDefault();
  dropzone.classList.add("border-black", "bg-gray-100");
});

dropzone.addEventListener("dragleave", () => {
  dropzone.classList.remove("border-black", "bg-gray-100");
});

dropzone.addEventListener("drop", (e) => {
  e.preventDefault();
  dropzone.classList.remove("border-black", "bg-gray-100");

  const file = e.dataTransfer.files[0];
  if (file && file.type.startsWith("image/")) {
    imageInput.files = e.dataTransfer.files;

    const reader = new FileReader();
    reader.onload = (e) => {
      preview.src = e.target.result;
      preview.classList.remove("hidden");
    };
    reader.readAsDataURL(file);
  }
});

imageInput.addEventListener("change", () => {
  const file = imageInput.files[0];
  if (file) {
    const reader = new FileReader();
    reader.onload = (e) => {
      preview.src = e.target.result;
      preview.classList.remove("hidden");
    };
    reader.readAsDataURL(file);
  }
});

</script>
</body>
</html>
