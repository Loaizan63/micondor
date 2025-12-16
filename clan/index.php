<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

if (!isset($_SESSION['jwt'])) {
    header("Location: ../secure/login.php");
    exit;
}

require '../config/config.php';
require '../config/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

$key = 'YOUR_SECRET_KEY';

try {
    $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
} catch (ExpiredException $e) {
    session_unset();
    session_destroy();
    header("Location: ../secure/login.php?expired=1");
    exit;
} catch (Exception $e) {
    session_unset();
    session_destroy();
    header("Location: ../secure/login.php?invalid=1");
    exit;
}

if (!isset($decoded->source_table) || $decoded->source_table !== 'clan') {
    $target = isset($decoded->source_table) ? $decoded->source_table : '';
    header("Location: ../" . $target . "/");
    exit;
}

$user_id = (int)$decoded->user_id;

$stmt = $connection->prepare("SELECT name, genderS FROM clan WHERE scoutID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(403);
    echo "<h1>Error 403</h1><p>Acceso no autorizado.</p>";
    exit;
}

$user = $result->fetch_assoc();
$name = htmlspecialchars($user['name']);
$gender = (int)$user['genderS'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mi Cóndor - Clan</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Lexend', sans-serif; }
  </style>
</head>
<body class="bg-[#fcfbf8] min-h-screen flex flex-col">

<!-- Header -->
<header class="bg-[#1c190d] text-white shadow-md sticky top-0 z-50">
  <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-4">
    <div class="flex items-center gap-4">
      <img src="../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10 object-contain">
      <span class="text-lg font-semibold">Mi Cóndor · Clan</span>
    </div>
    <button id="menuToggle" class="md:hidden text-white text-2xl">&#9776;</button>
    <nav id="menu" class="hidden md:flex flex-col md:flex-row gap-4 md:items-center absolute md:static bg-[#1c190d] w-full md:w-auto left-0 top-full p-4 md:p-0 z-40 shadow md:shadow-none">
      <a href="." class="text-sm hover:text-[#ffe500]">Inicio</a>
      <a href="eventos.php" class="text-sm hover:text-[#ffe500]">Eventos</a>
      <a href="certificados.php" class="text-sm hover:text-[#ffe500]">Certificados</a>
      <a href="Mi-perfil.php" class="text-sm hover:text-[#ffe500]">Mi Perfil</a>
      <a href="../secure/logout.php" class="bg-[#ffe500] text-[#1c190d] px-4 py-2 rounded hover:bg-yellow-300 text-sm">Cerrar sesión</a>
    </nav>
  </div>
</header>

<main class="max-w-7xl mx-auto px-4 py-6 flex-1">
  <h1 class="text-2xl font-semibold mb-4">
    <?php
    echo match($gender ?? -1) {
      0 => 'Bienvenido ',
      1 => 'Bienvenida ',
      2 => 'Bienvenidx ',
      default => 'Bienvenid@',
    };
    ?> Scout <strong class="text-[#1c190d]"><?= $name ?? '' ?></strong> a Mi Cóndor
  </h1>

  <p class="text-sm text-gray-700 mb-6">
    Este sistema está diseñado para optimizar los procesos administrativos.
  </p>

  <h2 class="text-xl font-semibold mb-4">Tu Sección: Clan</h2>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
    <!-- Card: Eventos -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden flex flex-col transition hover:shadow-lg">
      <div class="w-full h-40 bg-gray-100 flex items-center justify-center">
        <img src="../../uploads/eventos.png" alt="Eventos" class="h-full object-contain">
      </div>
      <div class="p-4 flex flex-col flex-1">
        <h3 class="text-lg font-semibold text-[#1c190d]">Eventos</h3>
        <p class="text-sm text-gray-700 mt-1 mb-4 flex-1">Aquí verás los eventos próximos y podrás autorizarlos.</p>
        <a href="./eventos/" class="bg-blue-600 text-white text-sm px-4 py-2 rounded hover:bg-blue-700 text-center mt-auto">Ver eventos</a>
      </div>
    </div>

    <!-- Card: Mi Perfil -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden flex flex-col transition hover:shadow-lg">
      <div class="w-full h-40 bg-gray-100 flex items-center justify-center">
   <?php
                  $genero = (int)($row['genderS'] ?? 2);
                  $imgFallback = match($genero) {
                    0 => '../../uploads/perfil-scout-H.png',
                    1 => '../../uploads/perfil-scout-M.png',
                    default => '../../uploads/default-n.png'
                  };
                  $imgURL = "https://colombia.siscout.org/img/logo/profile/{$user_id}.jpg";
                ?>
                <img src="<?= $imgURL ?>" alt="Foto de perfil"
                  onerror="this.onerror=null;this.src='<?= $imgFallback ?>';"
                  class="w-28 h-28 rounded-full border-4 border-[#ffe500] shadow-sm object-cover" />
      </div>
      <div class="p-4 flex flex-col flex-1">
        <h3 class="text-lg font-semibold text-[#1c190d]">Mi Perfil</h3>
        <p class="text-sm text-gray-700 mt-1 mb-4 flex-1">Actualiza tu información personal y de contacto.</p>
        <a href="Mi-perfil.php" class="bg-blue-600 text-white text-sm px-4 py-2 rounded hover:bg-blue-700 text-center mt-auto">Editar perfil</a>
      </div>
    </div>

    <!-- Card: Certificados -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden flex flex-col transition hover:shadow-lg">
      <div class="w-full h-40 bg-gray-100 flex items-center justify-center">
        <img src="../../uploads/certificados.png" alt="Certificados" class="h-full object-contain">
      </div>
      <div class="p-4 flex flex-col flex-1">
        <h3 class="text-lg font-semibold text-[#1c190d]">Certificados</h3>
        <p class="text-sm text-gray-700 mt-1 mb-4 flex-1">Solicita y descarga tus certificados fácilmente.</p>
        <a href="#" class="bg-blue-600 text-white text-sm px-4 py-2 rounded hover:bg-blue-700 text-center mt-auto">Solicitar certificado</a>
      </div>
    </div>
  </div>
</main>
<!-- Toggle menu JS -->
<script>
  document.getElementById('menuToggle').addEventListener('click', () => {
    document.getElementById('menu').classList.toggle('hidden');
  });
</script>
<footer class="bg-[#ffe500] text-center py-4 mt-auto">
  <p class="text-sm font-semibold text-[#1c190d]">&copy; 2025 Mi Cóndor - Grupo Scout Cóndores 123. Todos los derechos reservados.</p>
</footer>
</body>
</html>
