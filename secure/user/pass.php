<?php
require '../../config/config.php';
require '../../config/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY';

$token = $_GET['token'] ?? '';
$alert = '';
$userID = null;

if ($token) {
  try {
    $decoded = JWT::decode($token, new Key($key, 'HS256'));
    $userID = $decoded->userID ?? null;
    $email = $decoded->Email ?? null;
  } catch (Exception $e) {
    $alert = "Token inválido o expirado.";
  }
} else {
  $alert = "Token no proporcionado.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['userID'], $_POST['password'])) {
  $userID = $_POST['userID'];
  $pass = $_POST['password'];

  if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*#?&\-_.])[A-Za-z\d@$!%*#?&\-_.]{8,}$/', $pass)) {
    $alert = "La contraseña no cumple con los requisitos mínimos.";
  } else {
    $hash = password_hash($pass, PASSWORD_BCRYPT);
    $stmt = $connection->prepare("UPDATE padres SET pass = ? WHERE userID = ?");
    $stmt->bind_param("si", $hash, $userID);
    if ($stmt->execute()) {
      header("Location: login.php?registro=ok");
      exit;
    } else {
      $alert = "Error al guardar la contraseña. Intenta nuevamente.";
    }
  }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Asignar contraseña | Mi Cóndor</title>
  <link rel="icon" href="../../../uploads/logo-simplificado.png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <style>
    body { font-family: 'Arial', sans-serif; background-color: #fdf9e0; }
  </style>
</head>
<body class="flex items-center justify-center min-h-screen">
  <main class="bg-white p-8 rounded-xl shadow-xl w-full max-w-md border border-[#f3ca24]">
    <div class="text-center mb-6">
      <img src="../../../uploads/logo-simplificado.png" alt="Mi Cóndor Logo" class="w-20 h-20 mx-auto mb-4">
      <h1 class="text-2xl font-bold text-[#1c190d]">Asigna tu contraseña</h1>
    </div>

    <?php if ($alert): ?>
      <div class="bg-red-100 text-red-800 p-3 rounded-lg text-sm mb-4 border border-red-300">
        <?= htmlspecialchars($alert) ?>
      </div>
    <?php elseif ($userID): ?>
      <form method="POST" class="space-y-5" id="passwordForm">
        <input type="hidden" name="userID" value="<?= htmlspecialchars($userID) ?>">

        <div>
          <label for="password" class="block text-sm font-medium text-gray-700">Nueva contraseña</label>
          <input type="password" name="password" id="password" required
            class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:ring-yellow-500 focus:border-yellow-500"
            placeholder="********">
          <p id="passwordHelp" class="text-sm mt-1 text-gray-500">
            Mínimo 8 caracteres. Debe incluir mayúscula, minúscula, número y símbolo.
          </p>
        </div>

        <div>
          <label for="confirm" class="block text-sm font-medium text-gray-700">Confirmar contraseña</label>
          <input type="password" id="confirm" required
            class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:ring-yellow-500 focus:border-yellow-500"
            placeholder="********">
          <p id="matchMessage" class="text-sm mt-1 text-red-600 hidden">Las contraseñas no coinciden.</p>
        </div>

        <button type="submit"
          class="w-full bg-[#1c190d] text-white py-2 rounded-lg font-semibold hover:bg-black transition-colors"
          id="submitBtn" disabled>
          Guardar contraseña
        </button>
      </form>
    <?php else: ?>
      <p class="text-gray-700 text-sm">No se pudo validar tu solicitud. Verifica que el enlace no haya expirado.</p>
    <?php endif; ?>
  </main>

  <script>
    const password = document.getElementById("password");
    const confirm = document.getElementById("confirm");
    const matchMessage = document.getElementById("matchMessage");
    const submitBtn = document.getElementById("submitBtn");

    function validatePasswords() {
      const pwd = password.value;
      const conf = confirm.value;
      const isValid = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*#?&\-_\.]).{8,}$/.test(pwd);
      const match = pwd === conf;

      if (pwd && conf && !match) {
        matchMessage.classList.remove("hidden");
      } else {
        matchMessage.classList.add("hidden");
      }

      submitBtn.disabled = !(isValid && match);
    }

    password.addEventListener("input", validatePasswords);
    confirm.addEventListener("input", validatePasswords);
  </script>
</body>
</html>
