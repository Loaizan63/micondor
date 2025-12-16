<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['jwt'])) {
  header("Location: ../../../secure/login.php");
  exit;
}

require '../../config/config.php';
require '../../config/vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY';

try {
  // Decodificar el JWT
  $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
  $parentID = (int)$decoded->user_id;

  // Validar si ya existe una firma
  $stmt = $connection->prepare("SELECT Id FROM firmas_generales WHERE parentID = ? LIMIT 1");
  $stmt->bind_param("i", $parentID);
  $stmt->execute();
  $resFirma = $stmt->get_result();

  if ($resFirma->num_rows > 0) {
    // Ya existe una firma registrada
    echo "Ya has registrado una firma electrónica válida.";
    exit;
  }

  // Actualizar el campo aut a 1 en la tabla padres
  $update = $connection->prepare("UPDATE padres SET auth = 1 WHERE userID = ?");
  $update->bind_param("i", $parentID);
  $update->execute();

} catch (Exception $e) {
  exit("Error de autenticación: " . $e->getMessage());
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Firma registrada | Mi Cóndor</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="icon" href="../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Lexend', sans-serif; }
    .fade-in {
      animation: fadeIn 0.8s ease-in-out;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: scale(0.98); }
      to { opacity: 1; transform: scale(1); }
    }
  </style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] min-h-screen flex items-center justify-center">

  <div class="max-w-xl bg-white shadow-md rounded-xl p-8 fade-in text-center space-y-6">
    <img src="../../../uploads/logo-simplificado.png" alt="Logo" class="w-16 h-16 mx-auto">
    <h1 class="text-2xl font-bold text-green-700">¡Firma registrada con éxito!</h1>
    <p class="text-sm text-gray-700">
      Tu consentimiento general ha sido registrado correctamente.
      Hemos enviado una copia del documento firmado al correo electrónico asociado a tu cuenta.
    </p>
    <a href="../" class="inline-block mt-4 bg-[#ffe500] text-[#1c190d] px-5 py-2 rounded hover:bg-yellow-400 font-medium transition">Volver al inicio</a>
  </div>

</body>
</html>
