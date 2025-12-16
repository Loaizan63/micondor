<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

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
$stmt = $connection->prepare("SELECT * FROM padres WHERE userID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: ../secure/login.php?invalid=1");
    exit;
}

// Redirigir si no ha firmado
if ((int)$user['auth'] === 0) {
    header("Location: ./firma");
    exit;
}

$name = htmlspecialchars($user['name']);
$gender = (int)$user['gender'];
$lastLogin = date("d/m/Y H:i", strtotime($user['lastLogin'] ?? 'now'));
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mi Cóndor - Acudiente</title>
  <link rel="icon" href="../../uploads/logo-simplificado.png" type="image/png">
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
      <img src="../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10 object-contain">
      <span class="text-lg font-semibold">Mi Cóndor · Acudiente</span>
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

<script>
  const toggle = document.getElementById('menuToggle');
  const mobileMenu = document.getElementById('mobileMenu');
  toggle.addEventListener('click', () => {
    mobileMenu.classList.toggle('hidden');
  });
</script>

<!-- Main Content -->
<main class="max-w-7xl mx-auto px-4 py-6 flex-1">
 <h2 class="text-2xl font-bold mb-2 text-[#1c190d]">Bienvenid<?= ['o','a','x','@'][$gender] ?? '@'; ?>, <span class="text-[#FF0000]"><?= $name ?></span> Sección Acudiente</h2>
  <p class="text-sm text-gray-700 mb-6">
    Este sistema está diseñado para optimizar los procesos administrativos y financieros de forma segura, accesible y fácil.
  </p>

  <h2 class="text-xl font-semibold mb-4">Sección Acudiente</h2>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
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

    <!-- Card: Mis Scouts -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden flex flex-col transition hover:shadow-lg">
      <div class="w-full h-40 bg-gray-100 flex items-center justify-center">
        <img src="../../uploads/mis-scouts.png" alt="Mis Scouts" class="h-full object-contain">
      </div>
      <div class="p-4 flex flex-col flex-1">
        <h3 class="text-lg font-semibold text-[#1c190d]">Mis Scouts</h3>
        <p class="text-sm text-gray-700 mt-1 mb-4 flex-1">Gestiona toda la información referente a tus scouts.</p>
        <a href="mis-scouts.php" class="bg-blue-600 text-white text-sm px-4 py-2 rounded hover:bg-blue-700 text-center mt-auto">Gestionar scouts</a>
      </div>
    </div>

    <!-- Card: Mi Perfil -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden flex flex-col transition hover:shadow-lg">
      <div class="w-full h-40 bg-gray-100 flex items-center justify-center">
        <?php if ($gender === 0): ?>
          <img src="../../uploads/perfil-padres-H.png" alt="Mi Perfil" class="h-full object-contain">
        <?php else: ?>
          <img src="../../uploads/perfil-padres-M.png" alt="Mi Perfil" class="h-full object-contain">
        <?php endif; ?>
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
<script>
      document.getElementById('menuToggle').addEventListener('click', () => {
    document.getElementById('menu').classList.toggle('hidden');
  });
</script>
<!-- Footer -->
<footer class="bg-[#ffe500] text-center py-4 mt-auto">
  <p class="text-sm font-semibold text-[#1c190d]">&copy; 2025 Mi Cóndor - Grupo Scout Cóndores 123. Todos los derechos reservados.</p>
</footer>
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
</html>
