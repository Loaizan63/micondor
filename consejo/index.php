<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();

// Validar si hay sesión activa con JWT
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

// Validar que el usuario venga desde la tabla "padres"
if (!isset($decoded->source_table) || $decoded->source_table !== 'padres') {
    $target = isset($decoded->source_table) ? $decoded->source_table : '';
    header("Location: ../" . $target . "/");
    exit;
}

$user_id = (int)$decoded->user_id;

// Consultar datos del usuario en la tabla padres
$stmt = $connection->prepare("SELECT name, gender FROM padres WHERE userID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();


$user = $result->fetch_assoc();
$name = htmlspecialchars($user['name']);
$gender = (int)$user['gender'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mi Cóndor - Consejo</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="icon" href="../../uploads/logo-simplificado.png" type="image/png" />
  <style>body { font-family: 'Lexend', sans-serif; }</style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] min-h-screen flex flex-col">

<!-- Navbar -->
<header class="bg-[#1c190d] text-white shadow sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
    <div class="flex items-center gap-4">
      <img src="../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10" />
      <span class="text-xl font-bold">Mi Cóndor · Consejo</span>
    </div>
    <button class="md:hidden" onclick="document.getElementById('menu').classList.toggle('hidden')">
      ☰
    </button>
    <nav id="menu" class="hidden md:flex gap-6 items-center text-sm font-medium">
      <a href="../padres/" class="hover:text-[#ffe500]">Seccion Padres</a>
      <a href="../secure/logout.php" class="bg-[#ffe500] text-[#1c190d] px-4 py-2 rounded hover:bg-yellow-400 transition">Cerrar sesión</a>
    </nav>
  </div>
</header>

<main class="max-w-7xl mx-auto px-4 py-8 flex-1">
  <h1 class="text-2xl font-semibold mb-4">
    <?php if ($gender === 0): ?>
      Bienvenido
    <?php elseif ($gender === 1): ?>
      Bienvenida
    <?php elseif ($gender === 2): ?>
      Bienvenidx
    <?php else: ?>
      Bienvenid@
    <?php endif; ?>
    <strong class="text-[#1c190d]"><?= $name ?></strong> a Mi Cóndor
  </h1>
  <p class="text-sm text-gray-700 mb-6">
    Esta sección está diseñada para líderes de consejo que gestionan el desarrollo institucional y territorial del grupo.
  </p>

  <h2 class="text-xl font-semibold mb-6">Sección Consejo</h2>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
    <!-- Card: Gestión Territorial -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden flex flex-col hover:shadow-lg transition">
      <div class="w-full h-40 bg-gray-100 flex items-center justify-center">
        <img src="../../uploads/gestion-territoria.png" alt="Gestión Territorial" class="h-full object-contain" />
      </div>
      <div class="p-4 flex flex-col flex-1">
        <h3 class="text-lg font-semibold text-[#1c190d]">Gestión Territorial</h3>
        <p class="text-sm text-gray-700 mt-1 mb-4 flex-1">Supervisa el crecimiento territorial y planeación.</p>
        <a href="#" class="bg-blue-600 text-white text-sm px-4 py-2 rounded hover:bg-blue-700 text-center mt-auto">Ver detalles</a>
      </div>
    </div>

    <!-- Card: Aspirantes Scout -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden flex flex-col hover:shadow-lg transition">
      <div class="w-full h-40 bg-gray-100 flex items-center justify-center">
        <img src="../../uploads/aspirantes.png" alt="Aspirantes Scout" class="h-full object-contain" />
      </div>
      <div class="p-4 flex flex-col flex-1">
        <h3 class="text-lg font-semibold text-[#1c190d]">Aspirantes Scout</h3>
        <p class="text-sm text-gray-700 mt-1 mb-4 flex-1">Valida y gestiona el proceso de ingreso de nuevos miembros.</p>
        <a href="aspirantes.php" class="bg-blue-600 text-white text-sm px-4 py-2 rounded hover:bg-blue-700 text-center mt-auto">Gestionar</a>
      </div>
    </div>
</main>

<!-- Footer -->
<footer class="bg-[#ffe500] text-center py-4 mt-auto">
  <p class="text-sm font-semibold text-[#1c190d]">&copy; 2025 Mi Cóndor - Grupo Scout Cóndores 123. Todos los derechos reservados.</p>
</footer>

</body>
</html>
