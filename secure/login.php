<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../config/config.php';
require '../config/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$key = 'YOUR_SECRET_KEY';
$redirect = $_GET['redirect'] ?? ($_POST['redirect'] ?? 'otp.php');
$tablas = ['jefes', 'padres', 'clan'];

// 🛡️ Si ya hay una sesión activa con JWT, redirigir según el origen
if (isset($_SESSION['jwt'])) {
    try {
        $decoded = JWT::decode($_SESSION['jwt'], new Key($key, 'HS256'));
        $rol = $decoded->source_table ?? '';

        switch ($rol) {
            case 'padres':
                header("Location: ../padres/");
                exit;
            case 'jefes':
                header("Location: ../jefes/");
                exit;
            case 'clan':
                header("Location: ../clan/");
                exit;
        }
    } catch (Exception $e) {
        session_unset();
        session_destroy();
    }
}

// 📩 POST: Intento de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_input = filter_var($_POST['user'], FILTER_SANITIZE_EMAIL);
    $input_password = $_POST['pass'];

    foreach ($tablas as $tabla) {
        $stmt = $connection->prepare("SELECT * FROM $tabla WHERE Email = ? LIMIT 1");
        $stmt->bind_param("s", $user_input);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();

            if (password_verify($input_password, $row['pass'])) {
                $otp_code = rand(100000, 999999);
                $_SESSION['otp_code'] = $otp_code;
                $_SESSION['temp_user'] = $row;
                $_SESSION['otp_redirect'] = $redirect;
                $_SESSION['user_origen'] = $tabla;

                $now = date('Y-m-d H:i:s');
                $idField = ($tabla === 'clan') ? 'scoutID' : 'userID';
                $updateLogin = $connection->prepare("UPDATE $tabla SET lastLogin = ? WHERE $idField = ?");
                $updateLogin->bind_param("si", $now, $row[$idField]);

                $updateLogin->execute();

                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host = 'smtp.hostinger.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = SMTP_USER;
                    $mail->Password = SMTP_PASS;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                    $mail->Port = 465;

                    $mail->setFrom('info@loaiza.cloud', 'Mi Cóndor');
                    $mail->addAddress($row['Email'], $row['name']);
                    $mail->isHTML(true);
                    $mail->Subject = 'Tu código de verificación OTP';
                    $mail->CharSet = 'UTF-8';

                    $mail->Body = '
<html>
<head><style>
body { font-family: Arial, sans-serif; background-color: #fcfbf8; margin: 0; padding: 0; }
.container { max-width: 600px; margin: 30px auto; background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
.header { background-color: #ffe500; padding: 20px; text-align: center; }
.header img { width: 90px; }
.header h1 { margin: 10px 0 0; font-size: 22px; color: #1c190d; }
.content { padding: 30px; font-size: 16px; line-height: 1.6; color: #1c190d; }
.otp-box { background-color: #1c190d; color: #fff; font-size: 26px; font-weight: bold; padding: 15px; text-align: center; border-radius: 8px; letter-spacing: 4px; margin: 20px 0; }
.footer { background-color: #f5f5f5; padding: 15px; font-size: 13px; text-align: center; color: #666; }
.footer a { color: #1c190d; font-weight: 500; text-decoration: none; }
</style></head>
<body><div class="container"><div class="header">
<img src="https://loaiza.cloud/uploads/logo-simplificado.png" alt="Logo Mi Cóndor" />
<h1>Código de Verificación</h1></div>
<div class="content"><p>Hola <strong>' . htmlspecialchars($row['name']) . '</strong>,</p>
<p>Tu código OTP es:</p>
<div class="otp-box">' . $otp_code . '</div>
<p>Este código es válido por unos minutos. Por favor no lo compartas.</p></div>
<div class="footer"><p>&copy; 2025 Grupo Scout Cóndores 123 · <a href="https://www.loaiza.cloud">Mi Cóndor</a></p></div></div></body></html>';

                    $mail->send();
                    echo 'success';
                } catch (Exception $e) {
                    echo "Error al enviar correo: " . $mail->ErrorInfo;
                }
                exit;
            } else {
                echo "Contraseña incorrecta.";
                exit;
            }
        }
    }
    echo "Correo no registrado.";
    exit;
}

?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Iniciar Sesión | Mi Cóndor</title>
  <link rel="icon" href="../../uploads/logo-simplificado.png" type="image/png">
  <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Lexend', sans-serif; }
    @keyframes spin-slow {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    .animate-spin-slow {
      animation: spin-slow 1.4s linear infinite;
    }
  </style>
</head>
<body class="bg-[#fcfbf8] flex items-center justify-center min-h-screen px-4">

<!-- Spinner overlay -->
<div id="spinnerOverlay" class="hidden fixed inset-0 bg-white bg-opacity-90 flex items-center justify-center z-50">
  <div class="relative w-24 h-24">
    <img src="../../uploads/logo-simplificado.png" alt="Cargando" class="absolute w-16 h-16 top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 z-10">
    <div class="absolute w-24 h-24 border-[6px] border-yellow-400 border-t-transparent rounded-full animate-spin-slow z-0"></div>
  </div>
</div>

<div class="w-full max-w-md bg-white shadow-xl rounded-xl overflow-hidden relative z-10">
  <div class="text-center bg-[#ffe500] px-6 py-6 rounded-t-xl">
    <img src="../../uploads/logo-simplificado.png" alt="Logo Mi Cóndor" class="mx-auto w-20 h-20 mb-2" />
    <h1 class="text-xl font-bold text-[#1c190d]">Mi Cóndor</h1>
    <p class="text-sm text-[#1c190d]">Inicio de Sesión</p>
  </div>

  <div class="px-6 py-8">
    <div id="alertBox" class="hidden bg-red-100 border-l-4 border-red-500 text-red-700 p-3 mb-4 text-sm rounded"></div>

    <form id="loginForm" class="space-y-5" autocomplete="off">
      <div>
        <label for="user" class="block text-sm font-medium text-gray-700">Correo Electrónico</label>
        <input type="email" name="user" id="user" required class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-yellow-500 focus:ring-yellow-500" />
      </div>

      <div>
        <label for="pass" class="block text-sm font-medium text-gray-700">Contraseña</label>
        <input type="password" name="pass" id="pass" required class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-yellow-500 focus:ring-yellow-500" />
      </div>

      <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>" />

      <button type="submit" class="w-full bg-[#1c190d] text-white font-bold py-2 rounded-lg hover:bg-black transition-colors">
        Ingresar
      </button>
    </form>
  </div>
</div>

<script>
  const form = document.getElementById('loginForm');
  const spinner = document.getElementById('spinnerOverlay');
  const alertBox = document.getElementById('alertBox');

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    spinner.classList.remove('hidden');
    alertBox.classList.add('hidden');

    const formData = new FormData(form);
    const res = await fetch('login.php', {
      method: 'POST',
      body: formData
    });

    const data = await res.text();
    spinner.classList.add('hidden');

    if (data.trim() === 'success') {
      window.location.href = 'otp.php';
    } else {
      alertBox.textContent = data;
      alertBox.classList.remove('hidden');
    }
  });

  // Mostrar mensaje si la URL tiene expiriet=1
  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.get('expired') === '1') {
    alertBox.textContent = 'Tu sesión ha expirado. Por favor inicia sesión nuevamente.';
    alertBox.classList.remove('hidden');
  }
</script>

</body>
</html>
