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
if (!isset($decoded->source_table) || $decoded->source_table !== 'jefes') {
    $target = isset($decoded->source_table) ? $decoded->source_table : '';
    header("Location: ../" . $target . "/");
    exit;
}

$user_id = (int)$decoded->user_id;

// Consultar datos del usuario en la tabla jefes 
$stmt = $connection->prepare("SELECT * FROM jefes WHERE userID = ?");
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
$gender = (int)$user['gender'];

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mi Cóndor - Jefes</title>
   <link rel="icon" href="../../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms,typography,aspect-ratio"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Lexend', sans-serif; }
    .fade-in { animation: fadeIn 0.8s ease-in-out forwards; }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
  </style>
</head>
<body class="bg-[#1c190d] text-white min-h-screen flex flex-col">

<!-- Header animado -->
<header class="bg-[#ffe500] text-[#1c190d] shadow-lg sticky top-0 z-50 fade-in">
  <div class="max-w-7xl mx-auto flex items-center justify-between px-6 py-4">
    <div class="flex items-center gap-4">
      <img src="../../uploads/logo-simplificado.png" alt="Logo" class="w-12 h-12 drop-shadow-md" />
      <div class="text-xl font-bold tracking-tight">Mi Cóndor · Jefes</div>
    </div>
    <a href="../secure/logout.php" class="bg-[#1c190d] text-white px-4 py-2 rounded hover:bg-black text-sm transition-all">Cerrar sesión</a>
  </div>
</header>

<!-- Contenido principal -->
<main class="max-w-7xl mx-auto px-6 py-10 flex-1 fade-in">
  <h1 class="text-3xl font-bold mb-2">
    <?php
      echo $gender === 0 ? 'Bienvenido' :
           ($gender === 1 ? 'Bienvenida' :
           ($gender === 2 ? 'Bienvenidx' : 'Bienvenid@'));
    ?>
    <span class="text-[#ffe500]"><?= htmlspecialchars($name) ?></span>
  </h1>
  <p class="text-gray-300 mb-8 max-w-xl">Este sistema te permite gestionar scouts, revisar eventos y actualizar tu perfil con facilidad. 🦅</p>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
    <!-- Tarjeta Eventos -->
    <div class="bg-white text-[#1c190d] rounded-xl shadow-md overflow-hidden transition transform hover:-translate-y-1 hover:shadow-xl duration-300">
      <div class="bg-gray-100 h-40 flex items-center justify-center">
        <img src="../../uploads/eventos.png" alt="Eventos" class="h-full object-contain" />
      </div>
      <div class="p-5">
        <h2 class="text-xl font-semibold mb-1">Eventos</h2>
        <p class="text-sm text-gray-700 mb-4">Revisa y autoriza las actividades programadas.</p>
        <a href="./eventos/" class="block bg-[#1c190d] text-white text-center py-2 rounded hover:bg-black text-sm">Ver eventos</a>
      </div>
    </div>

  <!-- Tarjeta Mis Scouts -->
<div class="bg-white text-[#1c190d] rounded-xl shadow-md overflow-hidden transition transform hover:-translate-y-1 hover:shadow-xl duration-300">
  <div class="bg-gray-100 h-40 flex items-center justify-center">
    <img src="../../uploads/mis-scouts.png" alt="Mis Scouts" class="h-full object-contain" />
  </div>
  <div class="p-5">
    <h2 class="text-xl font-semibold mb-1">Mis Scouts</h2>
    <p class="text-sm text-gray-700 mb-4">Visualiza y gestiona tus scouts a cargo.</p>
    <a href="mis-scouts.php" class="block bg-[#1c190d] text-white text-center py-2 rounded hover:bg-black text-sm">Ir a scouts</a>
  </div>
</div>

<!-- Tarjeta Perfil -->
<div class="bg-white text-[#1c190d] rounded-xl shadow-md overflow-hidden transition transform hover:-translate-y-1 hover:shadow-xl duration-300">
  <div class="flex items-center justify-center bg-gray-100 h-40">
    <?php
      $genero = (int)$user['gender'];
      $imgFallback = match($genero) {
        0 => '../../uploads/perfil-padres-H.png',
        1 => '../../uploads/perfil-padres-M.png',
        default => '../../uploads/default-n.png'
      };
      $imgURL = "https://colombia.siscout.org/img/logo/profile/{$user['userID']}.jpg";
    ?>
    <img 
      src="<?= $imgURL ?>"
      alt="Foto de perfil"
      onerror="this.onerror=null;this.src='<?= $imgFallback ?>';"
      class="w-40 h-40 rounded-full border-4 border-[#ffe500] shadow-sm object-cover"
    />
  </div>
  <div class="p-5">
    <h2 class="text-xl font-semibold mb-1">Mi Perfil</h2>
    <p class="text-sm text-gray-700 mb-4">Edita tus datos personales y de contacto.</p>
    <a href="Mi-perfil.php" class="block bg-[#1c190d] text-white text-center py-2 rounded hover:bg-black text-sm">Editar perfil</a>
  </div>
</div>

</main>

<!-- Footer -->
<footer class="bg-[#ffe500] text-[#1c190d] text-center py-4 mt-auto shadow-inner">
  <p class="text-sm font-semibold">&copy; 2025 Mi Cóndor · Grupo Scout Cóndores 123</p>
</footer>

</body>
</html>