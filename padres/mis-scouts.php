<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../config/config.php';
require '../config/vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY';
if (!isset($_SESSION['jwt'])) {
    header("Location: ../secure/login.php");
    exit;
}

try {
    $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
    $user_id = (int)$decoded->user_id;

    $stmt = $connection->prepare("SELECT name, gender FROM padres WHERE userID = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        http_response_code(403);
        exit("No tienes acceso.");
    }

    $user = $result->fetch_assoc();
    $name = htmlspecialchars($user['name']);
    $gender = (int)$user['gender'];

} catch (Exception $e) {
    exit("Token inválido.");
}

function calcularEdad($fecha_nac) {
    $fecha = new DateTime($fecha_nac);
    $hoy = new DateTime();
    return $fecha->diff($hoy)->y;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['Id'])) {
    $scoutID = (int)$_POST['Id'];
    $nameS = $_POST['name'];
    $lastName = $_POST['Last_name'];
    $cel = $_POST['cel'];
    $email = $_POST['email'];
    $rutaFichaFinal = null;

    if (isset($_FILES['ficha']) && $_FILES['ficha']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../uploads/fichas/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $safeFullname = preg_replace("/[^A-Za-z0-9]/", "", $nameS . $lastName);
        $fileBaseName = "fichaM_" . $safeFullname . "_" . date("Y") . ".pdf";
        $encodedFileName = base64_encode($fileBaseName);
        $rutaFichaFinal = $encodedFileName . ".pdf";
        $rutaAbsoluta = $uploadDir . $rutaFichaFinal;

        if (!move_uploaded_file($_FILES['ficha']['tmp_name'], $rutaAbsoluta)) {
            error_log("❌ Error al mover archivo a: $rutaAbsoluta");
            $rutaFichaFinal = null;
        }
    }

    if ($rutaFichaFinal) {
        $stmtUpdate = $connection->prepare("UPDATE scouts SET name = ?, Last_name = ?, cel = ?, email = ?, ficha = ? WHERE scoutID = ? AND parentID = ?");
        $stmtUpdate->bind_param("ssssssi", $nameS, $lastName, $cel, $email, $rutaFichaFinal, $scoutID, $user_id);
    } else {
        $stmtUpdate = $connection->prepare("UPDATE scouts SET name = ?, Last_name = ?, cel = ?, email = ? WHERE scoutID = ? AND parentID = ?");
        $stmtUpdate->bind_param("ssssii", $nameS, $lastName, $cel, $email, $scoutID, $user_id);
    }

    $stmtUpdate->execute();
}

$stmtScouts = $connection->prepare("SELECT * FROM scouts WHERE parentID = ?");
$stmtScouts->bind_param("i", $user_id);
$stmtScouts->execute();
$resultScouts = $stmtScouts->get_result();


?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mi Cóndor - Mis Scouts</title>
  <link rel="icon" href="../../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <style>body { font-family: 'Lexend', sans-serif; }</style>
</head>
<header class="bg-[#1c190d] text-white shadow sticky top-0 z-50">
  <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-4">
    <div class="flex items-center gap-4">
      <img src="../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10 object-contain">
      <span class="text-lg font-semibold">Mi Cóndor · Mis Scouts</span>
    </div>
    <button id="menuToggle" class="md:hidden text-white text-2xl">&#9776;</button>
    <nav id="menu" class="hidden md:flex flex-col md:flex-row gap-4 md:items-center absolute md:static bg-[#1c190d] w-full md:w-auto left-0 top-full p-4 md:p-0 z-40 shadow md:shadow-none">
      <a href="." class="text-sm hover:text-[#ffe500]">Inicio</a>
      <a href="./eventos" class="text-sm hover:text-[#ffe500]">Eventos</a>
       <a href="certificados.php" class="text-sm hover:text-[#ffe500]">Certificados</a>
       <a href="Mi-perfil.php" class="text-sm hover:text-[#ffe500]">Mi Perfil</a>
      <a href="../secure/logout.php" class="bg-[#ffe500] text-[#1c190d] px-4 py-2 rounded hover:bg-yellow-300 text-sm">Cerrar sesión</a>
    </nav>
  </div>
</header>
<body class="bg-[#fcfbf8] min-h-screen text-[#1c190d] flex flex-col">

<main class="max-w-7xl mx-auto px-4 py-8 flex-1">
  <h2 class="text-2xl font-bold mb-2 text-[#1c190d]">Bienvenid<?= ['o','a','x','@'][$gender] ?? '@'; ?>, <span class="text-[#FF0000]"><?= $name ?></span></h2>
  <p class="text-sm text-gray-600 mb-8">En esta sección puedes ver y gestionar a tus scouts a cargo.</p>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php while ($row = $resultScouts->fetch_assoc()): ?>
      <?php
        $createdAt = "Miembro desde: no definido";
        if (!empty($row['since']) && $row['since'] !== '0000-00-00') {
          try {
            $fecha = new DateTime($row['since']);
            $formatter = new IntlDateFormatter(
              'es_ES', IntlDateFormatter::LONG, IntlDateFormatter::NONE,
              'America/Bogota', IntlDateFormatter::GREGORIAN,
              "'Miembro desde el' d 'de' MMMM 'del' yyyy"
            );
            $createdAt = $formatter->format($fecha);
          } catch (Exception $e) {
            $createdAt = "Miembro desde: fecha inválida";
          }
        }
      ?>
      <div class="bg-white rounded-2xl shadow-lg p-6 flex flex-col justify-between hover:ring-2 hover:ring-[#ffe500] transition-all">
        <!-- Imagen y Nombre -->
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

          <h3 class="text-lg font-bold text-[#1c190d]"><?= htmlspecialchars($row['name']) ?> <?= htmlspecialchars($row['Last_name']) ?></h3>
          <p class="text-sm text-gray-600"><?= $createdAt ?></p>
          <p class="text-sm text-gray-500">🎂 Edad: <?= calcularEdad($row['born_date']) ?> años</p>
          <p class="text-sm text-gray-500">🆔 ID: <?= $row['scoutID'] ?></p>
        </div>

        <!-- Información de contacto -->
        <div class="mt-4 text-sm text-gray-700 space-y-1">
          <p><strong>📱 Celular:</strong> <?= htmlspecialchars($row['cel']) ?></p>
          <p><strong>📧 Email:</strong> <?= htmlspecialchars($row['email']) ?></p>
          <p><strong>🎒 Rama:</strong>
            <?= match($row['rama']) {
              1 => 'Manada',
              2 => 'Tropa',
              3 => 'Comunidad',
              4 => 'Clan',
              default => 'Sin asignar'
            } ?>
          </p>
        </div>

        <!-- Botones -->
        <div class="flex justify-between items-center mt-5">
          <button class="bg-[#ffe500] px-4 py-2 text-sm font-semibold rounded-full text-black hover:bg-yellow-300 transition edit-btn"
                  data-scout='<?= json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>'>
            ✏️ Editar
          </button>

          <div class="flex gap-3 items-center">
            <?php if (!empty($row['ficha'])): ?>
              <a href="../ver/ficha.php?url=<?= urlencode($row['ficha']) ?>" target="_blank" title="Ver ficha médica" aria-label="Ficha médica">
                <img src="../../uploads/ficha-medica.png" class="w-8 h-8" alt="Ficha médica">
              </a>
            <?php endif; ?>

            <a href="cuenta.php?scoutID=<?= $row['scoutID'] ?>" target="_blank" title="Ver estado de cuenta" aria-label="Cuenta">
              <img src="../../uploads/cuentaA.png" class="w-8 h-8" alt="Cuenta Scout">
            </a>
          </div>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</main>

<!-- Modal -->
<div id="modal" class="fixed inset-0 hidden flex items-center justify-center bg-black bg-opacity-50 z-50">
  <div class="bg-white p-6 rounded-lg w-full max-w-md relative">
    <button class="absolute right-4 top-3 text-xl font-bold" onclick="cerrarModal()">×</button>
    <h2 class="text-lg font-semibold mb-4">Editar Scout</h2>
    <form id="formEditar" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="Id" id="Id">
      <div class="grid grid-cols-1 gap-4">
        <input name="Name" id="Name" class="form-input border border-gray-300 rounded p-2" placeholder="Nombre" required>
        <input name="Last_name" id="Last_name" class="form-input border border-gray-300 rounded p-2" placeholder="Apellido" required>
        <input name="cel" id="cel" class="form-input border border-gray-300 rounded p-2" placeholder="Celular" required>
        <input name="email" id="email" class="form-input border border-gray-300 rounded p-2" placeholder="Email" required>

        <div id="drop-zone" class="flex flex-col items-center justify-center border-2 border-dashed border-gray-400 rounded-lg p-4 text-center text-sm text-gray-600 hover:border-yellow-500 cursor-pointer transition">
          <p class="mb-2">Arrastra aquí la ficha médica (PDF)</p>
          <p class="text-xs text-gray-400">O haz clic para seleccionar</p>
          <input type="file" name="ficha" id="fileInput" accept="application/pdf" class="hidden">
        </div>
        <span id="fileName" class="text-xs text-gray-500 text-center"></span>
      </div>
      <div class="text-end mt-4">
        <button type="submit" class="bg-[#1c190d] text-white px-4 py-2 rounded hover:bg-black">Guardar</button>
      </div>
    </form>
  </div>
</div>

<!-- Toast -->
<div id="toast" class="fixed top-5 right-5 hidden items-center gap-3 bg-green-600 text-white px-5 py-3 rounded-lg shadow-lg z-50 transition-all duration-300">
  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
  </svg>
  <span id="toast-text" class="text-sm font-medium">Actualizado correctamente</span>
</div>

<script>
const modal = document.getElementById('modal');
const form = document.getElementById('formEditar');
const toast = document.getElementById('toast');
const fileInput = document.getElementById('fileInput');
const dropZone = document.getElementById('drop-zone');
const fileNameDisplay = document.getElementById('fileName');

document.querySelectorAll('.edit-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const scout = JSON.parse(btn.dataset.scout);
    document.getElementById('Id').value = scout.scoutID;
    document.getElementById('Name').value = scout.name;
    document.getElementById('Last_name').value = scout.Last_name;
    document.getElementById('cel').value = scout.cel;
    document.getElementById('email').value = scout.email;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  });
});

function cerrarModal() {
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}
  document.getElementById('menuToggle').addEventListener('click', () => {
    document.getElementById('menu').classList.toggle('hidden');
  });
function mostrarToast(msg = 'Actualizado correctamente') {
  document.getElementById('toast-text').textContent = msg;
  toast.classList.remove('hidden');
  toast.classList.remove('opacity-0');
  setTimeout(() => toast.classList.add('opacity-0'), 2500);
  setTimeout(() => toast.classList.add('hidden'), 3000);
}

dropZone.addEventListener('click', () => fileInput.click());
dropZone.addEventListener('dragover', e => {
  e.preventDefault();
  dropZone.classList.add('border-yellow-500', 'bg-yellow-50');
});
dropZone.addEventListener('dragleave', () => {
  dropZone.classList.remove('border-yellow-500', 'bg-yellow-50');
});
dropZone.addEventListener('drop', e => {
  e.preventDefault();
  dropZone.classList.remove('border-yellow-500', 'bg-yellow-50');
  const file = e.dataTransfer.files[0];
  if (file && file.type === "application/pdf") {
    fileInput.files = e.dataTransfer.files;
    fileNameDisplay.textContent = "📎 " + file.name;
  } else {
    fileNameDisplay.textContent = "❌ Solo se permiten archivos PDF.";
  }
});
fileInput.addEventListener('change', () => {
  fileNameDisplay.textContent = fileInput.files.length > 0 ? "📎 " + fileInput.files[0].name : "";
});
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

</body>
<footer class="bg-[#ffe500] text-center py-4 mt-auto">
  <p class="text-sm font-semibold text-[#1c190d]">&copy; 2025 Mi Cóndor - Grupo Scout Cóndores 123. Todos los derechos reservados.</p>
</footer>
</html>
