<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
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

// Obtener función actual del padre
$rolActual = 'Sin función asignada';
$stmtFuncion = $connection->prepare("SELECT * FROM funcion WHERE scoutID = ? AND date_until IS NULL ORDER BY date_since DESC LIMIT 1");
$stmtFuncion->bind_param("i", $user_id);
$stmtFuncion->execute();
$resFuncion = $stmtFuncion->get_result();

if ($resFuncion->num_rows > 0) {
  $funcion = $resFuncion->fetch_assoc();
  $rama = (int)$funcion['rama_funcion'];
  $rol = (int)$funcion['funcion'];

  $roles = [
    0 => ['Padre de familia', 'Tesorero del grupo', 'Asistente de tesorería'],
    1 => ['Lobato'],
    2 => ['Scout', 'Guía', 'Subguía'],
    3 => ['Caminante', 'Coordinador'],
    4 => ['Rover', 'Presidente de Clan', 'Representante Juvenil'],
    5 => [
      'Jefe de Grupo', 'Jefe de Manada', 'Jefe de Tropa', 'Jefe de Comunidad', 'Jefe de Clan',
      'Sub Jefe de Manada', 'Sub Jefe de Tropa', 'Sub Jefe de Comunidad', 'Sub Jefe de Clan'
    ]
  ];

  if (isset($roles[$rama][$rol])) {
    $rolActual = $roles[$rama][$rol];
  }
}

try {
  $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
  $user_id = (int)$decoded->user_id;

  $stmt = $connection->prepare("SELECT * FROM jefes WHERE userID = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows === 0) {
    exit("Perfil no encontrado.");
  }

  $user = $result->fetch_assoc();
  $fecha = new DateTime($user['createdAt']);
    $fichaID = substr($user["userID"], -4);
  $formatter = new IntlDateFormatter(
    'es_ES',
    IntlDateFormatter::LONG,
    IntlDateFormatter::NONE,
    'America/Bogota',
    IntlDateFormatter::GREGORIAN,
    "'Miembro desde el' d 'de' MMMM 'del' yyyy"
  );
  $fullname = $user['name'] . ' ' . $user['Last_name'];
  $createdAt = $formatter->format($fecha);
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name      = trim($_POST['name']);
  $Last_name     = trim($_POST['Last_name']);
  $city      = trim($_POST['city']);
  $direccion = trim($_POST['direccion']);
  $telefono  = trim($_POST['phoneNumber']);

  $update = $connection->prepare("
    UPDATE jefes 
    SET name = ?, Last_name = ?, city = ?, direccion = ?, phoneNumber = ?
    WHERE userID = ?
  ");
  $update->bind_param("sssssi", $name, $Last_name, $city, $direccion, $telefono, $user_id);
  $update->execute();

  header("Location: {$_SERVER['PHP_SELF']}?updated=true");
  exit;
}


} catch (Exception $e) {
  exit("Token inválido.");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mi Perfil | Mi Cóndor</title>
  <link rel="icon" href="../../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <style>body { font-family: 'Lexend', sans-serif; }</style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] min-h-screen flex flex-col">

<!-- Header -->
<header class="bg-[#1c190d] text-white shadow sticky top-0 z-50">
  <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-4">
    <div class="flex items-center gap-4">
      <img src="../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10 object-contain">
      <span class="text-lg font-semibold">Mi Cóndor · Mi Perfil</span>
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

<!-- Main -->
<main class="max-w-3xl mx-auto py-10 px-4">
  <?php if (isset($_GET['updated'])): ?>
    <div class="bg-green-100 text-green-800 p-3 rounded-xl mb-4 text-sm font-medium flex items-center justify-between shadow-md border border-green-300">
      <span class="flex items-center gap-2">
        ✅ <span>Información actualizada correctamente.</span>
      </span>
      <button onclick="this.parentElement.remove()" class="ml-2 text-lg leading-none">&times;</button>
    </div>
  <?php endif; ?>

  <div class="bg-white rounded-2xl shadow-xl border border-gray-200 overflow-hidden">
    <div class="flex flex-col sm:flex-row items-center gap-6 p-6 border-b border-gray-100 bg-[#fdfcfb]">
      <?php
        $genero = (int)$user['gender'];
        $imgFallback = match($genero) {
          0 => '../../uploads/perfil-padres-H.png',
          1 => '../../uploads/perfil-padres-M.png',
          default => '../../uploads/default-n.png'
        };
        $imgURL = "https://colombia.siscout.org/img/logo/profile/{$user['userID']}.jpg";
      ?>
      <img src="<?= $imgURL ?>"
           alt="Foto de perfil"
           onerror="this.onerror=null;this.src='<?= $imgFallback ?>';"
           class="w-28 h-28 rounded-full border-4 border-[#ffe500] shadow-sm object-cover" />

      <div class="text-center sm:text-left">
        <h2 class="text-2xl font-extrabold text-[#1c190d]"><?= $fullname ?></h2>
        <p class="text-sm text-gray-500"><?= $createdAt ?></p>
        <p class="text-sm text-gray-700 font-semibold mt-1"><?= $rolActual ?></p>
        <p class="text-sm text-gray-600 mt-1">🆔 <?= htmlspecialchars($user['cc']) ?></p>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 p-6 text-sm text-[#1c190d]">
      <div>
        <p class="font-semibold text-gray-500">📧 Correo Electrónico</p>
        <p class="mt-1"><?= htmlspecialchars($user['Email']) ?></p>
      </div>
      <div>
        <p class="font-semibold text-gray-500">📞 Teléfono</p>
        <p class="mt-1"><?= htmlspecialchars($user['phoneNumber']) ?></p>
      </div>
            <div>
        <p class=" font-semibold text-gray-500">Ciudad de Residencia</p>
        <p class="text-base"><?= htmlspecialchars($user['city']) ?></p>
      </div>

      <div>
        <p class="font-semibold text-gray-500">🏠 Dirección</p>
        <p class="mt-1"><?= htmlspecialchars($user['direccion']) ?></p>
      </div>
      <div>
        <p class="font-semibold text-gray-500">⚧ Género</p>
        <p class="mt-1">
          <?= match($user['gender']) {
            0 => 'Hombre',
            1 => 'Mujer',
            2 => 'No especificado',
            default => 'Desconocido'
          } ?>
        </p>
      </div>
    </div>
<div class="bg-[#f9f9f7] flex justify-end gap-4 px-6 py-4 border-t border-gray-100">
  <a href="https://colombia.siscout.org/generar-ficha-medica-publica/<?= $fichaID ?>"
     class="inline-block bg-[#1c190d] text-white text-sm font-semibold px-5 py-2 rounded-full hover:bg-black transition">
    Descargar ficha médica
  </a>
  <button onclick="abrirModal()"
          class="inline-block bg-[#1c190d] text-white text-sm font-semibold px-5 py-2 rounded-full hover:bg-black transition">
    Editar información
  </button>
</div>

</main>


<!-- Modal -->
<div id="modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
  <div class="bg-white p-6 rounded-2xl w-full max-w-lg relative shadow-xl border border-gray-200">
    <button class="absolute top-3 right-4 text-xl font-bold text-gray-600 hover:text-red-600" onclick="cerrarModal()">×</button>
    <h2 class="text-xl font-bold text-[#1c190d] mb-4">Actualizar Información Personal</h2>
    <form method="POST">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div>
          <label class="block font-medium text-gray-600 mb-1">Nombre</label>
          <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>"
                 class="form-input w-full border border-gray-300 rounded px-3 py-2 focus:ring focus:ring-yellow-300" required>
        </div>
        <div>
          <label class="block font-medium text-gray-600 mb-1">Apellido</label>
          <input type="text" name="Lname" value="<?= htmlspecialchars($user['Last_name']) ?>"
                 class="form-input w-full border border-gray-300 rounded px-3 py-2 focus:ring focus:ring-yellow-300" required>
        </div>
        <div>
          <label class="block font-medium text-gray-600 mb-1">Ciudad</label>
          <input type="text" name="city" value="<?= htmlspecialchars($user['city']) ?>"
                 class="form-input w-full border border-gray-300 rounded px-3 py-2 focus:ring focus:ring-yellow-300" required>
        </div>
        <div>
          <label class="block font-medium text-gray-600 mb-1">Dirección</label>
          <input type="text" name="direccion" value="<?= htmlspecialchars($user['direccion']) ?>"
                 class="form-input w-full border border-gray-300 rounded px-3 py-2 focus:ring focus:ring-yellow-300" required>
        </div>
        <div class="sm:col-span-2">
          <label class="block font-medium text-gray-600 mb-1">Teléfono</label>
          <input type="text" name="phoneNumber" value="<?= htmlspecialchars($user['phoneNumber']) ?>"
                 class="form-input w-full border border-gray-300 rounded px-3 py-2 focus:ring focus:ring-yellow-300" required>
        </div>
      </div>
      <div class="text-end mt-6">
        <button type="submit"
                class="bg-[#1c190d] text-white px-5 py-2 rounded-full text-sm font-semibold hover:bg-black transition">
          Guardar cambios
        </button>
      </div>
    </form>
  </div>
</div>


<script>
  document.getElementById('menuToggle').addEventListener('click', () => {
    document.getElementById('menu').classList.toggle('hidden');
  });

  function abrirModal() {
    document.getElementById('modal').classList.remove('hidden');
    document.getElementById('modal').classList.add('flex');
  }

  function cerrarModal() {
    document.getElementById('modal').classList.add('hidden');
    document.getElementById('modal').classList.remove('flex');
  }
</script>

<footer class="bg-[#ffe500] text-center py-4 mt-auto">
  <p class="text-sm font-semibold text-[#1c190d]">&copy; 2025 Mi Cóndor - Grupo Scout Cóndores 123. Todos los derechos reservados.</p>
</footer>
</body>
</html>

