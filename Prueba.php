<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);
if (!isset($_SESSION['jwt'])) {
  header("Location: ./secure/login.php");
  exit;
}

// Suponiendo que tienes el parentID del acudiente en el JWT
require './config/config.php';
require './config/vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY';
$decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
$parentID = $decoded->user_id;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Autorización General | Mi Cóndor</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <style>canvas { border: 1px solid #ccc; background: white; }</style>
</head>
<body class="bg-[#fcfbf8] text-[#1c190d] font-sans p-6">
  <div class="max-w-2xl mx-auto bg-white p-6 rounded shadow space-y-6">
    <h1 class="text-xl font-bold text-center">Consentimiento General</h1>
    <p class="text-sm">
      Yo, <input type="text" id="nombre" required class="border rounded px-2 py-1" placeholder="Nombre completo">,
      identificado con documento <input type="text" id="documento" required class="border rounded px-2 py-1" placeholder="C.C. o TI">,
      en calidad de acudiente legal, autorizo la participación de mi acudido en las actividades, salidas, eventos y campamentos del Grupo Scout Cóndores 123.
    </p>

    <p class="text-sm">
      Autorizo también el tratamiento de los datos personales y el uso de imagen del menor, conforme a la Ley 1581 de 2012. 
      Acepto que esta firma electrónica tiene validez legal según la Ley 527 de 1999 y el Decreto 2364 de 2012.
    </p>

    <p class="font-semibold">Por favor, firme a continuación:</p>
    <canvas id="firma" width="500" height="150"></canvas>
    <input type="hidden" id="firma_final">

    <label class="flex items-center gap-2 mt-4 text-sm">
      <input type="checkbox" required> Acepto los términos legales y autorizo el uso de esta firma electrónica.
    </label>

    <form method="POST" action="save.php" onsubmit="prepararFirma()">
      <input type="hidden" name="parentID" value="<?= htmlspecialchars($parentID) ?>">
      <input type="hidden" name="nombre" id="input_nombre">
      <input type="hidden" name="documento" id="input_documento">
      <input type="hidden" name="firma" id="input_firma">
      <button class="bg-yellow-400 px-4 py-2 rounded mt-4 hover:bg-yellow-500 w-full">Firmar y Enviar</button>
    </form>
  </div>

  <script>
    const canvas = document.getElementById('firma');
    const ctx = canvas.getContext('2d');
    let drawing = false;

    canvas.addEventListener('mousedown', () => { drawing = true; ctx.beginPath(); });
    canvas.addEventListener('mouseup', () => drawing = false);
    canvas.addEventListener('mousemove', e => {
      if (!drawing) return;
      const rect = canvas.getBoundingClientRect();
      ctx.lineTo(e.clientX - rect.left, e.clientY - rect.top);
      ctx.stroke();
    });

    function prepararFirma() {
      document.getElementById('input_nombre').value = document.getElementById('nombre').value;
      document.getElementById('input_documento').value = document.getElementById('documento').value;
      document.getElementById('input_firma').value = canvas.toDataURL();
    }
  </script>
</body>
</html>
