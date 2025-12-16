<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../config/config.php';
require '../config/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

$key = 'YOUR_SECRET_KEY';

// Verificación JWT
if (!isset($_SESSION['jwt'])) {
    header("Location: ../secure/login.php");
    exit;
}

try {
    $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
    $user_id = (int)$decoded->user_id;
} catch (ExpiredException $e) {
    header("Location: ../secure/login.php?error=expired");
    exit;
} catch (Exception $e) {
    header("Location: ../secure/login.php?error=invalid");
    exit;
}

// Validar y extraer datos
$stmtUser = $connection->prepare("SELECT * FROM jefes WHERE userID = ?");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$result = $stmtUser->get_result();
if ($result->num_rows === 0) die("No autorizado.");

$user = $result->fetch_assoc();
$name = htmlspecialchars($user['name']);
$gender = (int)$user['gender'];

$stmtFuncion = $connection->prepare("SELECT funcion, rama_funcion FROM funcion WHERE scoutID = ? AND date_until IS NULL ORDER BY date_since DESC LIMIT 1");
$stmtFuncion->bind_param("i", $user_id);
$stmtFuncion->execute();
$resFuncion = $stmtFuncion->get_result();

if ($resFuncion->num_rows === 0) die("Sin función activa.");

$funcion = $resFuncion->fetch_assoc();
$rol = (int)$funcion['funcion'];
$rama_funcion = (int)$funcion['rama_funcion'];

$subrolNombre = match ($rol) {
    0 => 'Grupo',
    1, 5 => 'Manada',
    2, 6 => 'Tropa',
    3, 7 => 'Comunidad',
    4, 8 => 'Clan',
    default => 'Desconocido'
};

$rolTexto = "Jefe de $subrolNombre";
$saludo = match($gender) {
    0 => 'Bienvenido',
    1 => 'Bienvenida',
    default => 'Bienvenid@'
};

// Obtener scouts
$ramas = [
    1 => ['nombre' => 'Manada', 'scouts' => []],
    2 => ['nombre' => 'Tropa', 'scouts' => []],
    3 => ['nombre' => 'Comunidad', 'scouts' => []],
    4 => ['nombre' => 'Clan', 'scouts' => []]
];

if ($rol === 0) {
    // Jefe de grupo
    $queryAll = "
        SELECT scoutID, Name, Last_name, born_date, email, cel, rh, genderS, ficha, rama, 'scouts' AS origen
        FROM scouts
        UNION ALL
        SELECT scoutID, Name, Last_name, born_date, email, cel, rh, genderS, ficha, 4 AS rama, 'clan' AS origen
        FROM clan
    ";
    $resultScouts = $connection->query($queryAll);
    while ($row = $resultScouts->fetch_assoc()) {
        $ramaID = (int)$row['rama'];
        if (isset($ramas[$ramaID])) {
            $ramas[$ramaID]['scouts'][] = $row;
        }
    }
} elseif ($rol === 4 || $subrolNombre === 'Clan') {
    // Clan
    $stmt = $connection->query("SELECT *, 4 AS rama, 'clan' AS origen FROM clan");
    while ($row = $stmt->fetch_assoc()) {
        $ramas[4]['scouts'][] = $row;
    }
} else {
    // Secciones normales
    $stmt = $connection->prepare("SELECT *, 'scouts' AS origen FROM scouts WHERE rama = ?");
    $ramaID = match ($rol) {
        1, 5 => 1,
        2, 6 => 2,
        3, 7 => 3,
        default => 0
    };
    $stmt->bind_param("i", $ramaID);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $ramas[$ramaID]['scouts'][] = $row;
    }
}

function calcularEdad($fecha_nac) {
    if (!$fecha_nac) return 'Desconocida';
    $fecha = new DateTime($fecha_nac);
    $hoy = new DateTime();
    return $fecha->diff($hoy)->y;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mi Cóndor - Mis Scouts</title>
  <link rel="icon" href="../../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <style>body { font-family: 'Lexend', sans-serif; }</style>
</head>
<body class="bg-[#fcfbf8] min-h-screen text-[#1c190d] flex flex-col">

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

<main class="max-w-7xl mx-auto px-4 py-6 flex-1">
  <h2 class="text-xl font-semibold mb-2"><?= $saludo ?>, <span class="font-bold"><?= $name ?></span></h2>
  <p class="text-sm text-gray-700 mb-1"><?= $rolTexto ?></p>

  <?php
    $hayScouts = false;
    foreach ($ramas as $infoRama) {
      if (!empty($infoRama['scouts'])) {
        $hayScouts = true;
        break;
      }
    }
  ?>

  <?php if ($hayScouts): ?>
    <?php foreach ($ramas as $ramaID => $infoRama): ?>
      <?php if (!empty($infoRama['scouts'])): ?>
        <h2 class="text-lg font-bold mt-6 mb-3"><?= $infoRama['nombre'] ?></h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          <?php foreach ($infoRama['scouts'] as $row): ?>
            <div class="bg-white rounded-2xl shadow-lg p-5 flex flex-col gap-4 relative hover:ring-2 hover:ring-[#ffe500] transition-all">
              <div class="flex flex-col items-center">
                <?php
                  $genero = (int)($row['genderS'] ?? 2);
                  $imgFallback = match($genero) {
                    0 => '../../uploads/perfil-scout-H.png',
                    1 => '../../uploads/perfil-scout-M.png',
                    default => '../../uploads/default-n.png'
                  };
                  $imgURL = "https://colombia.siscout.org/img/logo/profile/{$row['scoutID']}.jpg";
                ?>
<img src="<?= $imgURL ?>" alt="Foto de perfil"
  onerror="this.onerror=null;this.src='<?= $imgFallback ?>';"
  class="w-28 h-28 rounded-full border-4 border-[#ffe500] shadow-sm object-cover" />


                <h3 class="text-lg font-bold"><?= htmlspecialchars($row['Name']) ?> <?= htmlspecialchars($row['Last_name']) ?></h3>
                <p class="text-sm text-gray-500">Edad: <?= calcularEdad($row['born_date']) ?> años</p>
                <p class="text-sm text-gray-500">RH: <?= htmlspecialchars($row['rh'] ?? 'N/A') ?></p>
              </div>
              <div class="text-sm space-y-1 px-2">
                <p><strong>📱 Celular:</strong> <?= htmlspecialchars($row['cel']) ?></p>
                <p><strong>📧 Email:</strong> <?= htmlspecialchars($row['email']) ?></p>
                <p><strong>🎒 Rama:</strong> <?= $infoRama['nombre'] ?></p>
              </div>
              <a href="./scouts/?scoutID=<?= $row['scoutID'] ?>" class="text-xs text-blue-600 underline hover:text-blue-800 mt-2 text-center block">Ver más detalles</a>
              <?php if (!empty($row['ficha'])): ?>
                <div class="flex justify-center mt-2">
                  <a href="../ver/ficha.php?url=<?= urlencode($row['ficha']) ?>" target="_blank">
                    <img src="../../uploads/ficha-medica.png" class="w-6 h-6" alt="Ficha médica">
                  </a>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
  <?php else: ?>
    <p class="text-gray-600 text-sm">No se encontraron scouts a cargo.</p>
  <?php endif; ?>
</main>

<footer class="bg-[#ffe500] text-center py-4 mt-auto">
  <p class="text-sm font-semibold text-[#1c190d]">&copy; 2025 Mi Cóndor - Grupo Scout Cóndores 123. Todos los derechos reservados.</p>
</footer>

<script>
document.getElementById('menuToggle').addEventListener('click', () => {
  document.getElementById('menu').classList.toggle('hidden');
});
</script>

</body>
</html>
