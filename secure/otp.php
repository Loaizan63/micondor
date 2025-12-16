<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../config/config.php';
require '../config/vendor/autoload.php';

use Firebase\JWT\JWT;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$alerta = "";

if (!isset($_SESSION['otp_code'], $_SESSION['temp_user'], $_SESSION['user_origen'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['temp_user'];
$tabla_origen = $_SESSION['user_origen'];

if (isset($_POST['reenviar'])) {
    $ahora = time();
    if (isset($_SESSION['otp_last_sent']) && ($ahora - $_SESSION['otp_last_sent']) < 60) {
        $alerta = "⏱️ Debes esperar 1 minuto para reenviar el código.";
    } else {
        $otp_code = rand(100000, 999999);
        $_SESSION['otp_code'] = $otp_code;
        $_SESSION['otp_last_sent'] = $ahora;

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = 'smtp.hostinger.com';
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = 465;
            $mail->setFrom('info@loaiza.cloud', 'Mi Cóndor');
            $mail->addAddress($user['Email'], $user['name']);
            $mail->isHTML(true);
            $mail->Subject = 'Tu código de verificación OTP';
            $mail->CharSet = 'UTF-8';
            $mail->Body = '
            <html>
            <body>
            <div style="font-family:sans-serif;padding:20px;">
              <div style="text-align:center;margin-bottom:20px;">
                <img src="https://loaiza.cloud/uploads/logo-simplificado.png" width="80" />
                <h2 style="color:#1c190d;">Código de Verificación</h2>
              </div>
              <p>Hola <strong>' . htmlspecialchars($user['name']) . '</strong>, tu código OTP es:</p>
              <div style="font-size:24px;font-weight:bold;background:#1c190d;color:#fff;padding:12px;text-align:center;border-radius:8px;margin:20px 0;">' . $otp_code . '</div>
              <p>No compartas este código con nadie.</p>
            </div>
            </body>
            </html>';

            $mail->send();
            $alerta = "✅ Se ha reenviado el código.";
        } catch (Exception $e) {
            $alerta = "❌ Error al reenviar: " . $mail->ErrorInfo;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['otp_code'])) {
    if ($_POST['otp_code'] == $_SESSION['otp_code']) {
        $payload = [
    "user_id" => $tabla_origen === 'clan' ? $user['scoutID'] : $user['userID'],
    "name" => $user['name'],
    "email" => $user['Email'],
    "source_table" => $tabla_origen,
    "iat" => time(),
    "exp" => time() + 3600
];

        $jwt = JWT::encode($payload, 'YOUR_SECRET_KEY', 'HS256');
        $_SESSION['jwt'] = $jwt;
        unset($_SESSION['otp_code'], $_SESSION['temp_user'], $_SESSION['user_origen'], $_SESSION['otp_last_sent']);
        header("Location: ../" . $tabla_origen . "/");
        exit;
    } else {
        $alerta = "❌ El código ingresado no es válido.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Verificación OTP | Mi Cóndor</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="../../uploads/logo-simplificado.png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <style>
    @keyframes spin-slow {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    .animate-spin-slow {
      animation: spin-slow 1.4s linear infinite;
    }
  </style>
</head>
<body class="bg-[#fcfbf8] flex items-center justify-center min-h-screen px-4 font-sans">

<!-- Spinner overlay -->
<div id="overlay" class="hidden fixed inset-0 bg-white bg-opacity-90 flex items-center justify-center z-50">
  <div class="relative w-24 h-24">
    <img src="../../uploads/logo-simplificado.png" alt="Logo" class="absolute w-16 h-16 top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-10">
    <div class="absolute w-24 h-24 border-[6px] border-yellow-400 border-t-transparent rounded-full animate-spin-slow z-0"></div>
  </div>
</div>

<div class="w-full max-w-md bg-white rounded-xl shadow-lg p-6 relative">
  <div class="text-center mb-4">
    <img src="../../uploads/logo-simplificado.png" class="mx-auto mb-3 w-20 h-20">
    <h1 class="text-xl font-bold text-[#1c190d]">Mi Cóndor</h1>
  </div>

  <?php if (!empty($alerta)): ?>
    <div class="bg-red-100 text-red-700 border border-red-400 px-4 py-2 text-sm rounded mb-4 text-center"><?= $alerta ?></div>
  <?php endif; ?>

  <form id="otpForm" method="POST" class="space-y-6">
    <p class="text-center text-[#1c190d]">Ingresa el código enviado a tu correo:</p>
    <div class="flex justify-center gap-3">
      <?php for ($i = 0; $i < 6; $i++): ?>
        <input type="text" maxlength="1" inputmode="numeric" pattern="[0-9]*"
          class="otp-input w-12 h-14 text-center text-xl border border-gray-300 rounded focus:ring-yellow-400 focus:border-yellow-400" />
      <?php endfor; ?>
    </div>
    <input type="hidden" name="otp_code" id="otp_code" />
    <button type="submit" class="w-full bg-[#f3ca24] text-[#1c190d] font-bold py-2 rounded hover:bg-yellow-400 transition">Verificar</button>
  </form>

  <form method="POST" id="reenviarForm" class="mt-4 text-center">
    <button name="reenviar" id="reenviarBtn" type="submit" class="text-sm text-[#9c8c49] hover:underline">¿No recibiste el código? Reenviar</button>
    <p id="countdownText" class="text-sm text-gray-500 mt-1 hidden">Espera <span id="countdown">60</span>s</p>
  </form>
</div>
<script>
  const inputs = document.querySelectorAll('.otp-input');
  const otpHidden = document.getElementById('otp_code');
  const overlay = document.getElementById('overlay');
  const form = document.getElementById('otpForm');
  const countdownText = document.getElementById('countdownText');
  const countdownSpan = document.getElementById('countdown');
  const reenviarBtn = document.getElementById('reenviarBtn');

  inputs[0].focus();

  // Pegar el código completo en una casilla
  inputs.forEach((input, i) => {
    input.addEventListener('paste', (e) => {
      e.preventDefault();
      const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
      pasted.slice(0, 6).split('').forEach((char, idx) => {
        if (inputs[idx]) inputs[idx].value = char;
      });
      updateOTP();
      const next = Math.min(pasted.length, inputs.length - 1);
      inputs[next].focus();
    });

    input.addEventListener('input', () => {
      input.value = input.value.replace(/[^0-9]/g, '');
      if (input.value && i < inputs.length - 1) inputs[i + 1].focus();
      updateOTP();
    });

    input.addEventListener('keydown', e => {
      if (e.key === 'Backspace' && !input.value && i > 0) {
        inputs[i - 1].focus();
        inputs[i - 1].value = '';
        updateOTP();
      }

      // Enviar con Enter
      if (e.key === 'Enter') {
        e.preventDefault();
        updateOTP();
        form.requestSubmit();
      }
    });
  });

  // Escribir desde el teclado (fuera de focus)
  window.addEventListener('keydown', (e) => {
    if (document.activeElement.tagName === 'INPUT') return;
    if (/^[0-9]$/.test(e.key)) {
      for (let i = 0; i < inputs.length; i++) {
        if (!inputs[i].value) {
          inputs[i].value = e.key;
          if (i < inputs.length - 1) inputs[i + 1].focus();
          updateOTP();
          break;
        }
      }
      e.preventDefault();
    }
  });

  function updateOTP() {
    otpHidden.value = Array.from(inputs).map(i => i.value).join('');
  }

  form.addEventListener('submit', () => {
    updateOTP();
    overlay.classList.remove('hidden');
  });

  function iniciarCountdown(segundos) {
    let tiempo = segundos;
    reenviarBtn.disabled = true;
    countdownText.classList.remove('hidden');
    countdownSpan.textContent = tiempo;

    const intervalo = setInterval(() => {
      tiempo--;
      countdownSpan.textContent = tiempo;
      if (tiempo <= 0) {
        clearInterval(intervalo);
        reenviarBtn.disabled = false;
        countdownText.classList.add('hidden');
      }
    }, 1000);
  }

  // PHP puede inyectar esta línea si el botón "reenviar" fue presionado
  <?php if (isset($_POST['reenviar'])): ?>
    iniciarCountdown(60);
  <?php endif; ?>
</script>

</body>
</html>
