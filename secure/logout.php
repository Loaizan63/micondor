<?php
session_start();
session_unset();
session_destroy();

echo '
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Sesión finalizada | Mi Cóndor</title>
  <link rel="icon" href="../../uploads/logo-simplificado.png" type="image/png">
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <style>
    body { font-family: "Lexend", sans-serif; }
  </style>
  <script>
    let countdown = 20;
    function startCountdown() {
      const counterElement = document.getElementById("countdown");
      const interval = setInterval(() => {
        countdown--;
        counterElement.textContent = countdown;
        if (countdown === 0) {
          clearInterval(interval);
          window.location.href = "login.php";
        }
      }, 1000);
    }

    function redirectToLogin() {
      window.location.href = "login.php";
    }

    window.onload = startCountdown;
  </script>
</head>
<body class="bg-[#fcfbf8] min-h-screen flex items-center justify-center px-4 text-[#1c190d]">

  <div class="bg-white rounded-xl shadow-xl p-8 w-full max-w-md text-center border-t-8 border-[#f3ca24]">
    <div class="text-5xl mb-4">👋</div>
    <h1 class="text-2xl font-bold mb-2">¡Sesión finalizada con éxito!</h1>
    <p class="text-sm mb-4">
      Serás redirigido al inicio de sesión en <span id="countdown" class="font-semibold">20</span> segundos...
    </p>
    <button onclick="redirectToLogin()"
            class="mt-4 w-full sm:w-auto px-6 py-2 bg-[#1c190d] text-white font-semibold rounded hover:bg-black transition">
      Ir al login ahora
    </button>
  </div>

</body>
</html>';
?>
