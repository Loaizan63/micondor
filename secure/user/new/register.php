<?php
require '../../../config/config.php';
require '../../../config/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

$requiredFields = ['name', 'Lname', 'cc', 'cc_from', 'Email', 'city', 'direccion', 'phoneNumber', 'gender', 'scoutID'];
foreach ($requiredFields as $field) {
  if (empty($_POST[$field])) {
    http_response_code(400);
    echo json_encode(['error' => "Campo requerido: $field"]);
    exit;
  }
}

$name      = trim($_POST['name']);
$Lname     = trim($_POST['Lname']);
$cc        = trim($_POST['cc']);
$cc_from   = trim($_POST['cc_from']);
$Email     = trim($_POST['Email']);
$city      = trim($_POST['city']);
$direccion = trim($_POST['direccion']);
$phone     = trim($_POST['phoneNumber']);
$gender    = (int) $_POST['gender'];
$scoutID   = trim($_POST['scoutID']);
$status    = 1;
$createdAt = date('Y-m-d H:i:s');

if (!preg_match('/^\d{10}$/', $cc)) exit('Documento inválido');
if (!preg_match('/^\d{10}$/', $phone)) exit('Teléfono inválido');
if (!preg_match('/^\d{9}$/', $scoutID)) exit('ID de scout inválido');

// Validar que el scout exista y no tenga parentID
$stmt = $connection->prepare("SELECT scoutID FROM scouts WHERE scoutID = ? AND (parentID IS NULL OR parentID = '')");
$stmt->bind_param("s", $scoutID);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
  http_response_code(404);
  echo json_encode(['error' => 'El scout no existe o ya tiene acudiente asignado.']);
  exit;
}

// Validar que el correo no esté ya registrado
$check = $connection->prepare("SELECT 1 FROM padres WHERE Email = ?");
$check->bind_param("s", $Email);
$check->execute();
if ($check->get_result()->num_rows > 0) {
  http_response_code(409);
  echo json_encode(['error' => 'El correo ya está registrado.']);
  exit;
}

// Crear nuevo userID de 9 dígitos
$getMax = $connection->query("SELECT MAX(userID) AS maxID FROM padres");
$maxRow = $getMax->fetch_assoc();
$userID = max(100000000, (int)$maxRow['maxID'] + 1);

// Insertar acudiente
$stmt = $connection->prepare("
  INSERT INTO padres (userID, name, Lname, cc, cc_from, Email, city, direccion, phoneNumber, status, gender, createdAt)
  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param("isssssssssis", $userID, $name, $Lname, $cc, $cc_from, $Email, $city, $direccion, $phone, $status, $gender, $createdAt);
$stmt->execute();

// Asignar como parentID al scout
$updateScout = $connection->prepare("UPDATE scouts SET parentID = ? WHERE scoutID = ?");
$updateScout->bind_param("ss", $userID, $scoutID);
$updateScout->execute();

// Crear JWT y link
$key = 'YOUR_SECRET_KEY';
$payload = [
  'userID' => $userID,
  'Email' => $Email,
  'exp' => time() + 3600
];
$jwt = JWT::encode($payload, $key, 'HS256');
$link = "https://loaiza.cloud/prueba/secure/user/pass.php?token=" . urlencode($jwt);

// Enviar correo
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
  $mail->addAddress($Email, $name);
  $mail->isHTML(true);
  $mail->Subject = 'Activa tu acceso a Mi Cóndor';
  $mail->CharSet = 'UTF-8';

  $mail->Body = "
  <html>
  <head>
    <style>
      body { font-family: 'Segoe UI', sans-serif; background-color: #fcfbf8; color: #1c190d; }
      .container { max-width: 620px; margin: auto; background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border: 1px solid #eee; }
      .logo { display: block; margin: 0 auto 20px; width: 80px; }
      .button { background-color: #f3ca24; color: #1c190d; padding: 12px 25px; font-weight: bold; border-radius: 8px; text-decoration: none; display: inline-block; margin-top: 30px; }
      .footer { font-size: 12px; color: #999; text-align: center; margin-top: 40px; }
    </style>
  </head>
  <body>
    <div class='container'>
      <img src='https://loaiza.cloud/uploads/logo-simplificado.png' alt='Mi Cóndor' class='logo'>
      <h2 style='text-align:center;'>¡Bienvenido a Mi Cóndor!</h2>
      <p>Hola <strong>$name</strong>,</p>
      <p>Tu registro como acudiente ha sido exitoso. Ahora puedes activar tu cuenta y asignar tu contraseña usando el siguiente botón:</p>
      <p style='text-align: center;'>
        <a href='$link' class='button'>Asignar contraseña</a>
      </p>
      <p style='margin-top: 20px;'>El enlace estará disponible por <strong>1 hora</strong>.</p>
      <p>Si no realizaste esta solicitud, puedes ignorar este correo.</p>
      <div class='footer'>
        Grupo Scout Cóndores 123 · Cali, Colombia<br>
        Sistema Mi Cóndor
      </div>
    </div>
  </body>
  </html>
  ";

  $mail->send();
  echo json_encode(['success' => true, 'userID' => $userID]);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['error' => 'Error al enviar correo: ' . $mail->ErrorInfo]);
}
?>
<div class="mt-8 max-w-2xl mx-auto bg-[#fdf9e0] border border-[#f3ca24] text-[#1c190d] rounded-xl shadow-md p-6 transition-all duration-300 ease-in-out">
  <div class="flex items-center gap-4">
    <img src="../../../../uploads/logo-simplificado.png" alt="Mi Cóndor Logo" class="w-12 h-12 rounded-full shadow-sm">
    <h2 class="text-2xl font-bold tracking-tight">¡Registro exitoso!</h2>
  </div>
  <div class="mt-4 space-y-2 text-[15px] leading-relaxed">
    <p>Tu información ha sido registrada correctamente en el sistema <strong class="text-[#1c190d]">Mi Cóndor</strong>.</p>
    <p>📧 Te hemos enviado un <strong>correo de confirmación</strong> al email que proporcionaste durante el registro.</p>
    <p>🔐 Este correo contiene un <strong>enlace seguro</strong> para que puedas <span class="underline decoration-dotted">asignar tu contraseña</span> y comenzar a usar el sistema.</p>
    <p>📌 Revisa también tu carpeta de <strong>"Spam" o "Promociones"</strong> en caso de no encontrar el mensaje en la bandeja principal.</p>
  </div>
  <div class="mt-6 text-sm text-[#555]">
    <p>Gracias por confiar en el <strong>Grupo Scout Cóndores 123</strong>.</p>
  </div>
</div>
