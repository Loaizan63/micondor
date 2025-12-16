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

  // Función asignada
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

  // Datos del usuario
  $stmt = $connection->prepare("SELECT * FROM clan WHERE scoutID = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $result = $stmt->get_result();
  if ($result->num_rows === 0) {
    exit("Perfil no encontrado.");
  }

  $user = $result->fetch_assoc();

 if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $direccion = trim($_POST['direccion']);
  $telefono = trim($_POST['phoneNumber']);
  $rutaFichaFinal = $user['ficha']; // mantener actual si no se cambia

  if (isset($_FILES['ficha']) && $_FILES['ficha']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../../uploads/fichas/';
    if (!is_dir($uploadDir)) {
      mkdir($uploadDir, 0775, true);
    }

    $safeFullname = preg_replace("/[^A-Za-z0-9]/", "", $user['name'] . $user['Last_name']);
    $fileBaseName = "fichaM_" . $safeFullname . "_" . date("Y") . ".pdf";
    $encodedFileName = base64_encode($fileBaseName); // solo base64 sin extensión
    $rutaFichaFinal = $encodedFileName; // lo que va en BD
    $rutaAbsoluta = $uploadDir . $encodedFileName . ".pdf"; // archivo físico con .pdf

    if (move_uploaded_file($_FILES['ficha']['tmp_name'], $rutaAbsoluta)) {
      // Actualizar solo si se subió exitosamente
      $stmtUpdate = $connection->prepare("UPDATE clan SET direccion = ?, cel = ?, ficha = ? WHERE scoutID = ?");
      $stmtUpdate->bind_param("sssi", $direccion, $telefono, $rutaFichaFinal, $user_id);
      $stmtUpdate->execute();
    }
  } else {
    // Si no hubo nueva ficha, igual se puede actualizar dirección/teléfono
    $stmtUpdate = $connection->prepare("UPDATE clan SET direccion = ?, cel = ? WHERE scoutID = ?");
    $stmtUpdate->bind_param("ssi", $direccion, $telefono, $user_id);
    $stmtUpdate->execute();
  }

  header("Location: " . $_SERVER['PHP_SELF'] . "?updated=true");
  exit;
}


  function calcularEdad($fecha_nac) {
    $fecha = new DateTime($fecha_nac);
    return $fecha->diff(new DateTime())->y;
  }

  $fullname = $user['name'] . ' ' . $user['Last_name'];
  $fecha = new DateTime($user['createdAt']);
  $formatter = new IntlDateFormatter('es_ES', IntlDateFormatter::LONG, IntlDateFormatter::NONE, 'America/Bogota', IntlDateFormatter::GREGORIAN, "'Miembro desde el' d 'de' MMMM 'del' yyyy");
  $createdAt = $formatter->format($fecha);

} catch (Exception $e) {
  exit("Token inválido: " . $e->getMessage());
}
?>

<!-- HTML -->
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mi Perfil | Mi Cóndor</title>
  <link rel="icon" href="../../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <style>body { font-family: 'Lexend', sans-serif; }</style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] min-h-screen flex flex-col">

<header class="bg-[#1c190d] text-white shadow sticky top-0 z-50">
  <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-4">
    <div class="flex items-center gap-4">
      <img src="../../uploads/logo-simplificado.png" alt="Logo" class="w-10 h-10 object-contain">
      <span class="text-lg font-semibold">Mi Cóndor · Mi Perfil</span>
    </div>
    <nav class="flex gap-4 items-center">
      <a href="." class="text-sm hover:text-[#ffe500]">Inicio</a>
      <a href="./eventos" class="text-sm hover:text-[#ffe500]">Eventos</a>
      <a href="certificados.php" class="text-sm hover:text-[#ffe500]">Certificados</a>
      <a href="Mi-perfil.php" class="text-sm hover:text-[#ffe500]">Mi Perfil</a>
      <a href="../secure/logout.php" class="bg-[#ffe500] text-[#1c190d] px-4 py-2 rounded hover:bg-yellow-300 text-sm">Cerrar sesión</a>
    </nav>
  </div>
</header>

<main class="max-w-3xl mx-auto py-10 px-4">
  <?php if (isset($_GET['updated'])): ?>
    <div class="bg-green-100 text-green-800 p-3 rounded-xl mb-4 text-sm font-medium flex items-center justify-between shadow-md border border-green-300">
      ✅ Información actualizada correctamente.
    </div>
  <?php endif; ?>

  <div class="bg-white rounded-2xl shadow-xl border border-gray-200 overflow-hidden">
    <div class="flex flex-col sm:flex-row items-center gap-6 p-6 border-b bg-[#fdfcfb]">
      <?php
        $genero = (int)$user['genderS'];
        $imgFallback = match($genero) {
          0 => '../../uploads/perfil-padres-H.png',
          1 => '../../uploads/perfil-padres-M.png',
          default => '../../uploads/default-n.png'
        };
        $imgURL = "https://colombia.siscout.org/img/logo/profile/{$user['scoutID']}.jpg";
      ?>
      <img src="<?= $imgURL ?>" alt="Foto de perfil"
           onerror="this.onerror=null;this.src='<?= $imgFallback ?>';"
           class="w-28 h-28 rounded-full border-4 border-[#ffe500] shadow-sm object-cover" />
      <div class="text-center sm:text-left">
        <h2 class="text-2xl font-extrabold"><?= htmlspecialchars($fullname) ?></h2>
        <p class="text-sm text-gray-500"><?= $createdAt ?></p>
        <p class="text-sm text-gray-700 font-semibold mt-1"><?= htmlspecialchars($rolActual) ?></p>
        <p class="text-sm text-gray-600 mt-1">🆔 <?= htmlspecialchars($user['documento']) ?></p>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 p-6 text-sm">
      <div>
        <p class="font-semibold text-gray-500">📧 Correo</p>
        <p><?= htmlspecialchars($user['Email']) ?></p>
      </div>
      <div>
        <p class="font-semibold text-gray-500">📞 Teléfono</p>
        <p><?= htmlspecialchars($user['cel']) ?></p>
      </div>
      <div>
        <p class="font-semibold text-gray-500">📍 Ciudad</p>
        <p><?= htmlspecialchars($user['city']) ?></p>
      </div>
      <div>
        <p class="font-semibold text-gray-500">🏠 Dirección</p>
        <p><?= htmlspecialchars($user['direccion']) ?></p>
      </div>
      <div>
        <p class="font-semibold text-gray-500">⚧ Género</p>
        <p><?= match($user['genderS']) {
          0 => 'Hombre', 1 => 'Mujer', 2 => 'No especificado', default => 'Desconocido'
        } ?></p>
      </div>
      <?php if (!empty($user['ficha'])): ?>
        <div class="sm:col-span-2">
          <p class="font-semibold text-gray-500">📄 Ficha médica</p>
                          <div class="flex justify-center mt-2">
                  <a href="../ver/ficha.php?url=<?= urlencode($user['ficha']) ?>" target="_blank">
                    <img src="../../uploads/ficha-medica.png" class="w-6 h-6" alt="Ficha médica">
                  </a>
                </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="bg-[#f9f9f7] text-end px-6 py-4 border-t">
      <button onclick="document.getElementById('modal').classList.remove('hidden')" class="bg-[#1c190d] text-white px-5 py-2 rounded-full text-sm font-semibold">✏️ Editar información</button>
    </div>
  </div>
</main>

<!-- Modal -->
<div id="modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
  <div class="bg-white p-6 rounded-2xl w-full max-w-lg relative shadow-xl">
    <button class="absolute top-3 right-4 text-xl font-bold text-gray-600 hover:text-red-600" onclick="this.parentElement.parentElement.classList.add('hidden')">×</button>
    <h2 class="text-xl font-bold text-[#1c190d] mb-4">Actualizar Información Personal</h2>
    <form method="POST" enctype="multipart/form-data">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div>
          <label class="block text-gray-600 mb-1">Dirección</label>
          <input name="direccion" value="<?= htmlspecialchars($user['direccion']) ?>" class="form-input w-full rounded border-gray-300 px-3 py-2" required>
        </div>
        <div>
          <label class="block text-gray-600 mb-1">Teléfono</label>
          <input name="phoneNumber" value="<?= htmlspecialchars($user['cel']) ?>" class="form-input w-full rounded border-gray-300 px-3 py-2" required>
        </div>
        <div class="sm:col-span-2">
          <label class="block text-gray-600 mb-1">Ficha médica (PDF)</label>
          <input type="file" name="ficha" accept="application/pdf" class="form-input w-full border border-gray-300 rounded px-3 py-2">
        </div>
      </div>
      <div class="text-end mt-6">
        <button type="submit" class="bg-[#1c190d] text-white px-5 py-2 rounded-full text-sm font-semibold">Guardar cambios</button>
      </div>
    </form>
  </div>
</div>

<footer class="bg-[#ffe500] text-center py-4 mt-auto">
  <p class="text-sm font-semibold text-[#1c190d]">&copy; 2025 Mi Cóndor - Grupo Scout Cóndores 123. Todos los derechos reservados.</p>
</footer>
</body>
</html>
